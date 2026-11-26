<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Court;
use App\Models\CourtSport;
use App\Models\Sport;
use App\Models\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PanelCourtController extends Controller
{
    public function index(): JsonResponse
    {
        $courts = Court::query()
            ->with(['courtSports.sport:id,name,color,slug'])
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        return response()->json(['courts' => $courts]);
    }

    public function store(Request $request): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');

        if (Court::query()->count() >= $tenant->max_courts) {
            throw ValidationException::withMessages([
                'name' => ["Has alcanzado el límite de {$tenant->max_courts} canchas de tu plan actual."],
            ]);
        }

        $data = $this->validateCourt($request);

        $court = DB::transaction(function () use ($tenant, $data) {
            $baseSlug = Str::slug($data['name']) ?: 'cancha';
            $slug = $baseSlug;
            $i = 1;
            while (Court::query()->where('slug', $slug)->exists()) {
                $slug = $baseSlug.'-'.(++$i);
            }

            $court = Court::create([
                'tenant_id' => $tenant->id,
                'name' => $data['name'],
                'slug' => $slug,
                'surface_type' => $data['surface_type'],
                'description' => $data['description'] ?? null,
                'is_indoor' => $data['is_indoor'] ?? false,
                'has_lighting' => $data['has_lighting'] ?? true,
                'open_time' => $data['open_time'].':00',
                'close_time' => $data['close_time'].':00',
                'slot_minutes' => $data['slot_minutes'] ?? 60,
                'is_active' => $data['is_active'] ?? true,
                'sort' => $data['sort'] ?? 0,
            ]);

            if (! empty($data['sports'])) {
                $this->syncCourtSports($tenant, $court, $data['sports']);
            }

            return $court->load(['courtSports.sport:id,name,color,slug']);
        });

        return response()->json(['court' => $court], 201);
    }

    public function update(Request $request, Court $court): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');
        $data = $this->validateCourt($request, true);

        $court = DB::transaction(function () use ($tenant, $court, $data) {
            $updates = [];
            foreach (['name', 'surface_type', 'description', 'is_indoor', 'has_lighting', 'slot_minutes', 'is_active', 'sort'] as $field) {
                if (array_key_exists($field, $data)) {
                    $updates[$field] = $data[$field];
                }
            }
            if (array_key_exists('open_time', $data)) {
                $updates['open_time'] = $data['open_time'].':00';
            }
            if (array_key_exists('close_time', $data)) {
                $updates['close_time'] = $data['close_time'].':00';
            }

            $court->update($updates);

            if (array_key_exists('sports', $data)) {
                $this->syncCourtSports($tenant, $court, $data['sports'] ?? []);
            }

            return $court->fresh(['courtSports.sport:id,name,color,slug']);
        });

        return response()->json(['court' => $court]);
    }

    public function destroy(Court $court): JsonResponse
    {
        $court->delete();

        return response()->json(['ok' => true]);
    }

    private function validateCourt(Request $request, bool $isUpdate = false): array
    {
        $req = $isUpdate ? 'sometimes' : 'required';

        return $request->validate([
            'name' => [$req, 'required', 'string', 'max:100'],
            'surface_type' => [$req, Rule::in(Court::SURFACE_TYPES)],
            'description' => ['nullable', 'string', 'max:500'],
            'is_indoor' => ['nullable', 'boolean'],
            'has_lighting' => ['nullable', 'boolean'],
            'open_time' => [$req, 'date_format:H:i'],
            'close_time' => [$req, 'date_format:H:i'],
            'slot_minutes' => ['nullable', 'integer', 'in:30,45,60,90,120'],
            'is_active' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'integer', 'min:0'],
            'sports' => ['nullable', 'array'],
            'sports.*.sport_id' => ['required_with:sports', 'integer'],
            'sports.*.price_usd' => ['required_with:sports', 'numeric', 'min:0'],
            'sports.*.night_start_time' => ['nullable', 'date_format:H:i'],
            'sports.*.night_price_usd' => ['nullable', 'numeric', 'min:0'],
            'sports.*.weekend_price_usd' => ['nullable', 'numeric', 'min:0'],
            'sports.*.is_active' => ['nullable', 'boolean'],
        ]);
    }

    private function syncCourtSports(Tenant $tenant, Court $court, array $sportsInput): void
    {
        $validSportIds = Sport::query()->pluck('id')->all();
        $keepIds = [];

        foreach ($sportsInput as $item) {
            $sportId = (int) $item['sport_id'];
            if (! in_array($sportId, $validSportIds, true)) {
                continue;
            }
            $keepIds[] = $sportId;

            CourtSport::updateOrCreate(
                ['court_id' => $court->id, 'sport_id' => $sportId],
                [
                    'tenant_id' => $tenant->id,
                    'price_usd' => number_format((float) $item['price_usd'], 2, '.', ''),
                    'night_start_time' => ! empty($item['night_start_time']) ? $item['night_start_time'].':00' : null,
                    'night_price_usd' => isset($item['night_price_usd']) && $item['night_price_usd'] !== ''
                        ? number_format((float) $item['night_price_usd'], 2, '.', '')
                        : null,
                    'weekend_price_usd' => isset($item['weekend_price_usd']) && $item['weekend_price_usd'] !== ''
                        ? number_format((float) $item['weekend_price_usd'], 2, '.', '')
                        : null,
                    'is_active' => $item['is_active'] ?? true,
                ]
            );
        }

        CourtSport::query()
            ->where('court_id', $court->id)
            ->when(! empty($keepIds), fn ($q) => $q->whereNotIn('sport_id', $keepIds))
            ->when(empty($keepIds), fn ($q) => $q)
            ->delete();
    }
}
