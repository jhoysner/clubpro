<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClubService;
use App\Models\MenuCategory;
use App\Models\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicCatalogController extends Controller
{
    public function services(Request $request): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');

        $whatsappDigits = $tenant->whatsapp ? preg_replace('/\D+/', '', $tenant->whatsapp) : null;

        $services = ClubService::query()
            ->where('is_published', true)
            ->orderBy('sort')
            ->orderBy('id')
            ->get()
            ->map(function (ClubService $service) use ($tenant, $whatsappDigits) {
                $message = $service->whatsapp_message
                    ?: "Hola {$tenant->name}, quiero más información sobre: {$service->title}.";

                return [
                    'id' => $service->id,
                    'category' => $service->category,
                    'title' => $service->title,
                    'subtitle' => $service->subtitle,
                    'description' => $service->description,
                    'schedule_text' => $service->schedule_text,
                    'price_label' => $service->price_label,
                    'image_url' => $service->image_url,
                    'whatsapp_url' => $whatsappDigits
                        ? 'https://wa.me/'.$whatsappDigits.'?text='.rawurlencode($message)
                        : null,
                ];
            })
            ->values();

        return response()->json([
            'services' => $services,
        ]);
    }

    public function menu(Request $request): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');
        $exchangeRate = (float) $tenant->exchange_rate;
        $section = $request->query('section');
        $search = trim((string) $request->query('q', ''));

        $categories = MenuCategory::query()
            ->where('show_on_public', true)
            ->when($section && in_array($section, MenuCategory::SECTIONS, true), fn ($q) => $q->where('section', $section))
            ->with(['items' => function ($q) use ($search) {
                $q->where('show_on_public_menu', true)
                    ->where('is_available', true)
                    ->when($search !== '', function ($sq) use ($search) {
                        $sq->where(function ($inner) use ($search) {
                            $inner->where('name', 'ilike', "%{$search}%")
                                ->orWhere('description', 'ilike', "%{$search}%");
                        });
                    })
                    ->orderBy('sort')
                    ->orderBy('name');
            }])
            ->orderBy('sort')
            ->orderBy('id')
            ->get()
            ->filter(fn (MenuCategory $cat) => $cat->items->isNotEmpty())
            ->map(function (MenuCategory $cat) use ($exchangeRate) {
                return [
                    'id' => $cat->id,
                    'name' => $cat->name,
                    'slug' => $cat->slug,
                    'icon' => $cat->icon,
                    'section' => $cat->section,
                    'items' => $cat->items->map(function ($item) use ($exchangeRate) {
                        $priceBs = number_format((float) $item->price_usd * $exchangeRate, 2, '.', '');

                        return [
                            'id' => $item->id,
                            'name' => $item->name,
                            'slug' => $item->slug,
                            'description' => $item->description,
                            'price_usd' => (string) $item->price_usd,
                            'price_bs' => $priceBs,
                            'is_rental' => $item->is_rental,
                            'track_stock' => $item->track_stock,
                            'in_stock' => ! $item->track_stock || $item->stock > 0,
                            'image_url' => $item->image_url,
                        ];
                    })->values(),
                ];
            })
            ->values();

        return response()->json([
            'exchange_rate' => (string) $tenant->exchange_rate,
            'categories' => $categories,
        ]);
    }
}
