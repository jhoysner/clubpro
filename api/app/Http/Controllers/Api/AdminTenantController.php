<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminTenantController extends Controller
{
    public function stats(): JsonResponse
    {
        return response()->json([
            'total_tenants' => Tenant::count(),
            'active_tenants' => Tenant::where('status', Tenant::STATUS_ACTIVE)->count(),
            'suspended_tenants' => Tenant::where('status', Tenant::STATUS_SUSPENDED)->count(),
            'total_users' => User::whereNotNull('tenant_id')->count(),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $query = Tenant::query()->withCount('users')->orderByDesc('created_at');

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('subdomain', 'ilike', "%{$search}%")
                    ->orWhere('custom_domain', 'ilike', "%{$search}%")
                    ->orWhere('city', 'ilike', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            if (in_array($status, [Tenant::STATUS_ACTIVE, Tenant::STATUS_SUSPENDED], true)) {
                $query->where('status', $status);
            }
        }

        return response()->json([
            'tenants' => $query->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'subdomain' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9-]+$/', 'unique:tenants,subdomain'],
            'custom_domain' => ['nullable', 'string', 'max:150', 'unique:tenants,custom_domain'],
            'theme' => ['nullable', 'string', 'max:40'],
            'primary_color' => ['nullable', 'string', 'max:20'],
            'secondary_color' => ['nullable', 'string', 'max:20'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'city' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'schedule_text' => ['nullable', 'string', 'max:255'],
            'exchange_rate' => ['nullable', 'numeric', 'min:0'],
            'booking_mode' => ['nullable', Rule::in(Tenant::BOOKING_MODES)],
            'hold_minutes' => ['nullable', 'integer', 'min:5', 'max:120'],
            'max_courts' => ['nullable', 'integer', 'min:1', 'max:100'],
            'features' => ['nullable', 'array'],
            'billing_notes' => ['nullable', 'string'],
            'owner_name' => ['required', 'string', 'max:120'],
            'owner_email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'owner_password' => ['required', 'string', 'min:6'],
        ]);

        $subdomain = strtolower($data['subdomain']);
        $slug = Str::slug($subdomain);

        $result = DB::transaction(function () use ($data, $subdomain, $slug) {
            $tenant = Tenant::create([
                'name' => $data['name'],
                'slug' => $slug,
                'subdomain' => $subdomain,
                'custom_domain' => isset($data['custom_domain']) ? strtolower(trim($data['custom_domain'])) ?: null : null,
                'theme' => $data['theme'] ?? 'club_base',
                'primary_color' => $data['primary_color'] ?? '#0d9488',
                'secondary_color' => $data['secondary_color'] ?? '#f59e0b',
                'whatsapp' => $data['whatsapp'] ?? null,
                'city' => $data['city'] ?? null,
                'address' => $data['address'] ?? null,
                'schedule_text' => $data['schedule_text'] ?? 'Lunes a Domingo · 7:00 am – 11:00 pm',
                'exchange_rate' => $data['exchange_rate'] ?? 0,
                'exchange_rate_updated_at' => isset($data['exchange_rate']) ? now() : null,
                'booking_mode' => $data['booking_mode'] ?? Tenant::BOOKING_MODE_PRE_BOOKING,
                'hold_minutes' => $data['hold_minutes'] ?? 20,
                'max_courts' => $data['max_courts'] ?? 6,
                'features' => array_merge(config('clubpro.default_features'), $data['features'] ?? []),
                'status' => Tenant::STATUS_ACTIVE,
                'billing_notes' => $data['billing_notes'] ?? null,
            ]);

            $owner = User::create([
                'tenant_id' => $tenant->id,
                'name' => $data['owner_name'],
                'email' => strtolower($data['owner_email']),
                'password' => $data['owner_password'],
                'role' => User::ROLE_OWNER,
                'is_active' => true,
            ]);

            return [$tenant, $owner];
        });

        [$tenant, $owner] = $result;

        return response()->json([
            'tenant' => $tenant->loadCount('users'),
            'owner' => [
                'id' => $owner->id,
                'name' => $owner->name,
                'email' => $owner->email,
                'role' => $owner->role,
            ],
        ], 201);
    }

    public function show(Tenant $tenant): JsonResponse
    {
        return response()->json([
            'tenant' => $tenant->load(['users:id,tenant_id,name,email,role,is_active,created_at']),
        ]);
    }

    public function update(Request $request, Tenant $tenant): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'subdomain' => [
                'sometimes',
                'required',
                'string',
                'max:60',
                'regex:/^[a-z0-9-]+$/',
                Rule::unique('tenants', 'subdomain')->ignore($tenant->id),
            ],
            'custom_domain' => [
                'nullable',
                'string',
                'max:150',
                Rule::unique('tenants', 'custom_domain')->ignore($tenant->id),
            ],
            'theme' => ['sometimes', 'string', 'max:40'],
            'primary_color' => ['sometimes', 'string', 'max:20'],
            'secondary_color' => ['sometimes', 'string', 'max:20'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'city' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'schedule_text' => ['nullable', 'string', 'max:255'],
            'booking_mode' => ['sometimes', Rule::in(Tenant::BOOKING_MODES)],
            'hold_minutes' => ['sometimes', 'integer', 'min:5', 'max:120'],
            'max_courts' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'features' => ['sometimes', 'array'],
            'status' => ['sometimes', Rule::in([Tenant::STATUS_ACTIVE, Tenant::STATUS_SUSPENDED])],
            'billing_notes' => ['nullable', 'string'],
        ]);

        if (array_key_exists('subdomain', $data)) {
            $data['subdomain'] = strtolower($data['subdomain']);
            $data['slug'] = Str::slug($data['subdomain']);
        }

        if (array_key_exists('custom_domain', $data)) {
            $data['custom_domain'] = $data['custom_domain'] ? strtolower(trim($data['custom_domain'])) : null;
        }

        if (array_key_exists('features', $data)) {
            $data['features'] = array_merge($tenant->features ?? config('clubpro.default_features'), $data['features']);
        }

        $tenant->update($data);

        return response()->json([
            'tenant' => $tenant->fresh()->loadCount('users'),
        ]);
    }

    public function updateStatus(Request $request, Tenant $tenant): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([Tenant::STATUS_ACTIVE, Tenant::STATUS_SUSPENDED])],
        ]);

        $tenant->update(['status' => $data['status']]);

        return response()->json([
            'tenant' => $tenant->fresh()->loadCount('users'),
        ]);
    }
}
