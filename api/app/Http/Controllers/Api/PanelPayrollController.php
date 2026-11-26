<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\PayrollPayment;
use App\Services\OwnerBalanceService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PanelPayrollController extends Controller
{
    public function employees(): JsonResponse
    {
        $employees = Employee::query()
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return response()->json(['employees' => $employees]);
    }

    public function storeEmployee(Request $request): JsonResponse
    {
        $tenant = $request->user()->tenant;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'document' => ['nullable', 'string', 'max:40'],
            'phone' => ['nullable', 'string', 'max:40'],
            'role_title' => ['required', 'string', 'max:80'],
            'pay_frequency' => ['required', Rule::in(['weekly', 'biweekly', 'monthly', 'per_class'])],
            'base_salary_usd' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'hired_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $employee = Employee::create([
            'tenant_id' => $tenant->id,
            'name' => $data['name'],
            'document' => $data['document'] ?? null,
            'phone' => $data['phone'] ?? null,
            'role_title' => $data['role_title'],
            'pay_frequency' => $data['pay_frequency'],
            'base_salary_usd' => round((float) $data['base_salary_usd'], 2),
            'is_active' => $data['is_active'] ?? true,
            'hired_at' => $data['hired_at'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        return response()->json(['employee' => $employee], 201);
    }

    public function updateEmployee(Request $request, Employee $employee): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'document' => ['nullable', 'string', 'max:40'],
            'phone' => ['nullable', 'string', 'max:40'],
            'role_title' => ['sometimes', 'required', 'string', 'max:80'],
            'pay_frequency' => ['sometimes', 'required', Rule::in(['weekly', 'biweekly', 'monthly', 'per_class'])],
            'base_salary_usd' => ['sometimes', 'required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'hired_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        if (isset($data['base_salary_usd'])) {
            $data['base_salary_usd'] = round((float) $data['base_salary_usd'], 2);
        }

        $employee->update($data);

        return response()->json(['employee' => $employee->fresh()]);
    }

    public function destroyEmployee(Employee $employee): JsonResponse
    {
        $employee->delete();

        return response()->json(['deleted' => true]);
    }

    public function index(Request $request): JsonResponse
    {
        $month = $request->query('month');
        $employeeId = $request->query('employee_id');
        $tenant = $request->user()->tenant;

        $query = PayrollPayment::query()
            ->with(['employee:id,name,document,phone,role_title', 'user:id,name'])
            ->orderByDesc('paid_date')
            ->orderByDesc('id');

        if (is_string($month) && preg_match('/^\d{4}-\d{2}$/', $month)) {
            $start = CarbonImmutable::createFromFormat('Y-m', $month)->startOfMonth();
            $query->whereBetween('paid_date', [$start->format('Y-m-d'), $start->endOfMonth()->format('Y-m-d')]);
        }

        if ($employeeId) {
            $query->where('employee_id', (int) $employeeId);
        }

        $payments = $query->limit(250)->get()->map(function (PayrollPayment $pay) use ($tenant) {
            $arr = $pay->toArray();
            $arr['receipt_text'] = $this->formatReceiptText($tenant->name, $pay);

            return $arr;
        });

        $totalUsd = number_format((float) $payments->sum(fn ($p) => (float) $p['total_usd']), 2, '.', '');

        $employees = Employee::query()
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return response()->json([
            'payments' => $payments,
            'employees' => $employees,
            'summary' => [
                'count' => $payments->count(),
                'total_usd' => $totalUsd,
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $tenant = $request->user()->tenant;

        $data = $request->validate([
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')->where('tenant_id', $tenant->id)],
            'paid_date' => ['required', 'date'],
            'period_start' => ['nullable', 'date'],
            'period_end' => ['nullable', 'date', 'after_or_equal:period_start'],
            'base_usd' => ['required', 'numeric', 'min:0'],
            'bonuses_usd' => ['nullable', 'numeric', 'min:0'],
            'deductions_usd' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['required', Rule::in(['cash_usd', 'cash_bs', 'pago_movil', 'transfer', 'pos', 'zelle', 'other'])],
            'currency' => ['required', Rule::in(['USD', 'VES'])],
            'exchange_rate' => ['nullable', 'numeric', 'min:0.0001'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $base = round((float) $data['base_usd'], 2);
        $bonuses = round((float) ($data['bonuses_usd'] ?? 0), 2);
        $deductions = round((float) ($data['deductions_usd'] ?? 0), 2);
        $totalUsd = round(max(0, $base + $bonuses - $deductions), 2);

        if ($totalUsd <= 0) {
            return response()->json([
                'message' => 'El total neto del pago debe ser mayor a $0.00.',
            ], 422);
        }

        $rate = isset($data['exchange_rate']) && (float) $data['exchange_rate'] > 0
            ? (float) $data['exchange_rate']
            : max(0.0001, (float) $tenant->exchange_rate);

        $amountPaid = $data['currency'] === 'VES'
            ? round($totalUsd * $rate, 2)
            : $totalUsd;

        $nextSeq = PayrollPayment::count() + 1;
        $receiptNumber = 'NOM-' . str_pad((string) $nextSeq, 6, '0', STR_PAD_LEFT);
        while (PayrollPayment::where('receipt_number', $receiptNumber)->exists()) {
            $nextSeq++;
            $receiptNumber = 'NOM-' . str_pad((string) $nextSeq, 6, '0', STR_PAD_LEFT);
        }

        $payment = PayrollPayment::create([
            'tenant_id' => $tenant->id,
            'employee_id' => $data['employee_id'],
            'user_id' => $request->user()?->id,
            'receipt_number' => $receiptNumber,
            'paid_date' => $data['paid_date'],
            'period_start' => $data['period_start'] ?? null,
            'period_end' => $data['period_end'] ?? null,
            'base_usd' => $base,
            'bonuses_usd' => $bonuses,
            'deductions_usd' => $deductions,
            'total_usd' => $totalUsd,
            'payment_method' => $data['payment_method'],
            'currency' => $data['currency'],
            'amount_paid' => $amountPaid,
            'exchange_rate' => $rate,
            'reference' => $data['reference'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        $payment->load(['employee:id,name,document,phone,role_title', 'user:id,name']);

        return response()->json([
            'payment' => $payment,
            'receipt_text' => $this->formatReceiptText($tenant->name, $payment),
        ], 201);
    }

    public function destroy(PayrollPayment $payrollPayment): JsonResponse
    {
        $payrollPayment->delete();

        return response()->json(['deleted' => true]);
    }

    private function formatReceiptText(string $clubName, PayrollPayment $pay): string
    {
        $methodLabel = OwnerBalanceService::METHOD_LABELS[$pay->payment_method] ?? $pay->payment_method;
        $period = ($pay->period_start && $pay->period_end)
            ? "{$pay->period_start->format('d/m/Y')} al {$pay->period_end->format('d/m/Y')}"
            : $pay->paid_date->format('d/m/Y');

        $lines = [
            "*RECIBO DE PAGO — {$clubName}*",
            "Comprobante: *{$pay->receipt_number}*",
            "Fecha: {$pay->paid_date->format('d/m/Y')}",
            "Trabajador: *{$pay->employee?->name}* ({$pay->employee?->role_title})",
        ];

        if ($pay->employee?->document) {
            $lines[] = "Documento: {$pay->employee->document}";
        }

        $lines[] = "Período: {$period}";
        $lines[] = "-------------------------";
        $lines[] = "Sueldo / Base: \${$pay->base_usd}";
        if ((float) $pay->bonuses_usd > 0) {
            $lines[] = "Bonos / Clases extra: +\${$pay->bonuses_usd}";
        }
        if ((float) $pay->deductions_usd > 0) {
            $lines[] = "Deducciones / Adelantos: -\${$pay->deductions_usd}";
        }
        $lines[] = "*TOTAL NETO: \${$pay->total_usd} USD*";

        if ($pay->currency === 'VES') {
            $lines[] = "Pagado en Bs: *Bs. {$pay->amount_paid}* (Tasa BCV: {$pay->exchange_rate})";
        }
        $lines[] = "Método: {$methodLabel}" . ($pay->reference ? " (Ref: {$pay->reference})" : '');

        if ($pay->notes) {
            $lines[] = "Nota: {$pay->notes}";
        }

        return implode("\n", $lines);
    }
}
