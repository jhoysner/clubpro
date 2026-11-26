<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashShift extends Model
{
    use BelongsToTenant;

    public const STATUS_OPEN = 'open';
    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'tenant_id',
        'opened_by',
        'closed_by',
        'status',
        'opened_at',
        'closed_at',
        'opening_usd',
        'opening_bs',
        'expected_cash_usd',
        'expected_cash_bs',
        'counted_cash_usd',
        'counted_cash_bs',
        'difference_usd',
        'difference_bs',
        'expected_summary',
        'opening_notes',
        'closing_notes',
    ];

    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'opening_usd' => 'decimal:2',
            'opening_bs' => 'decimal:2',
            'expected_cash_usd' => 'decimal:2',
            'expected_cash_bs' => 'decimal:2',
            'counted_cash_usd' => 'decimal:2',
            'counted_cash_bs' => 'decimal:2',
            'difference_usd' => 'decimal:2',
            'difference_bs' => 'decimal:2',
            'expected_summary' => 'array',
        ];
    }

    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }
}
