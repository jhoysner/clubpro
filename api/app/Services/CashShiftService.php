<?php

namespace App\Services;

use App\Models\CashShift;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class CashShiftService
{
    public function open(Tenant $tenant, User $user, array $data): CashShift
    {
        $alreadyOpen = CashShift::query()->where('status', CashShift::STATUS_OPEN)->exists();
        if ($alreadyOpen) {
            throw ValidationException::withMessages([
                'shift' => ['Ya existe un turno de caja abierto en este club. Ciérralo antes de abrir uno nuevo.'],
            ]);
        }

        return CashShift::create([
            'tenant_id' => $tenant->id,
            'opened_by' => $user->id,
            'status' => CashShift::STATUS_OPEN,
            'opened_at' => now(),
            'opening_usd' => number_format((float) ($data['opening_usd'] ?? 0), 2, '.', ''),
            'opening_bs' => number_format((float) ($data['opening_bs'] ?? 0), 2, '.', ''),
            'opening_notes' => $data['opening_notes'] ?? null,
        ])->load('opener:id,name');
    }

    public function buildLiveSummary(CashShift $shift): array
    {
        $until = $shift->closed_at ?? now();

        $payments = OrderPayment::query()
            ->whereHas('order', fn ($q) => $q->where('status', Order::STATUS_COMPLETED))
            ->where('created_at', '>=', $shift->opened_at)
            ->where('created_at', '<=', $until)
            ->get();

        $byMethod = [];
        foreach (OrderPayment::METHODS as $method) {
            $filtered = $payments->where('method', $method);
            $byMethod[$method] = [
                'count' => $filtered->count(),
                'amount_native' => number_format((float) $filtered->sum('amount'), 2, '.', ''),
                'amount_usd' => number_format((float) $filtered->sum('amount_usd'), 2, '.', ''),
            ];
        }

        $cashUsdIn = (float) $payments->where('method', 'cash_usd')->sum('amount');
        $cashBsIn = (float) $payments->where('method', 'cash_bs')->sum('amount');

        $expectedCashUsd = (float) $shift->opening_usd + $cashUsdIn;
        $expectedCashBs = (float) $shift->opening_bs + $cashBsIn;
        $totalSalesUsd = (float) $payments->sum('amount_usd');

        return [
            'orders_count' => $payments->pluck('order_id')->unique()->count(),
            'total_sales_usd' => number_format($totalSalesUsd, 2, '.', ''),
            'expected_cash_usd' => number_format($expectedCashUsd, 2, '.', ''),
            'expected_cash_bs' => number_format($expectedCashBs, 2, '.', ''),
            'by_method' => $byMethod,
        ];
    }

    public function close(CashShift $shift, User $user, array $data): CashShift
    {
        if ($shift->status !== CashShift::STATUS_OPEN) {
            throw ValidationException::withMessages([
                'shift' => ['Este turno de caja ya se encuentra cerrado.'],
            ]);
        }

        $summary = $this->buildLiveSummary($shift);
        $expectedUsd = (float) $summary['expected_cash_usd'];
        $expectedBs = (float) $summary['expected_cash_bs'];
        $countedUsd = (float) ($data['counted_cash_usd'] ?? 0);
        $countedBs = (float) ($data['counted_cash_bs'] ?? 0);

        $shift->update([
            'closed_by' => $user->id,
            'status' => CashShift::STATUS_CLOSED,
            'closed_at' => now(),
            'expected_cash_usd' => number_format($expectedUsd, 2, '.', ''),
            'expected_cash_bs' => number_format($expectedBs, 2, '.', ''),
            'counted_cash_usd' => number_format($countedUsd, 2, '.', ''),
            'counted_cash_bs' => number_format($countedBs, 2, '.', ''),
            'difference_usd' => number_format($countedUsd - $expectedUsd, 2, '.', ''),
            'difference_bs' => number_format($countedBs - $expectedBs, 2, '.', ''),
            'expected_summary' => $summary,
            'closing_notes' => $data['closing_notes'] ?? null,
        ]);

        return $shift->fresh(['opener:id,name', 'closer:id,name']);
    }
}
