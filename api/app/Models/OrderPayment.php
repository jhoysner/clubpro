<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderPayment extends Model
{
    use BelongsToTenant;

    public $timestamps = false;

    public const METHODS = [
        'cash_usd',
        'cash_bs',
        'pago_movil',
        'transfer',
        'pos',
        'zelle',
        'other',
    ];

    public const CURRENCIES = ['USD', 'VES'];

    protected $fillable = [
        'tenant_id',
        'order_id',
        'method',
        'amount',
        'currency',
        'amount_usd',
        'reference',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'amount_usd' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
