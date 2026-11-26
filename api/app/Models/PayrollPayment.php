<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollPayment extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'employee_id',
        'user_id',
        'receipt_number',
        'paid_date',
        'period_start',
        'period_end',
        'base_usd',
        'bonuses_usd',
        'deductions_usd',
        'total_usd',
        'payment_method',
        'currency',
        'amount_paid',
        'exchange_rate',
        'reference',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'paid_date' => 'date:Y-m-d',
            'period_start' => 'date:Y-m-d',
            'period_end' => 'date:Y-m-d',
            'base_usd' => 'decimal:2',
            'bonuses_usd' => 'decimal:2',
            'deductions_usd' => 'decimal:2',
            'total_usd' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'exchange_rate' => 'decimal:4',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class)->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
