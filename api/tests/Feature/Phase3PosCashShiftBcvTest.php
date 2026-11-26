<?php

use App\Models\Booking;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

it('creates an integrated POS order from booking + bar items, settles mixed USD/Bs payments, deducts stock, and marks booking paid', function () {
    $this->seed(DatabaseSeeder::class);

    $owner = User::where('email', 'dueno@arenaspalas.com')->firstOrFail();
    Sanctum::actingAs($owner);

    // RES-000002 is unpaid ($24.00) and pending_payment in seeder
    $booking = Booking::where('code', 'RES-000002')->firstOrFail();
    $gatorade = MenuItem::where('slug', 'gatorade-500')->firstOrFail(); // $3.00, stock 40
    $initialStock = $gatorade->stock;

    // 1. Open order with booking ($24) + 2x Gatorade ($6) = $30.00, split between 4 players
    $created = $this->postJson('/api/panel/orders', [
        'booking_id' => $booking->id,
        'split_players' => 4,
        'items' => [
            ['menu_item_id' => $gatorade->id, 'quantity' => 2],
        ],
    ])->assertCreated()
        ->assertJsonPath('order.status', Order::STATUS_OPEN)
        ->assertJsonPath('order.total_usd', '30.00');

    $orderId = $created->json('order.id');

    // 2. Pay mixed: $20 Cash USD + Bs. 785.00 Pago Móvil ($10 at 78.50 BCV rate) = $30.00
    $paid = $this->postJson("/api/panel/orders/{$orderId}/pay", [
        'payments' => [
            ['method' => 'cash_usd', 'currency' => 'USD', 'amount' => 20.00],
            ['method' => 'pago_movil', 'currency' => 'VES', 'amount' => 785.00, 'reference' => 'PM-9988'],
        ],
    ])->assertOk()
        ->assertJsonPath('order.status', Order::STATUS_COMPLETED);

    expect($paid->json('ticket_text'))->toContain('Dividido entre 4: *$7.50 USD*');
    expect($gatorade->fresh()->stock)->toBe($initialStock - 2);
    expect($booking->fresh()->payment_status)->toBe('paid');
    expect($booking->fresh()->status)->toBe(Booking::STATUS_CONFIRMED);

    // 3. Cancelling completed order restores stock
    $this->postJson("/api/panel/orders/{$orderId}/cancel", [
        'cancelled_reason' => 'Error de prueba',
    ])->assertOk()
        ->assertJsonPath('order.status', Order::STATUS_CANCELLED);

    expect($gatorade->fresh()->stock)->toBe($initialStock);
});

it('manages cash shift opening, live payment summary, and formal closing with differences', function () {
    $this->seed(DatabaseSeeder::class);

    $owner = User::where('email', 'dueno@arenaspalas.com')->firstOrFail();
    Sanctum::actingAs($owner);

    // Open shift with $50 USD and Bs. 500
    $opened = $this->postJson('/api/panel/cash-shifts/open', [
        'opening_usd' => 50.00,
        'opening_bs' => 500.00,
        'opening_notes' => 'Turno tarde',
    ])->assertCreated();

    $shiftId = $opened->json('shift.id');

    // Cannot open a second shift while one is open
    $this->postJson('/api/panel/cash-shifts/open', [
        'opening_usd' => 10,
    ])->assertUnprocessable();

    // Make a POS sale paid with $15 Cash USD + Bs. 392.50 Cash Bs ($5)
    $this->postJson('/api/panel/orders', [
        'table_or_court_label' => 'Mesa Barra 1',
        'items' => [
            ['item_name' => 'Consumo Barra', 'item_type' => 'bar', 'quantity' => 1, 'unit_price_usd' => 20.00],
        ],
        'payments' => [
            ['method' => 'cash_usd', 'currency' => 'USD', 'amount' => 15.00],
            ['method' => 'cash_bs', 'currency' => 'VES', 'amount' => 392.50],
        ],
    ])->assertCreated();

    // Live summary should show expected_cash_usd = 50 + 15 = 65.00 and expected_cash_bs = 500 + 392.50 = 892.50
    $this->getJson('/api/panel/cash-shifts')
        ->assertOk()
        ->assertJsonPath('live_summary.expected_cash_usd', '65.00')
        ->assertJsonPath('live_summary.expected_cash_bs', '892.50');

    // Close shift with counted $64.00 (-1.00 diff) and Bs. 900.00 (+7.50 diff)
    $this->postJson("/api/panel/cash-shifts/{$shiftId}/close", [
        'counted_cash_usd' => 64.00,
        'counted_cash_bs' => 900.00,
        'closing_notes' => 'Cierre nocturno',
    ])->assertOk()
        ->assertJsonPath('shift.status', 'closed')
        ->assertJsonPath('shift.difference_usd', '-1.00')
        ->assertJsonPath('shift.difference_bs', '7.50');
});

it('syncs official BCV exchange rate for the club', function () {
    $this->seed(DatabaseSeeder::class);

    Http::fake([
        'https://ve.dolarapi.com/v1/dolares/oficial' => Http::response([
            'promedio' => 84.1255,
        ], 200),
    ]);

    $owner = User::where('email', 'dueno@arenaspalas.com')->firstOrFail();
    Sanctum::actingAs($owner);

    $this->postJson('/api/panel/bcv/sync')
        ->assertOk()
        ->assertJsonPath('exchange_rate', '84.1255')
        ->assertJsonPath('source', 'dolarapi');

    expect(Tenant::where('slug', 'arenaspalas')->value('exchange_rate'))->toBe('84.1255');
});
