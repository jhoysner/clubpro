<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('slug', 80);
            $table->string('icon', 60)->nullable();
            $table->string('color', 20)->nullable();
            $table->smallInteger('default_slot_minutes')->default(60);
            $table->boolean('is_active')->default(true);
            $table->integer('sort')->default(0);
            $table->timestamps();

            $table->unique(['tenant_id', 'slug']);
            $table->index(['tenant_id', 'is_active', 'sort']);
        });

        Schema::create('courts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('slug', 100);
            $table->string('surface_type', 30)->default('arena');
            $table->text('description')->nullable();
            $table->boolean('is_indoor')->default(false);
            $table->boolean('has_lighting')->default(true);
            $table->time('open_time')->default('07:00:00');
            $table->time('close_time')->default('23:00:00');
            $table->smallInteger('slot_minutes')->default(60);
            $table->boolean('is_active')->default(true);
            $table->integer('sort')->default(0);
            $table->timestamps();

            $table->unique(['tenant_id', 'slug']);
            $table->index(['tenant_id', 'is_active', 'sort']);
        });

        Schema::create('court_sport', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('court_id')->constrained('courts')->cascadeOnDelete();
            $table->foreignId('sport_id')->constrained('sports')->cascadeOnDelete();
            $table->decimal('price_usd', 12, 2);
            $table->time('night_start_time')->nullable();
            $table->decimal('night_price_usd', 12, 2)->nullable();
            $table->decimal('weekend_price_usd', 12, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['court_id', 'sport_id']);
            $table->index(['tenant_id', 'sport_id', 'is_active']);
        });

        Schema::create('court_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('court_id')->constrained('courts')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 140);
            $table->string('block_type', 30)->default('other');
            $table->smallInteger('day_of_week')->nullable(); // 0=Dom .. 6=Sab
            $table->date('specific_date')->nullable();
            $table->time('starts_time');
            $table->time('ends_time');
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'court_id', 'is_active']);
            $table->index(['tenant_id', 'specific_date']);
            $table->index(['tenant_id', 'day_of_week']);
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('phone', 30)->nullable();
            $table->string('document', 40)->nullable();
            $table->string('email', 150)->nullable();
            $table->foreignId('favorite_sport_id')->nullable()->constrained('sports')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'phone']);
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('court_id')->constrained('courts')->cascadeOnDelete();
            $table->foreignId('sport_id')->constrained('sports')->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('code', 20);
            $table->date('date')->index();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->smallInteger('duration_minutes');
            $table->string('player_name', 120);
            $table->string('player_phone', 30)->nullable();
            $table->smallInteger('players_count')->default(4);
            $table->string('status', 30)->default('confirmed');
            $table->string('source', 20)->default('web');
            $table->decimal('court_price_usd', 12, 2);
            $table->decimal('extras_usd', 12, 2)->default(0);
            $table->decimal('total_usd', 12, 2);
            $table->decimal('paid_usd', 12, 2)->default(0);
            $table->string('payment_status', 20)->default('unpaid');
            $table->decimal('exchange_rate', 12, 4)->default(0);
            $table->timestamp('hold_expires_at')->nullable();
            $table->string('cancelled_reason', 255)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'code']);
            $table->index(['tenant_id', 'court_id', 'date', 'status']);
        });

        Schema::create('booking_extras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->unsignedBigInteger('menu_item_id')->nullable();
            $table->string('name', 120);
            $table->integer('quantity')->default(1);
            $table->decimal('unit_price_usd', 12, 2);
            $table->decimal('subtotal_usd', 12, 2);
            $table->timestamps();

            $table->index(['tenant_id', 'booking_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_extras');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('court_blocks');
        Schema::dropIfExists('court_sport');
        Schema::dropIfExists('courts');
        Schema::dropIfExists('sports');
    }
};
