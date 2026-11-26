<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('club_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('category', 30)->default('other');
            $table->string('title', 140);
            $table->string('subtitle', 180)->nullable();
            $table->text('description')->nullable();
            $table->string('schedule_text', 180)->nullable();
            $table->string('price_label', 80)->nullable();
            $table->string('image_path', 255)->nullable();
            $table->string('whatsapp_message', 300)->nullable();
            $table->boolean('is_published')->default(true);
            $table->integer('sort')->default(0);
            $table->timestamps();

            $table->index(['tenant_id', 'is_published', 'sort']);
        });

        Schema::create('menu_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('slug', 100);
            $table->string('icon', 60)->nullable();
            $table->string('section', 30)->default('bar'); // bar|kitchen|pro_shop|rental
            $table->boolean('show_on_public')->default(true);
            $table->integer('sort')->default(0);
            $table->timestamps();

            $table->unique(['tenant_id', 'slug']);
            $table->index(['tenant_id', 'section', 'sort']);
        });

        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('menu_category_id')->constrained('menu_categories')->cascadeOnDelete();
            $table->string('sku', 60)->nullable();
            $table->string('name', 140);
            $table->string('slug', 140);
            $table->text('description')->nullable();
            $table->decimal('price_usd', 12, 2);
            $table->decimal('cost_usd', 12, 2)->nullable();
            $table->boolean('is_rental')->default(false);
            $table->boolean('track_stock')->default(false);
            $table->integer('stock')->default(0);
            $table->integer('min_stock')->default(0);
            $table->string('image_path', 255)->nullable();
            $table->boolean('show_on_public_menu')->default(true);
            $table->boolean('is_available')->default(true);
            $table->integer('sort')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'slug']);
            $table->index(['tenant_id', 'menu_category_id', 'is_available']);
            $table->index(['tenant_id', 'is_rental', 'is_available']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_items');
        Schema::dropIfExists('menu_categories');
        Schema::dropIfExists('club_services');
    }
};
