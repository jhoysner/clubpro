<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Court;
use App\Models\CourtBlock;
use App\Models\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PanelCourtBlockController extends Controller
{
    public function index(): JsonResponse
    {
        $blocks = CourtBlock::query()
            ->with('court:id,name')
            ->orderByDesc('created_at')
            ->get();

        return response()->json(['blocks' => $blocks]);
    }

    public function store(Request $request): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');

        $data = $request->validate([
            'court_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:140'],
            'block_type' => ['required', Rule::in(CourtBlock::BLOCK_TYPES)],
            'day_of_week' => ['nullable', 'integer', 'min:0', 'max:6'],
            'specific_date' => ['nullable', 'date_format:Y-m-d'],
            'starts_time' => ['required', 'date_format:H:i'],
            'ends_time' => ['required', 'date_format:H:i', 'after:starts_time'],
            'starts_on' => ['nullable', 'date_format:Y-m-d'],
            'ends_on' => ['nullable', 'date_format:Y-m-d'],
            'is_active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        // Verifica que la cancha pertenezca al tenant actual
        $court = Court::query()->findOrFail($data['court_id']);

        $block = CourtBlock::create([
            'tenant_id' => $tenant->id,
            'court_id' => $court->id,
            'user_id' => $request->user()->id,
            'title' => $data['title'],
            'block_type' => $data['block_type'],
            'day_of_week' => $data['specific_date'] ? null : ($data['day_of_week'] ?? null),
            'specific_date' => $data['specific_date'] ?? null,
            'starts_time' => $data['starts_time'].':00',
            'ends_time' => $data['ends_time'].':00',
            'starts_on' => $data['starts_on'] ?? null,
            'ends_on' => $data['ends_on'] ?? null,
            'is_active' => $data['is_active'] ?? true,
            'notes' => $data['notes'] ?? null,
        ]);

        return response()->json(['block' => $block->load('court:id,name')], 201);
    }

    public function update(Request $request, CourtBlock $courtBlock): JsonResponse
    {
        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:140'],
            'block_type' => ['sometimes', Rule::in(CourtBlock::BLOCK_TYPES)],
            'day_of_week' => ['nullable', 'integer', 'min:0', 'max:6'],
            'specific_date' => ['nullable', 'date_format:Y-m-d'],
            'starts_time' => ['sometimes', 'date_format:H:i'],
            'ends_time' => ['sometimes', 'date_format:H:i'],
            'is_active' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        if (isset($data['starts_time'])) {
            $data['starts_time'] .= ':00';
        }
        if (isset($data['ends_time'])) {
            $data['ends_time'] .= ':00';
        }

        $courtBlock->update($data);

        return response()->json(['block' => $courtBlock->fresh('court:id,name')]);
    }

    public function destroy(CourtBlock $courtBlock): JsonResponse
    {
        $courtBlock->delete();

        return response()->json(['ok' => true]);
    }
}
