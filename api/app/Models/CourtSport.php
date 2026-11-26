<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourtSport extends Model
{
    use BelongsToTenant;

    protected $table = 'court_sport';

    protected $fillable = [
        'tenant_id',
        'court_id',
        'sport_id',
        'price_usd',
        'night_start_time',
        'night_price_usd',
        'weekend_price_usd',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price_usd' => 'decimal:2',
            'night_price_usd' => 'decimal:2',
            'weekend_price_usd' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public function sport(): BelongsTo
    {
        return $this->belongsTo(Sport::class);
    }
}
