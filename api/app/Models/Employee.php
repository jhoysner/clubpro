<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use BelongsToTenant, HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'name',
        'document',
        'phone',
        'role_title',
        'pay_frequency',
        'base_salary_usd',
        'is_active',
        'hired_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'base_salary_usd' => 'decimal:2',
            'is_active' => 'boolean',
            'hired_at' => 'date:Y-m-d',
        ];
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PayrollPayment::class);
    }
}
