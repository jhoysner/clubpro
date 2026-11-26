<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('subdomain')->unique();
            $table->string('custom_domain')->nullable()->unique();
            $table->string('theme')->default('club_base');
            $table->string('logo_path')->nullable();
            $table->string('cover_path')->nullable();
            $table->string('primary_color', 20)->default('#0d9488');
            $table->string('secondary_color', 20)->default('#f59e0b');
            $table->string('whatsapp', 30)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('city')->nullable();
            $table->string('address')->nullable();
            $table->string('maps_url', 500)->nullable();
            $table->string('schedule_text')->nullable();
            $table->jsonb('social_links')->nullable();
            $table->decimal('exchange_rate', 12, 4)->default(0);
            $table->timestamp('exchange_rate_updated_at')->nullable();
            $table->string('booking_mode', 30)->default('pre_booking_whatsapp');
            $table->smallInteger('hold_minutes')->default(20);
            $table->integer('max_courts')->default(6);
            $table->jsonb('features')->default(json_encode([
                'bookings' => true,
                'services' => true,
                'menu_bar' => true,
                'pro_shop' => true,
                'pos' => true,
                'finance' => true,
            ]));
            $table->jsonb('landing_config')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->text('billing_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
