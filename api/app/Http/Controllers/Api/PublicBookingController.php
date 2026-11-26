<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Sport;
use App\Models\Tenant;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicBookingController extends Controller
{
    public function availability(Request $request, AvailabilityService $availability): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');

        $data = $request->validate([
            'sport_id' => ['required', 'integer'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $sport = Sport::query()
            ->where('is_active', true)
            ->findOrFail($data['sport_id']);

        $date = $data['date'] ?? now()->format('Y-m-d');

        return response()->json($availability->publicGrid($tenant, $sport, $date));
    }

    public function store(Request $request, BookingService $bookingService): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');

        $data = $request->validate([
            'court_id' => ['required', 'integer'],
            'sport_id' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d'],
            'starts_time' => ['required', 'date_format:H:i'],
            'ends_time' => ['required', 'date_format:H:i'],
            'player_name' => ['required', 'string', 'max:120'],
            'player_phone' => ['nullable', 'string', 'max:30'],
            'players_count' => ['nullable', 'integer', 'min:1', 'max:30'],
            'notes' => ['nullable', 'string', 'max:500'],
            'extras' => ['nullable', 'array'],
            'extras.*.name' => ['required_with:extras', 'string', 'max:120'],
            'extras.*.quantity' => ['nullable', 'integer', 'min:1', 'max:20'],
            'extras.*.unit_price_usd' => ['required_with:extras', 'numeric', 'min:0'],
        ]);

        $result = $bookingService->create($tenant, $data, 'web');

        return response()->json($result, $result['booking'] ? 201 : 200);
    }
}
