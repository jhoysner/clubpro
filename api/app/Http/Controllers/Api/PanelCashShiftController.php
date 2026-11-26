<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CashShift;
use App\Models\Tenant;
use App\Services\CashShiftService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PanelCashShiftController extends Controller
{
    public function index(CashShiftService $service): JsonResponse
    {
        $active = CashShift::query()
            ->where('status', CashShift::STATUS_OPEN)
            ->with('opener:id,name')
            ->latest('opened_at')
            ->first();

        $history = CashShift::query()
            ->where('status', CashShift::STATUS_CLOSED)
            ->with(['opener:id,name', 'closer:id,name'])
            ->latest('closed_at')
            ->limit(30)
            ->get();

        return response()->json([
            'active_shift' => $active,
            'live_summary' => $active ? $service->buildLiveSummary($active) : null,
            'history' => $history,
        ]);
    }

    public function open(Request $request, CashShiftService $service): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');

        $data = $request->validate([
            'opening_usd' => ['nullable', 'numeric', 'min:0'],
            'opening_bs' => ['nullable', 'numeric', 'min:0'],
            'opening_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $shift = $service->open($tenant, $request->user(), $data);

        return response()->json([
            'shift' => $shift,
            'live_summary' => $service->buildLiveSummary($shift),
        ], 201);
    }

    public function close(Request $request, CashShift $cashShift, CashShiftService $service): JsonResponse
    {
        $data = $request->validate([
            'counted_cash_usd' => ['required', 'numeric', 'min:0'],
            'counted_cash_bs' => ['required', 'numeric', 'min:0'],
            'closing_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $closed = $service->close($cashShift, $request->user(), $data);

        return response()->json(['shift' => $closed]);
    }
}
