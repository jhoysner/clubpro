<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\OwnerBalanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PanelOwnerController extends Controller
{
    public function __construct(
        private readonly OwnerBalanceService $balanceService,
    ) {}

    public function balance(Request $request): JsonResponse
    {
        $month = $this->resolveMonth($request);
        $tenant = $request->user()->tenant;

        $balance = $this->balanceService->monthlyBalance($tenant, $month);
        unset($balance['records']);

        return response()->json($balance);
    }

    public function exportXlsx(Request $request): Response
    {
        $month = $this->resolveMonth($request);
        $tenant = $request->user()->tenant;

        $binary = $this->balanceService->buildMonthlyXlsx($tenant, $month);
        $filename = "balance_{$tenant->slug}_{$month}.xlsx";

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    private function resolveMonth(Request $request): string
    {
        $month = (string) $request->query('month', now()->format('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', $month)) {
            return now()->format('Y-m');
        }

        return $month;
    }
}
