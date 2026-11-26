<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Tenant;
use App\Services\ImageUploader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PanelMenuController extends Controller
{
    public function categories(): JsonResponse
    {
        $categories = MenuCategory::query()
            ->withCount('items')
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        return response()->json(['categories' => $categories]);
    }

    public function storeCategory(Request $request): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'icon' => ['nullable', 'string', 'max:60'],
            'section' => ['required', Rule::in(MenuCategory::SECTIONS)],
            'show_on_public' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'integer', 'min:0'],
        ]);

        $baseSlug = Str::slug($data['name']) ?: 'categoria';
        $slug = $baseSlug;
        $i = 1;
        while (MenuCategory::query()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.(++$i);
        }

        $category = MenuCategory::create([
            'tenant_id' => $tenant->id,
            'name' => $data['name'],
            'slug' => $slug,
            'icon' => $data['icon'] ?? null,
            'section' => $data['section'],
            'show_on_public' => $data['show_on_public'] ?? true,
            'sort' => $data['sort'] ?? 0,
        ]);

        return response()->json(['category' => $category->loadCount('items')], 201);
    }

    public function updateCategory(Request $request, MenuCategory $menuCategory): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'icon' => ['nullable', 'string', 'max:60'],
            'section' => ['sometimes', Rule::in(MenuCategory::SECTIONS)],
            'show_on_public' => ['sometimes', 'boolean'],
            'sort' => ['sometimes', 'integer', 'min:0'],
        ]);

        $menuCategory->update($data);

        return response()->json(['category' => $menuCategory->fresh()->loadCount('items')]);
    }

    public function destroyCategory(MenuCategory $menuCategory): JsonResponse
    {
        $menuCategory->delete();

        return response()->json(['ok' => true]);
    }

    public function items(Request $request): JsonResponse
    {
        $query = MenuItem::query()
            ->with('category:id,name,section')
            ->orderBy('sort')
            ->orderBy('name');

        if ($categoryId = $request->query('category_id')) {
            $query->where('menu_category_id', (int) $categoryId);
        }

        if ($section = $request->query('section')) {
            $query->whereHas('category', fn ($q) => $q->where('section', $section));
        }

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('sku', 'ilike', "%{$search}%")
                    ->orWhere('description', 'ilike', "%{$search}%");
            });
        }

        return response()->json(['items' => $query->get()]);
    }

    public function storeItem(Request $request, ImageUploader $uploader): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');

        $data = $request->validate([
            'menu_category_id' => ['required', 'integer'],
            'sku' => ['nullable', 'string', 'max:60'],
            'name' => ['required', 'string', 'max:140'],
            'description' => ['nullable', 'string', 'max:1000'],
            'price_usd' => ['required', 'numeric', 'min:0'],
            'cost_usd' => ['nullable', 'numeric', 'min:0'],
            'is_rental' => ['nullable', 'boolean'],
            'track_stock' => ['nullable', 'boolean'],
            'stock' => ['nullable', 'integer', 'min:0'],
            'min_stock' => ['nullable', 'integer', 'min:0'],
            'show_on_public_menu' => ['nullable', 'boolean'],
            'is_available' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'max:5120'],
        ]);

        // Verifica que la categoría pertenezca al tenant actual
        $category = MenuCategory::query()->findOrFail($data['menu_category_id']);

        $baseSlug = Str::slug($data['name']) ?: 'producto';
        $slug = $baseSlug;
        $i = 1;
        while (MenuItem::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.(++$i);
        }

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $uploader->upload($tenant, $request->file('image'), 'menu');
        }

        $item = MenuItem::create([
            'tenant_id' => $tenant->id,
            'menu_category_id' => $category->id,
            'sku' => $data['sku'] ?? null,
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'price_usd' => number_format((float) $data['price_usd'], 2, '.', ''),
            'cost_usd' => isset($data['cost_usd']) && $data['cost_usd'] !== ''
                ? number_format((float) $data['cost_usd'], 2, '.', '')
                : null,
            'is_rental' => $data['is_rental'] ?? ($category->section === 'rental'),
            'track_stock' => $data['track_stock'] ?? false,
            'stock' => $data['stock'] ?? 0,
            'min_stock' => $data['min_stock'] ?? 0,
            'image_path' => $imagePath,
            'show_on_public_menu' => $data['show_on_public_menu'] ?? true,
            'is_available' => $data['is_available'] ?? true,
            'sort' => $data['sort'] ?? 0,
        ]);

        return response()->json(['item' => $item->load('category:id,name,section')], 201);
    }

    public function updateItem(Request $request, MenuItem $menuItem, ImageUploader $uploader): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');

        $data = $request->validate([
            'menu_category_id' => ['sometimes', 'integer'],
            'sku' => ['nullable', 'string', 'max:60'],
            'name' => ['sometimes', 'required', 'string', 'max:140'],
            'description' => ['nullable', 'string', 'max:1000'],
            'price_usd' => ['sometimes', 'numeric', 'min:0'],
            'cost_usd' => ['nullable', 'numeric', 'min:0'],
            'is_rental' => ['sometimes', 'boolean'],
            'track_stock' => ['sometimes', 'boolean'],
            'stock' => ['sometimes', 'integer', 'min:0'],
            'min_stock' => ['sometimes', 'integer', 'min:0'],
            'show_on_public_menu' => ['sometimes', 'boolean'],
            'is_available' => ['sometimes', 'boolean'],
            'sort' => ['sometimes', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'max:5120'],
        ]);

        if (isset($data['menu_category_id'])) {
            MenuCategory::query()->findOrFail($data['menu_category_id']);
        }
        if (isset($data['price_usd'])) {
            $data['price_usd'] = number_format((float) $data['price_usd'], 2, '.', '');
        }
        if (array_key_exists('cost_usd', $data)) {
            $data['cost_usd'] = $data['cost_usd'] !== null && $data['cost_usd'] !== ''
                ? number_format((float) $data['cost_usd'], 2, '.', '')
                : null;
        }
        if ($request->hasFile('image')) {
            $uploader->delete($menuItem->image_path);
            $data['image_path'] = $uploader->upload($tenant, $request->file('image'), 'menu');
        }

        unset($data['image']);
        $menuItem->update($data);

        return response()->json(['item' => $menuItem->fresh('category:id,name,section')]);
    }

    public function destroyItem(MenuItem $menuItem, ImageUploader $uploader): JsonResponse
    {
        $uploader->delete($menuItem->image_path);
        $menuItem->delete();

        return response()->json(['ok' => true]);
    }
}
