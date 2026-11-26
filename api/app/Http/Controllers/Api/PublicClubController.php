<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CourtSport;
use App\Models\MenuItem;
use App\Models\Sport;
use App\Models\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicClubController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');

        $sports = Sport::query()
            ->where('is_active', true)
            ->orderBy('sort')
            ->orderBy('name')
            ->get()
            ->map(function (Sport $sport) {
                $activeLinks = CourtSport::query()
                    ->where('sport_id', $sport->id)
                    ->where('is_active', true)
                    ->whereHas('court', fn ($q) => $q->where('is_active', true))
                    ->get();

                $minPrice = $activeLinks->min('price_usd');

                return [
                    'id' => $sport->id,
                    'name' => $sport->name,
                    'slug' => $sport->slug,
                    'icon' => $sport->icon,
                    'color' => $sport->color,
                    'default_slot_minutes' => $sport->default_slot_minutes,
                    'courts_count' => $activeLinks->count(),
                    'min_price_usd' => $minPrice !== null ? number_format((float) $minPrice, 2, '.', '') : null,
                ];
            })
            ->values();

        $rentals = MenuItem::query()
            ->where('is_rental', true)
            ->where('is_available', true)
            ->orderBy('sort')
            ->orderBy('name')
            ->get()
            ->map(fn (MenuItem $item) => [
                'id' => $item->id,
                'name' => $item->name,
                'price_usd' => (string) $item->price_usd,
            ])
            ->values();

        return response()->json([
            'club' => [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'slug' => $tenant->slug,
                'subdomain' => $tenant->subdomain,
                'custom_domain' => $tenant->custom_domain,
                'theme' => $tenant->theme,
                'logo_path' => $tenant->logo_path,
                'cover_path' => $tenant->cover_path,
                'primary_color' => $tenant->primary_color,
                'secondary_color' => $tenant->secondary_color,
                'whatsapp' => $tenant->whatsapp,
                'phone' => $tenant->phone,
                'email' => $tenant->email,
                'city' => $tenant->city,
                'address' => $tenant->address,
                'maps_url' => $tenant->maps_url,
                'schedule_text' => $tenant->schedule_text,
                'social_links' => $tenant->social_links ?? [],
                'exchange_rate' => $tenant->exchange_rate,
                'exchange_rate_updated_at' => $tenant->exchange_rate_updated_at,
                'booking_mode' => $tenant->booking_mode,
                'hold_minutes' => $tenant->hold_minutes,
                'features' => $tenant->features ?? config('clubpro.default_features'),
                'landing_config' => $tenant->landing_config ?? [],
                'sports' => $sports,
                'rentals' => $rentals,
            ],
        ]);
    }
}
