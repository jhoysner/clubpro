<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->string('color', 20)->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort')->default(0);
            $table->timestamps();

            $table->unique(['tenant_id', 'slug']);
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('expense_category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date');
            $table->string('description');
            $table->string('supplier')->nullable();
            $table->string('payment_method', 30)->default('cash_usd');
            $table->string('currency', 3)->default('USD');
            $table->decimal('amount', 14, 2);
            $table->decimal('exchange_rate', 12, 4);
            $table->decimal('amount_usd', 12, 2);
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'date']);
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('document', 40)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('role_title', 80);
            $table->string('pay_frequency', 20)->default('biweekly');
            $table->decimal('base_salary_usd', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->date('hired_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'is_active']);
        });

        Schema::create('payroll_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('receipt_number', 24);
            $table->date('paid_date');
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->decimal('base_usd', 12, 2)->default(0);
            $table->decimal('bonuses_usd', 12, 2)->default(0);
            $table->decimal('deductions_usd', 12, 2)->default(0);
            $table->decimal('total_usd', 12, 2);
            $table->string('payment_method', 30)->default('cash_usd');
            $table->string('currency', 3)->default('USD');
            $table->decimal('amount_paid', 14, 2);
            $table->decimal('exchange_rate', 12, 4);
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'receipt_number']);
            $table->index(['tenant_id', 'paid_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_payments');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('expense_categories');
    }
};
