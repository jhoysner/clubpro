<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\CashShift;
use App\Models\Expense;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderPayment;
use App\Models\PayrollPayment;
use App\Models\Tenant;
use Carbon\CarbonImmutable;

class OwnerBalanceService
{
    public const METHOD_LABELS = [
        'cash_usd' => 'Efectivo USD',
        'cash_bs' => 'Efectivo Bs',
        'pago_movil' => 'Pago Móvil',
        'pos' => 'Punto de Venta',
        'zelle' => 'Zelle',
        'transfer' => 'Transferencia',
        'other' => 'Otro',
    ];

    public const ITEM_TYPE_LABELS = [
        'court' => 'Canchas / Reservas',
        'rental' => 'Alquiler de Equipos',
        'bar' => 'Resto Bar / Comidas',
        'pro_shop' => 'Pro Shop',
        'other' => 'Otros Ingresos',
    ];

    /**
     * Calcula el balance mensual completo de un club (ingresos, costos, gastos, nómina, caja y saldo neto).
     *
     * @return array<string, mixed>
     */
    public function monthlyBalance(Tenant $tenant, string $month): array
    {
        $start = CarbonImmutable::createFromFormat('Y-m', $month)->startOfMonth();
        $end = $start->endOfMonth();
        $startDate = $start->format('Y-m-d');
        $endDate = $end->format('Y-m-d');

        // 1. Órdenes POS completadas del mes
        $orders = Order::query()
            ->with(['items', 'payments', 'user:id,name'])
            ->where('status', Order::STATUS_COMPLETED)
            ->whereBetween('date', [$start->startOfDay(), $end->endOfDay()])
            ->orderBy('date')
            ->get();

        $totalIncomeUsd = 0.0;
        $totalIncomeBs = 0.0;
        $totalCogsUsd = 0.0;

        $byItemType = [];
        foreach (array_keys(self::ITEM_TYPE_LABELS) as $type) {
            $byItemType[$type] = [
                'type' => $type,
                'label' => self::ITEM_TYPE_LABELS[$type],
                'amount_usd' => 0.0,
                'quantity' => 0,
            ];
        }

        $byPaymentMethod = [];
        foreach (array_keys(self::METHOD_LABELS) as $method) {
            $byPaymentMethod[$method] = [
                'method' => $method,
                'label' => self::METHOD_LABELS[$method],
                'count' => 0,
                'amount_usd' => 0.0,
                'amount_native' => 0.0,
            ];
        }

        foreach ($orders as $order) {
            $totalIncomeUsd += (float) $order->total_usd;
            $totalIncomeBs += (float) $order->total_bs;

            foreach ($order->items as $item) {
                $type = array_key_exists($item->item_type, $byItemType) ? $item->item_type : 'other';
                $byItemType[$type]['amount_usd'] += (float) $item->subtotal_usd;
                $byItemType[$type]['quantity'] += (int) $item->quantity;

                if ($item->unit_cost_usd !== null) {
                    $totalCogsUsd += (float) $item->unit_cost_usd * (int) $item->quantity;
                }
            }

            foreach ($order->payments as $payment) {
                $method = array_key_exists($payment->method, $byPaymentMethod) ? $payment->method : 'other';
                $byPaymentMethod[$method]['count']++;
                $byPaymentMethod[$method]['amount_usd'] += (float) $payment->amount_usd;
                $byPaymentMethod[$method]['amount_native'] += (float) $payment->amount;
            }
        }

        // 2. Reservas del mes
        $bookingsQuery = Booking::query()->whereBetween('date', [$startDate, $endDate]);
        $activeBookingsCount = (clone $bookingsQuery)
            ->whereIn('status', [Booking::STATUS_CONFIRMED, Booking::STATUS_CHECKED_IN, Booking::STATUS_COMPLETED])
            ->count();
        $cancelledBookingsCount = (clone $bookingsQuery)
            ->whereIn('status', [Booking::STATUS_CANCELLED, Booking::STATUS_NO_SHOW])
            ->count();

        // 3. Gastos operativos del mes
        $expenses = Expense::query()
            ->with(['category:id,name,color', 'user:id,name'])
            ->whereBetween('date', [$startDate, $endDate])
            ->orderBy('date')
            ->get();

        $totalExpensesUsd = 0.0;
        $expensesByCategory = [];
        foreach ($expenses as $expense) {
            $amt = (float) $expense->amount_usd;
            $totalExpensesUsd += $amt;
            $catKey = $expense->expense_category_id ? (string) $expense->expense_category_id : 'sin_categoria';
            if (! isset($expensesByCategory[$catKey])) {
                $expensesByCategory[$catKey] = [
                    'category_id' => $expense->expense_category_id,
                    'name' => $expense->category?->name ?? 'Sin categoría',
                    'color' => $expense->category?->color ?? '#64748b',
                    'count' => 0,
                    'amount_usd' => 0.0,
                ];
            }
            $expensesByCategory[$catKey]['count']++;
            $expensesByCategory[$catKey]['amount_usd'] += $amt;
        }
        usort($expensesByCategory, fn ($a, $b) => $b['amount_usd'] <=> $a['amount_usd']);

        // 4. Nómina pagada del mes
        $payrollPayments = PayrollPayment::query()
            ->with(['employee:id,name,role_title', 'user:id,name'])
            ->whereBetween('paid_date', [$startDate, $endDate])
            ->orderBy('paid_date')
            ->get();

        $totalPayrollUsd = 0.0;
        $payrollByEmployee = [];
        foreach ($payrollPayments as $pay) {
            $amt = (float) $pay->total_usd;
            $totalPayrollUsd += $amt;
            $empId = (string) $pay->employee_id;
            if (! isset($payrollByEmployee[$empId])) {
                $payrollByEmployee[$empId] = [
                    'employee_id' => $pay->employee_id,
                    'name' => $pay->employee?->name ?? 'Empleado',
                    'role_title' => $pay->employee?->role_title ?? '',
                    'payments_count' => 0,
                    'total_usd' => 0.0,
                ];
            }
            $payrollByEmployee[$empId]['payments_count']++;
            $payrollByEmployee[$empId]['total_usd'] += $amt;
        }
        usort($payrollByEmployee, fn ($a, $b) => $b['total_usd'] <=> $a['total_usd']);

        // 5. Arqueos de caja cerrados en el mes
        $closedShifts = CashShift::query()
            ->where('status', CashShift::STATUS_CLOSED)
            ->whereBetween('closed_at', [$start->startOfDay(), $end->endOfDay()])
            ->get();

        $shiftsDiffUsd = (float) $closedShifts->sum(fn ($s) => (float) $s->difference_usd);
        $shiftsDiffBs = (float) $closedShifts->sum(fn ($s) => (float) $s->difference_bs);

        // 6. Cálculos finales del dueño
        $grossProfitUsd = $totalIncomeUsd - $totalCogsUsd;
        $netCashFlowUsd = $totalIncomeUsd - $totalExpensesUsd - $totalPayrollUsd;
        $operatingProfitUsd = $grossProfitUsd - $totalExpensesUsd - $totalPayrollUsd;

        $rate = (float) $tenant->exchange_rate;
        $netCashFlowBs = $rate > 0 ? $netCashFlowUsd * $rate : 0.0;

        // Formateo uniforme a 2 decimales (strings para consistencia con decimal casts)
        $formatMoney = fn (float $v): string => number_format($v, 2, '.', '');

        return [
            'month' => $month,
            'period_start' => $startDate,
            'period_end' => $endDate,
            'club' => [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'slug' => $tenant->slug,
                'exchange_rate' => number_format($rate, 4, '.', ''),
            ],
            'summary' => [
                'orders_count' => $orders->count(),
                'bookings_active_count' => $activeBookingsCount,
                'bookings_cancelled_count' => $cancelledBookingsCount,
                'total_income_usd' => $formatMoney($totalIncomeUsd),
                'total_income_bs' => $formatMoney($totalIncomeBs),
                'total_cogs_usd' => $formatMoney($totalCogsUsd),
                'gross_profit_usd' => $formatMoney($grossProfitUsd),
                'expenses_count' => $expenses->count(),
                'total_expenses_usd' => $formatMoney($totalExpensesUsd),
                'payroll_count' => $payrollPayments->count(),
                'total_payroll_usd' => $formatMoney($totalPayrollUsd),
                'net_cash_flow_usd' => $formatMoney($netCashFlowUsd),
                'net_cash_flow_bs' => $formatMoney($netCashFlowBs),
                'operating_profit_usd' => $formatMoney($operatingProfitUsd),
                'status' => $netCashFlowUsd >= 0 ? 'positive' : 'negative',
                'cash_shifts_closed' => $closedShifts->count(),
                'cash_shifts_diff_usd' => $formatMoney($shiftsDiffUsd),
                'cash_shifts_diff_bs' => $formatMoney($shiftsDiffBs),
            ],
            'income_by_type' => array_values(array_map(fn ($row) => [
                ...$row,
                'amount_usd' => $formatMoney($row['amount_usd']),
            ], $byItemType)),
            'income_by_method' => array_values(array_map(fn ($row) => [
                ...$row,
                'amount_usd' => $formatMoney($row['amount_usd']),
                'amount_native' => $formatMoney($row['amount_native']),
            ], $byPaymentMethod)),
            'expenses_by_category' => array_values(array_map(fn ($row) => [
                ...$row,
                'amount_usd' => $formatMoney($row['amount_usd']),
            ], $expensesByCategory)),
            'payroll_by_employee' => array_values(array_map(fn ($row) => [
                ...$row,
                'total_usd' => $formatMoney($row['total_usd']),
            ], $payrollByEmployee)),
            'records' => [
                'orders' => $orders,
                'expenses' => $expenses,
                'payroll' => $payrollPayments,
            ],
        ];
    }

