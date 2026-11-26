<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClubService;
use App\Models\Tenant;
use App\Services\ImageUploader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PanelClubServiceController extends Controller
{
    public function index(): JsonResponse
    {
        $services = ClubService::query()
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        return response()->json(['services' => $services]);
    }

    public function store(Request $request, ImageUploader $uploader): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');

        $data = $request->validate([
            'category' => ['required', Rule::in(ClubService::CATEGORIES)],
            'title' => ['required', 'string', 'max:140'],
            'subtitle' => ['nullable', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'schedule_text' => ['nullable', 'string', 'max:180'],
            'price_label' => ['nullable', 'string', 'max:80'],
            'whatsapp_message' => ['nullable', 'string', 'max:300'],
            'is_published' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'max:5120'],
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $uploader->upload($tenant, $request->file('image'), 'services');
        }

        $service = ClubService::create([
            'tenant_id' => $tenant->id,
            'category' => $data['category'],
            'title' => $data['title'],
            'subtitle' => $data['subtitle'] ?? null,
            'description' => $data['description'] ?? null,
            'schedule_text' => $data['schedule_text'] ?? null,
            'price_label' => $data['price_label'] ?? null,
            'image_path' => $imagePath,
            'whatsapp_message' => $data['whatsapp_message'] ?? null,
            'is_published' => $data['is_published'] ?? true,
            'sort' => $data['sort'] ?? 0,
        ]);

        return response()->json(['service' => $service], 201);
    }

    public function update(Request $request, ClubService $clubService, ImageUploader $uploader): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');

        $data = $request->validate([
            'category' => ['sometimes', Rule::in(ClubService::CATEGORIES)],
            'title' => ['sometimes', 'required', 'string', 'max:140'],
            'subtitle' => ['nullable', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'schedule_text' => ['nullable', 'string', 'max:180'],
            'price_label' => ['nullable', 'string', 'max:80'],
            'whatsapp_message' => ['nullable', 'string', 'max:300'],
            'is_published' => ['sometimes', 'boolean'],
            'sort' => ['sometimes', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'max:5120'],
        ]);

        if ($request->hasFile('image')) {
            $uploader->delete($clubService->image_path);
            $data['image_path'] = $uploader->upload($tenant, $request->file('image'), 'services');
        }

        unset($data['image']);
        $clubService->update($data);

        return response()->json(['service' => $clubService->fresh()]);
    }

    public function destroy(ClubService $clubService, ImageUploader $uploader): JsonResponse
    {
        $uploader->delete($clubService->image_path);
        $clubService->delete();

        return response()->json(['ok' => true]);
    }
}
