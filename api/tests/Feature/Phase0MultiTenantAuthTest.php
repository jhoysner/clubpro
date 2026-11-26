<?php

use App\Models\Tenant;
use App\Models\User;
use App\Support\CurrentTenant;
use Database\Seeders\DatabaseSeeder;
use Laravel\Sanctum\Sanctum;

it('resolves public club by subdomain via X-Tenant-Host header', function () {
    $this->seed(DatabaseSeeder::class);

    $response = $this->withHeaders(['X-Tenant-Host' => 'arenaspalas.localhost:4004'])
        ->getJson('/api/public/club');

    $response->assertOk()
        ->assertJsonPath('club.slug', 'arenaspalas')
        ->assertJsonPath('club.name', 'Arenas Palas Club')
        ->assertJsonPath('club.booking_mode', 'pre_booking_whatsapp')
        ->assertJsonPath('club.features.bookings', true);
});

it('resolves public club by custom domain', function () {
    Tenant::create([
        'name' => 'Barinas Padel Club',
        'slug' => 'barinaspadel',
        'subdomain' => 'barinaspadel',
        'custom_domain' => 'barinaspadelclub.com',
        'status' => Tenant::STATUS_ACTIVE,
    ]);

    $this->withHeaders(['X-Tenant-Host' => 'barinaspadelclub.com'])
        ->getJson('/api/public/club')
        ->assertOk()
        ->assertJsonPath('club.slug', 'barinaspadel');
});

it('returns 404 for unknown club host and 403 for suspended club', function () {
    $this->withHeaders(['X-Tenant-Host' => 'noexiste.localhost:4004'])
        ->getJson('/api/public/club')
        ->assertNotFound();

    Tenant::create([
        'name' => 'Club Suspendido',
        'slug' => 'suspendido',
        'subdomain' => 'suspendido',
        'status' => Tenant::STATUS_SUSPENDED,
    ]);

    $this->withHeaders(['X-Tenant-Host' => 'suspendido.localhost:4004'])
        ->getJson('/api/public/club')
        ->assertForbidden()
        ->assertJsonPath('message', 'Este club se encuentra suspendido temporalmente.');
});

it('authenticates users and blocks suspended club members', function () {
    $this->seed(DatabaseSeeder::class);

    $this->postJson('/api/auth/login', [
        'email' => 'dueno@arenaspalas.com',
        'password' => 'password',
    ])->assertOk()
        ->assertJsonPath('user.role', 'owner')
        ->assertJsonPath('tenant.slug', 'arenaspalas');

    // Suspend club and verify login + panel access return 403
    $club = Tenant::where('slug', 'arenaspalas')->firstOrFail();
    $club->update(['status' => Tenant::STATUS_SUSPENDED]);

    $this->postJson('/api/auth/login', [
        'email' => 'dueno@arenaspalas.com',
        'password' => 'password',
    ])->assertForbidden();

    $owner = User::where('email', 'dueno@arenaspalas.com')->firstOrFail();
    Sanctum::actingAs($owner);

    $this->getJson('/api/panel/dashboard')->assertForbidden();
});

it('enforces owner-only club updates in panel', function () {
    $this->seed(DatabaseSeeder::class);

    $receptionist = User::where('email', 'recepcion@arenaspalas.com')->firstOrFail();
    Sanctum::actingAs($receptionist);

    $this->getJson('/api/panel/dashboard')
        ->assertOk()
        ->assertJsonPath('club.slug', 'arenaspalas');

    $this->putJson('/api/panel/club', ['name' => 'Cambio No Permitido'])
        ->assertForbidden();

    $owner = User::where('email', 'dueno@arenaspalas.com')->firstOrFail();
    Sanctum::actingAs($owner);

    $this->putJson('/api/panel/club', [
        'name' => 'Arenas Palas Club Barinas',
        'exchange_rate' => 81.2500,
    ])->assertOk()
        ->assertJsonPath('club.name', 'Arenas Palas Club Barinas')
        ->assertJsonPath('club.exchange_rate', '81.2500');
});

it('allows super_admin to manage clubs and blocks non-super_admin users', function () {
    $this->seed(DatabaseSeeder::class);

    $owner = User::where('email', 'dueno@arenaspalas.com')->firstOrFail();
    Sanctum::actingAs($owner);
    $this->getJson('/api/admin/tenants')->assertForbidden();

    $superAdmin = User::where('email', 'admin@clubpro.app')->firstOrFail();
    Sanctum::actingAs($superAdmin);

    $this->getJson('/api/admin/stats')
        ->assertOk()
        ->assertJsonPath('total_tenants', 1)
        ->assertJsonPath('active_tenants', 1);

    $created = $this->postJson('/api/admin/tenants', [
        'name' => 'Padel Sport Barinas',
        'subdomain' => 'padelsport',
        'city' => 'Barinas',
        'max_courts' => 10,
        'owner_name' => 'Luis Pérez',
        'owner_email' => 'luis@padelsport.com',
        'owner_password' => 'secret123',
    ])->assertCreated()
        ->assertJsonPath('tenant.subdomain', 'padelsport')
        ->assertJsonPath('owner.role', 'owner');

    $tenantId = $created->json('tenant.id');

    $this->patchJson("/api/admin/tenants/{$tenantId}/status", [
        'status' => Tenant::STATUS_SUSPENDED,
    ])->assertOk()
        ->assertJsonPath('tenant.status', Tenant::STATUS_SUSPENDED);
});

it('clears CurrentTenant after each request', function () {
    $this->seed(DatabaseSeeder::class);

    $this->withHeaders(['X-Tenant-Host' => 'arenaspalas.localhost:4004'])
        ->getJson('/api/public/club')
        ->assertOk();

    expect(CurrentTenant::active())->toBeFalse();
});
