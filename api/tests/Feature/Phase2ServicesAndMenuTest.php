<?php

use App\Models\ClubService;
use App\Models\MenuCategory;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Laravel\Sanctum\Sanctum;

it('serves published club services with whatsapp links on public endpoint', function () {
    $this->seed(DatabaseSeeder::class);

    $res = $this->withHeaders(['X-Tenant-Host' => 'arenaspalas.localhost:4004'])
        ->getJson('/api/public/services')
        ->assertOk();

    expect($res->json('services'))->toHaveCount(4);
    expect($res->json('services.0.whatsapp_url'))->toContain('https://wa.me/584245001234');
});

it('serves public QR menu grouped by categories with USD/Bs prices and section filtering', function () {
    $this->seed(DatabaseSeeder::class);

    $all = $this->withHeaders(['X-Tenant-Host' => 'arenaspalas.localhost:4004'])
        ->getJson('/api/public/menu')
        ->assertOk();

    expect($all->json('categories'))->toHaveCount(4);
    expect($all->json('categories.0.items.0.price_bs'))->not->toBeNull();

    $barOnly = $this->withHeaders(['X-Tenant-Host' => 'arenaspalas.localhost:4004'])
        ->getJson('/api/public/menu?section=bar')
        ->assertOk();

    expect($barOnly->json('categories'))->toHaveCount(1);
    expect($barOnly->json('categories.0.section'))->toBe('bar');

    $search = $this->withHeaders(['X-Tenant-Host' => 'arenaspalas.localhost:4004'])
        ->getJson('/api/public/menu?q=mojito')
        ->assertOk();

    expect($search->json('categories'))->toHaveCount(1);
    expect($search->json('categories.0.items.0.name'))->toContain('Mojito');
});

it('allows club panel users to manage services, menu categories, and menu items', function () {
    $this->seed(DatabaseSeeder::class);

    $owner = User::where('email', 'dueno@arenaspalas.com')->firstOrFail();
    Sanctum::actingAs($owner);

    $svc = $this->postJson('/api/panel/services', [
        'category' => 'academy',
        'title' => 'Clínica de Pádel Avanzado',
        'price_label' => '$20 / sesión',
        'is_published' => true,
    ])->assertCreated()
        ->assertJsonPath('service.title', 'Clínica de Pádel Avanzado');

    $this->putJson('/api/panel/services/'.$svc->json('service.id'), [
        'is_published' => false,
    ])->assertOk()
        ->assertJsonPath('service.is_published', false);

    $cat = $this->postJson('/api/panel/menu-categories', [
        'name' => 'Licores Premium',
        'section' => 'bar',
        'show_on_public' => true,
    ])->assertCreated();

    $item = $this->postJson('/api/panel/menu-items', [
        'menu_category_id' => $cat->json('category.id'),
        'name' => 'Botella Ron Santa Teresa 1796',
        'price_usd' => 55.00,
        'cost_usd' => 32.00,
        'track_stock' => true,
        'stock' => 10,
    ])->assertCreated()
        ->assertJsonPath('item.price_usd', '55.00');

    expect(ClubService::where('title', 'Clínica de Pádel Avanzado')->value('is_published'))->toBeFalse();
    expect(MenuCategory::where('slug', 'licores-premium')->exists())->toBeTrue();

    $this->deleteJson('/api/panel/menu-items/'.$item->json('item.id'))->assertOk();
});
