<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->integer('number');
            $table->string('table_or_court_label', 100)->nullable();
            $table->timestamp('date');
            $table->string('status', 20)->default('open'); // open|completed|cancelled
            $table->decimal('subtotal_usd', 12, 2)->default(0);
            $table->decimal('discount_usd', 12, 2)->default(0);
            $table->decimal('total_usd', 12, 2)->default(0);
            $table->decimal('exchange_rate', 12, 4)->default(0);
            $table->decimal('total_bs', 14, 2)->default(0);
            $table->smallInteger('split_players')->default(1);
            $table->text('notes')->nullable();
            $table->string('cancelled_reason', 255)->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'number']);
            $table->index(['tenant_id', 'status', 'date']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('menu_item_id')->nullable()->constrained('menu_items')->nullOnDelete();
            $table->string('item_name', 140);
            $table->string('item_type', 20)->default('bar'); // court|rental|bar|pro_shop|other
            $table->integer('quantity')->default(1);
            $table->decimal('unit_price_usd', 12, 2);
            $table->decimal('unit_cost_usd', 12, 2)->nullable();
            $table->decimal('subtotal_usd', 12, 2);
            $table->timestamps();

            $table->index(['tenant_id', 'order_id']);
        });

        Schema::create('order_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('method', 25); // cash_usd|cash_bs|pago_movil|transfer|pos|zelle|other
            $table->decimal('amount', 14, 2);
            $table->string('currency', 5)->default('USD'); // USD|VES
            $table->decimal('amount_usd', 12, 2);
            $table->string('reference', 120)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['tenant_id', 'order_id']);
            $table->index(['tenant_id', 'method', 'created_at']);
        });

        Schema::create('cash_shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('opened_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('open'); // open|closed
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();
            $table->decimal('opening_usd', 12, 2)->default(0);
            $table->decimal('opening_bs', 14, 2)->default(0);
            $table->decimal('expected_cash_usd', 12, 2)->default(0);
            $table->decimal('expected_cash_bs', 14, 2)->default(0);
            $table->decimal('counted_cash_usd', 12, 2)->nullable();
            $table->decimal('counted_cash_bs', 14, 2)->nullable();
            $table->decimal('difference_usd', 12, 2)->nullable();
            $table->decimal('difference_bs', 14, 2)->nullable();
            $table->jsonb('expected_summary')->nullable();
            $table->text('opening_notes')->nullable();
            $table->text('closing_notes')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status', 'opened_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_shifts');
        Schema::dropIfExists('order_payments');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
