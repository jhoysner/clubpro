<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Tenant;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PanelAgendaController extends Controller
{
    public function index(Request $request, AvailabilityService $availability): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');

        $data = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'sport_id' => ['nullable', 'integer'],
        ]);

        $date = $data['date'] ?? now()->format('Y-m-d');
        $sportId = isset($data['sport_id']) ? (int) $data['sport_id'] : null;

        return response()->json($availability->panelAgenda($tenant, $date, $sportId));
    }

    public function storeBooking(Request $request, BookingService $bookingService): JsonResponse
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
            'status' => ['nullable', Rule::in([Booking::STATUS_PENDING_PAYMENT, Booking::STATUS_CONFIRMED, Booking::STATUS_CHECKED_IN])],
            'court_price_usd' => ['nullable', 'numeric', 'min:0'],
            'paid_usd' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
            'extras' => ['nullable', 'array'],
            'extras.*.name' => ['required_with:extras', 'string', 'max:120'],
            'extras.*.quantity' => ['nullable', 'integer', 'min:1', 'max:20'],
            'extras.*.unit_price_usd' => ['required_with:extras', 'numeric', 'min:0'],
        ]);

        $result = $bookingService->create($tenant, $data, 'panel', $request->user()->id);

        return response()->json($result, 201);
    }

    public function updateBooking(Request $request, Booking $booking, BookingService $bookingService): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');

        $data = $request->validate([
            'court_id' => ['sometimes', 'integer'],
            'sport_id' => ['sometimes', 'integer'],
            'date' => ['sometimes', 'date_format:Y-m-d'],
            'starts_time' => ['sometimes', 'date_format:H:i'],
            'ends_time' => ['sometimes', 'date_format:H:i'],
            'player_name' => ['sometimes', 'string', 'max:120'],
            'player_phone' => ['nullable', 'string', 'max:30'],
            'players_count' => ['sometimes', 'integer', 'min:1', 'max:30'],
            'status' => ['sometimes', Rule::in(Booking::STATUSES)],
            'paid_usd' => ['sometimes', 'numeric', 'min:0'],
            'cancelled_reason' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $updated = $bookingService->update($tenant, $booking, $data);

        return response()->json(['booking' => $updated]);
    }
}
