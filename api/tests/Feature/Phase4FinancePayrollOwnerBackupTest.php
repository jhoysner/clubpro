<?php

use App\Models\Employee;
use App\Models\ExpenseCategory;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\Sanctum;

it('manages expense categories and expenses with VES-to-USD conversion', function () {
    $this->seed(DatabaseSeeder::class);

    $owner = User::where('email', 'dueno@arenaspalas.com')->firstOrFail();
    Sanctum::actingAs($owner);

    $cat = $this->postJson('/api/panel/expense-categories', [
        'name' => 'Soporte Técnico',
        'color' => '#0ea5e9',
    ])->assertCreated()
        ->assertJsonPath('category.slug', 'soporte-tecnico');

    $catId = $cat->json('category.id');
    $today = now()->format('Y-m-d');
    $month = now()->format('Y-m');

    // Register VES expense: Bs. 1570 / 78.50 = $20.00 USD
    $created = $this->postJson('/api/panel/expenses', [
        'expense_category_id' => $catId,
        'date' => $today,
        'description' => 'Reparación de router WiFi',
        'supplier' => 'TecnoBarinas',
        'payment_method' => 'pago_movil',
        'currency' => 'VES',
        'amount' => 1570.00,
        'reference' => 'PM-7711',
    ])->assertCreated()
        ->assertJsonPath('expense.amount_usd', '20.00');

    $expenseId = $created->json('expense.id');

    $this->getJson("/api/panel/expenses?month={$month}&category_id={$catId}")
        ->assertOk()
        ->assertJsonPath('summary.count', 1)
        ->assertJsonPath('summary.total_usd', '20.00');

    $this->putJson("/api/panel/expenses/{$expenseId}", [
        'currency' => 'USD',
        'amount' => 25.50,
    ])->assertOk()
        ->assertJsonPath('expense.amount_usd', '25.50');

    $this->deleteJson("/api/panel/expenses/{$expenseId}")
        ->assertOk()
        ->assertJsonPath('deleted', true);
});

it('manages employees and payroll payments with receipt generation', function () {
    $this->seed(DatabaseSeeder::class);

    $owner = User::where('email', 'dueno@arenaspalas.com')->firstOrFail();
    Sanctum::actingAs($owner);

    $emp = $this->postJson('/api/panel/employees', [
        'name' => 'Pedro Castillo',
        'document' => 'V-25.444.333',
        'phone' => '584145559900',
        'role_title' => 'Mesonero Resto Bar',
        'pay_frequency' => 'biweekly',
        'base_salary_usd' => 90.00,
    ])->assertCreated();

    $empId = $emp->json('employee.id');
    $today = now()->format('Y-m-d');

    $pay = $this->postJson('/api/panel/payroll', [
        'employee_id' => $empId,
        'paid_date' => $today,
        'base_usd' => 90.00,
        'bonuses_usd' => 15.00,
        'deductions_usd' => 5.00,
        'payment_method' => 'pago_movil',
        'currency' => 'VES',
        'reference' => 'PM-5544',
    ])->assertCreated()
        ->assertJsonPath('payment.total_usd', '100.00')
        ->assertJsonPath('payment.amount_paid', '7850.00');

    expect($pay->json('receipt_text'))
        ->toContain('Pedro Castillo')
        ->toContain('*TOTAL NETO: $100.00 USD*')
        ->toContain('Bs. 7850.00');
});

it('computes monthly owner balance, exports valid xlsx, and enforces owner-only access', function () {
    $this->seed(DatabaseSeeder::class);

    // Receptionist must be rejected with 403
    $receptionist = User::where('email', 'recepcion@arenaspalas.com')->firstOrFail();
    Sanctum::actingAs($receptionist);
    $this->getJson('/api/panel/owner/balance')->assertForbidden();
    $this->get('/api/panel/owner/balance/export')->assertForbidden();

    // Owner creates a $350 POS sale so monthly balance becomes positive (seed has $85 expenses + $160 payroll = $245)
    $owner = User::where('email', 'dueno@arenaspalas.com')->firstOrFail();
    Sanctum::actingAs($owner);

    $this->postJson('/api/panel/orders', [
        'table_or_court_label' => 'Torneo Relámpago',
        'items' => [
            ['item_name' => 'Inscripción y Canchas', 'item_type' => 'court', 'quantity' => 1, 'unit_price_usd' => 350.00],
        ],
        'payments' => [
            ['method' => 'cash_usd', 'currency' => 'USD', 'amount' => 350.00],
        ],
    ])->assertCreated();

    $month = now()->format('Y-m');

    // Net cash flow = 350 - 85 - 160 = 105.00 (positive)
    $this->getJson("/api/panel/owner/balance?month={$month}")
        ->assertOk()
        ->assertJsonPath('summary.total_income_usd', '350.00')
        ->assertJsonPath('summary.total_expenses_usd', '85.00')
        ->assertJsonPath('summary.total_payroll_usd', '160.00')
        ->assertJsonPath('summary.net_cash_flow_usd', '105.00')
        ->assertJsonPath('summary.status', 'positive');

    // Export .xlsx returns a valid ZIP/OOXML binary
    $export = $this->get("/api/panel/owner/balance/export?month={$month}")
        ->assertOk();

    expect($export->headers->get('Content-Type'))
        ->toContain('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    expect(substr((string) $export->getContent(), 0, 2))->toBe('PK');
});

it('registers the clubpro:backup artisan command', function () {
    $commands = Artisan::all();
    expect($commands)->toHaveKey('clubpro:backup');
});
