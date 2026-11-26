<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Sport;
use App\Models\Tenant;
use App\Services\ImageUploader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PanelSportController extends Controller
{
    public function index(): JsonResponse
    {
        $sports = Sport::query()
            ->withCount('courts')
            ->orderBy('sort')
            ->orderBy('name')
            ->get();

        return response()->json(['sports' => $sports]);
    }

    public function store(Request $request, ImageUploader $uploader): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'icon' => ['nullable', 'string', 'max:60'],
            'color' => ['nullable', 'string', 'max:20'],
            'default_slot_minutes' => ['nullable', 'integer', 'in:30,45,60,90,120'],
            'is_active' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'max:5120'],
        ]);

        $baseSlug = Str::slug($data['name']) ?: 'deporte';
        $slug = $baseSlug;
        $i = 1;
        while (Sport::query()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.(++$i);
        }

        $imagePath = $request->hasFile('image')
            ? $uploader->upload($tenant, $request->file('image'), 'sports')
            : null;

        $sport = Sport::create([
            'tenant_id' => $tenant->id,
            'name' => $data['name'],
            'slug' => $slug,
            'icon' => $data['icon'] ?? 'trophy',
            'color' => $data['color'] ?? '#0d9488',
            'image_path' => $imagePath,
            'default_slot_minutes' => $data['default_slot_minutes'] ?? 60,
            'is_active' => $data['is_active'] ?? true,
            'sort' => $data['sort'] ?? 0,
        ]);

        return response()->json(['sport' => $sport->loadCount('courts')], 201);
    }

    public function update(Request $request, Sport $sport, ImageUploader $uploader): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:80'],
            'icon' => ['nullable', 'string', 'max:60'],
            'color' => ['nullable', 'string', 'max:20'],
            'default_slot_minutes' => ['sometimes', 'integer', 'in:30,45,60,90,120'],
            'is_active' => ['sometimes', 'boolean'],
            'sort' => ['sometimes', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'max:5120'],
        ]);

        unset($data['image']);

        if ($request->hasFile('image')) {
            $uploader->delete($sport->image_path);
            $data['image_path'] = $uploader->upload($tenant, $request->file('image'), 'sports');
        }

        $sport->update($data);

        return response()->json(['sport' => $sport->fresh()->loadCount('courts')]);
    }

    public function destroy(Sport $sport, ImageUploader $uploader): JsonResponse
    {
        $uploader->delete($sport->image_path);
        $sport->delete();

        return response()->json(['ok' => true]);
    }
}
