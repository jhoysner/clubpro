<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CourtSport;
use App\Models\MenuItem;
use App\Models\Sport;
use App\Models\Tenant;
use App\Services\ImageUploader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicClubController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');

        $sportImages = $tenant->landing_config['sport_images'] ?? [];

        $sports = Sport::query()
            ->where('is_active', true)
            ->orderBy('sort')
            ->orderBy('name')
            ->get()
            ->map(function (Sport $sport) use ($sportImages) {
                $activeLinks = CourtSport::query()
                    ->where('sport_id', $sport->id)
                    ->where('is_active', true)
                    ->whereHas('court', fn ($q) => $q->where('is_active', true))
                    ->get();

                $minPrice = $activeLinks->min('price_usd');
                $imgPath = $sport->image_path ?: ($sportImages[$sport->slug] ?? null);

                return [
                    'id' => $sport->id,
                    'name' => $sport->name,
                    'slug' => $sport->slug,
                    'icon' => $sport->icon,
                    'color' => $sport->color,
                    'image_url' => ImageUploader::url($imgPath),
                    'default_slot_minutes' => $sport->default_slot_minutes,
                    'courts_count' => $activeLinks->count(),
                    'min_price_usd' => $minPrice !== null ? number_format((float) $minPrice, 2, '.', '') : null,
                ];
            })
            ->values();

        $featuredMenu = MenuItem::query()
            ->with('category:id,name,section')
            ->where('show_on_public_menu', true)
            ->where('is_available', true)
            ->whereNotNull('image_path')
            ->orderBy('sort')
            ->orderBy('id')
            ->limit(4)
            ->get()
            ->map(fn (MenuItem $item) => [
                'id' => $item->id,
                'name' => $item->name,
                'description' => $item->description,
                'price_usd' => (string) $item->price_usd,
                'category_name' => $item->category?->name,
                'image_url' => ImageUploader::url($item->image_path),
            ])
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
                'logo_url' => $tenant->logo_url,
                'cover_path' => $tenant->cover_path,
                'cover_url' => $tenant->cover_url,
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
                'featured_menu' => $featuredMenu,
            ],
        ]);
    }
}
