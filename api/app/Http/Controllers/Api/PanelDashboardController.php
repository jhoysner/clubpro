<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PanelDashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');

        return response()->json([
            'club' => $tenant,
            'summary' => [
                'users_count' => $tenant->users()->count(),
                'active_users_count' => $tenant->users()->where('is_active', true)->count(),
                'sports_count' => $tenant->sports()->where('is_active', true)->count(),
                'courts_count' => $tenant->courts()->where('is_active', true)->count(),
                'today_bookings_count' => $tenant->bookings()->whereDate('date', now()->format('Y-m-d'))->occupying()->count(),
                'max_courts' => $tenant->max_courts,
                'booking_mode' => $tenant->booking_mode,
                'hold_minutes' => $tenant->hold_minutes,
                'exchange_rate' => $tenant->exchange_rate,
                'exchange_rate_updated_at' => $tenant->exchange_rate_updated_at,
                'features' => $tenant->features ?? config('clubpro.default_features'),
            ],
        ]);
    }

    public function showClub(Request $request): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');

        return response()->json(['club' => $tenant]);
    }

    public function updateClub(Request $request): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'primary_color' => ['sometimes', 'required', 'string', 'max:20'],
            'secondary_color' => ['sometimes', 'required', 'string', 'max:20'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'city' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'maps_url' => ['nullable', 'url', 'max:500'],
            'schedule_text' => ['nullable', 'string', 'max:255'],
            'social_links' => ['nullable', 'array'],
            'exchange_rate' => ['sometimes', 'numeric', 'min:0'],
            'booking_mode' => ['sometimes', Rule::in(Tenant::BOOKING_MODES)],
            'hold_minutes' => ['sometimes', 'integer', 'min:5', 'max:120'],
            'landing_config' => ['nullable', 'array'],
        ]);

        if (array_key_exists('exchange_rate', $data)) {
            $data['exchange_rate_updated_at'] = now();
        }

        $tenant->update($data);

        return response()->json([
            'club' => $tenant->fresh(),
        ]);
    }
}
