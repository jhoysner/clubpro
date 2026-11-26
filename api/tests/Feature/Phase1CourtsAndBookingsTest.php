<?php

use App\Models\Booking;
use App\Models\Court;
use App\Models\Sport;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Laravel\Sanctum\Sanctum;

it('blocks shared physical court across different sports (golden anti-double-booking rule)', function () {
    $this->seed(DatabaseSeeder::class);

    $today = now()->format('Y-m-d');
    $beachTennis = Sport::where('slug', 'beach-tennis')->firstOrFail();
    $arena1 = Court::where('slug', 'cancha-arena-1')->firstOrFail();

    // Seeder already booked Cancha Arena 1 from 19:00 to 20:00 for Volley Beach.
    // Querying availability for Beach Tennis must show 19:00 as booked on Cancha Arena 1.
    $grid = $this->withHeaders(['X-Tenant-Host' => 'arenaspalas.localhost:4004'])
        ->getJson("/api/public/availability?sport_id={$beachTennis->id}&date={$today}")
        ->assertOk();

    $arena1Data = collect($grid->json('courts'))->firstWhere('id', $arena1->id);
    $slot19 = collect($arena1Data['slots'])->firstWhere('starts_time', '19:00');
    expect($slot19['status'])->toBe('booked');

    // Attempting to book Cancha Arena 1 for Beach Tennis at 19:00-20:00 must fail with 422
    $this->withHeaders(['X-Tenant-Host' => 'arenaspalas.localhost:4004'])
        ->postJson('/api/public/bookings', [
            'court_id' => $arena1->id,
            'sport_id' => $beachTennis->id,
            'date' => $today,
            'starts_time' => '19:00',
            'ends_time' => '20:00',
            'player_name' => 'Jugador Conflicto',
        ])->assertUnprocessable()
        ->assertJsonValidationErrors(['starts_time']);
});

it('creates pre-booking with extras and whatsapp payload and ignores expired holds', function () {
    $this->seed(DatabaseSeeder::class);

    Tenant::where('slug', 'arenaspalas')->update([
        'booking_mode' => Tenant::BOOKING_MODE_PRE_BOOKING,
    ]);

    $tomorrow = now()->addDay()->format('Y-m-d');
    $pickleball = Sport::where('slug', 'pickleball')->firstOrFail();
    $pickleCourt = Court::where('slug', 'cancha-pickleball-1')->firstOrFail();

    // Book 17:00-19:00 (17-18 day $10 + 18-19 night $12 = $22) + 2x palas ($2 each = $4) => $26
    $res = $this->withHeaders(['X-Tenant-Host' => 'arenaspalas.localhost:4004'])
        ->postJson('/api/public/bookings', [
            'court_id' => $pickleCourt->id,
            'sport_id' => $pickleball->id,
            'date' => $tomorrow,
            'starts_time' => '17:00',
            'ends_time' => '19:00',
            'player_name' => 'Pedro Silva',
            'player_phone' => '584241112233',
            'players_count' => 4,
            'extras' => [
                ['name' => 'Alquiler de pala', 'quantity' => 2, 'unit_price_usd' => 2.00],
            ],
        ])->assertCreated()
        ->assertJsonPath('booking.status', Booking::STATUS_PENDING_PAYMENT)
        ->assertJsonPath('pricing.extras_usd', '4.00');

    expect($res->json('whatsapp_url'))->toContain('https://wa.me/584245001234');
    expect($res->json('booking.hold_expires_at'))->not->toBeNull();

    // Expire the hold and verify another player can now book the exact same slot
    Booking::whereKey($res->json('booking.id'))->update([
        'hold_expires_at' => now()->subMinute(),
    ]);

    $this->withHeaders(['X-Tenant-Host' => 'arenaspalas.localhost:4004'])
        ->postJson('/api/public/bookings', [
            'court_id' => $pickleCourt->id,
            'sport_id' => $pickleball->id,
            'date' => $tomorrow,
            'starts_time' => '17:00',
            'ends_time' => '18:00',
            'player_name' => 'Nuevo Jugador',
        ])->assertCreated();
});

it('supports whatsapp_only booking mode without creating a database row', function () {
    $this->seed(DatabaseSeeder::class);

    $club = Tenant::where('slug', 'arenaspalas')->firstOrFail();
    $club->update(['booking_mode' => Tenant::BOOKING_MODE_WHATSAPP_ONLY]);

    $tomorrow = now()->addDay()->format('Y-m-d');
    $padel = Sport::where('slug', 'padel')->firstOrFail();
    $padelCourt = Court::where('slug', 'pista-padel-1-techada')->firstOrFail();
    $beforeCount = Booking::count();

    $res = $this->withHeaders(['X-Tenant-Host' => 'arenaspalas.localhost:4004'])
        ->postJson('/api/public/bookings', [
            'court_id' => $padelCourt->id,
            'sport_id' => $padel->id,
            'date' => $tomorrow,
            'starts_time' => '09:00',
            'ends_time' => '10:00',
            'player_name' => 'Ana Morales',
        ])->assertOk()
        ->assertJsonPath('mode', Tenant::BOOKING_MODE_WHATSAPP_ONLY)
        ->assertJsonPath('booking', null);

    expect($res->json('whatsapp_url'))->toContain('https://wa.me/584245001234');
    expect(Booking::count())->toBe($beforeCount);
});

it('rejects bookings overlapping a recurring court block', function () {
    $this->seed(DatabaseSeeder::class);

    $today = now()->format('Y-m-d');
    $beachTennis = Sport::where('slug', 'beach-tennis')->firstOrFail();
    $arena2 = Court::where('slug', 'cancha-arena-2')->firstOrFail();

    // Seeder created an academy block on Cancha Arena 2 today from 16:00 to 18:00
    $this->withHeaders(['X-Tenant-Host' => 'arenaspalas.localhost:4004'])
        ->postJson('/api/public/bookings', [
            'court_id' => $arena2->id,
            'sport_id' => $beachTennis->id,
            'date' => $today,
            'starts_time' => '16:00',
            'ends_time' => '17:00',
            'player_name' => 'Bloqueado',
        ])->assertUnprocessable()
        ->assertJsonValidationErrors(['starts_time']);
});

it('enforces max_courts limit and serves panel agenda with share_text', function () {
    $this->seed(DatabaseSeeder::class);

    $club = Tenant::where('slug', 'arenaspalas')->firstOrFail();
    $club->update(['max_courts' => 4]); // Seeder already has 4 courts

    $owner = User::where('email', 'dueno@arenaspalas.com')->firstOrFail();
    Sanctum::actingAs($owner);

    $this->postJson('/api/panel/courts', [
        'name' => 'Cancha Extra',
        'surface_type' => 'arena',
        'open_time' => '07:00',
        'close_time' => '23:00',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);

    $today = now()->format('Y-m-d');
    $agenda = $this->getJson("/api/panel/agenda?date={$today}")
        ->assertOk();

    expect($agenda->json('courts'))->toHaveCount(4);
    expect($agenda->json('share_text'))->toContain('HORARIOS LIBRES');
    expect($agenda->json('share_text'))->toContain('Arenas Palas Club');
});
