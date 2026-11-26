<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use BelongsToTenant;

    public const TYPES = ['court', 'rental', 'bar', 'pro_shop', 'other'];

    protected $fillable = [
        'tenant_id',
        'order_id',
        'menu_item_id',
        'item_name',
        'item_type',
        'quantity',
        'unit_price_usd',
        'unit_cost_usd',
        'subtotal_usd',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price_usd' => 'decimal:2',
            'unit_cost_usd' => 'decimal:2',
            'subtotal_usd' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class);
    }
}