    /**
     * Construye el binario .xlsx multi-hoja del balance mensual del club.
     */
    public function buildMonthlyXlsx(Tenant $tenant, string $month): string
    {
        $data = $this->monthlyBalance($tenant, $month);
        $s = $data['summary'];

        $resumenRows = [
            ['Concepto', 'Valor / Monto', 'Detalle'],
            ['Club', $tenant->name, $tenant->slug],
            ['Mes', $month, "{$data['period_start']} al {$data['period_end']}"],
            ['Tasa BCV Referencial', (float) $data['club']['exchange_rate'], 'Bs / USD'],
            ['Ingresos Totales POS (USD)', (float) $s['total_income_usd'], "{$s['orders_count']} cuentas cobradas"],
            ['Costo Estimado Mercancía (USD)', (float) $s['total_cogs_usd'], 'Productos con costo registrado'],
            ['Utilidad Bruta Estimada (USD)', (float) $s['gross_profit_usd'], 'Ingresos - Costo mercancía'],
            ['Gastos Operativos (USD)', (float) $s['total_expenses_usd'], "{$s['expenses_count']} gastos registrados"],
            ['Nómina Pagada (USD)', (float) $s['total_payroll_usd'], "{$s['payroll_count']} pagos emitidos"],
            ['Flujo Neto del Mes (USD)', (float) $s['net_cash_flow_usd'], $s['status'] === 'positive' ? 'SALDO POSITIVO' : 'SALDO NEGATIVO'],
            ['Utilidad Operativa Estimada (USD)', (float) $s['operating_profit_usd'], 'Utilidad bruta - Gastos - Nómina'],
            ['Reservas Activas del Mes', (int) $s['bookings_active_count'], "Canceladas/No-show: {$s['bookings_cancelled_count']}"],
            ['Diferencia en Arqueos de Caja (USD)', (float) $s['cash_shifts_diff_usd'], "{$s['cash_shifts_closed']} turnos cerrados"],
        ];

        $ingresosRows = [
            ['Nro Cuenta', 'Fecha', 'Mesa / Cancha', 'Cajero', 'Subtotal USD', 'Descuento USD', 'Total USD', 'Total Bs', 'Tasa BCV'],
        ];
        foreach ($data['records']['orders'] as $order) {
            $ingresosRows[] = [
                '#' . str_pad((string) $order->number, 5, '0', STR_PAD_LEFT),
                $order->date?->format('Y-m-d H:i') ?? '',
                $order->table_or_court_label ?? 'Mostrador',
                $order->user?->name ?? '',
                (float) $order->subtotal_usd,
                (float) $order->discount_usd,
                (float) $order->total_usd,
                (float) $order->total_bs,
                (float) $order->exchange_rate,
            ];
        }

        $gastosRows = [
            ['Fecha', 'Categoría', 'Descripción', 'Proveedor', 'Método', 'Moneda', 'Monto Orig.', 'Tasa', 'Monto USD', 'Referencia'],
        ];
        foreach ($data['records']['expenses'] as $exp) {
            $gastosRows[] = [
                $exp->date?->format('Y-m-d') ?? '',
                $exp->category?->name ?? 'Sin categoría',
                $exp->description,
                $exp->supplier ?? '',
                self::METHOD_LABELS[$exp->payment_method] ?? $exp->payment_method,
                $exp->currency,
                (float) $exp->amount,
                (float) $exp->exchange_rate,
                (float) $exp->amount_usd,
                $exp->reference ?? '',
            ];
        }

        $nominaRows = [
            ['Recibo', 'Fecha Pago', 'Empleado', 'Cargo', 'Periodo', 'Base USD', 'Bonos USD', 'Deducciones USD', 'Total USD', 'Método', 'Moneda', 'Monto Pagado'],
        ];
        foreach ($data['records']['payroll'] as $pay) {
            $period = trim(($pay->period_start?->format('Y-m-d') ?? '') . ' - ' . ($pay->period_end?->format('Y-m-d') ?? ''), ' -');
            $nominaRows[] = [
                $pay->receipt_number,
                $pay->paid_date?->format('Y-m-d') ?? '',
                $pay->employee?->name ?? '',
                $pay->employee?->role_title ?? '',
                $period,
                (float) $pay->base_usd,
                (float) $pay->bonuses_usd,
                (float) $pay->deductions_usd,
                (float) $pay->total_usd,
                self::METHOD_LABELS[$pay->payment_method] ?? $pay->payment_method,
                $pay->currency,
                (float) $pay->amount_paid,
            ];
        }

        return SimpleSpreadsheet::buildMultiSheetXlsx([
            ['name' => 'Resumen', 'rows' => $resumenRows],
            ['name' => 'Ingresos', 'rows' => $ingresosRows],
            ['name' => 'Gastos', 'rows' => $gastosRows],
            ['name' => 'Nomina', 'rows' => $nominaRows],
        ]);
    }
}
