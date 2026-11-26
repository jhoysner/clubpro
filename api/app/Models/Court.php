<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Court extends Model
{
    use BelongsToTenant, HasFactory;

    public const SURFACE_TYPES = [
        'cristal_cesped',
        'arena',
        'piso_tablon',
        'cemento',
        'grama_sintetica',
        'otro',
    ];

    protected $fillable = [
        'tenant_id',
        'name',
        'slug',
        'surface_type',
        'description',
        'is_indoor',
        'has_lighting',
        'open_time',
        'close_time',
        'slot_minutes',
        'is_active',
        'sort',
    ];

    protected function casts(): array
    {
        return [
            'is_indoor' => 'boolean',
            'has_lighting' => 'boolean',
            'slot_minutes' => 'integer',
            'is_active' => 'boolean',
            'sort' => 'integer',
        ];
    }

    public function sports(): BelongsToMany
    {
        return $this->belongsToMany(Sport::class, 'court_sport')
            ->withPivot(['id', 'tenant_id', 'price_usd', 'night_start_time', 'night_price_usd', 'weekend_price_usd', 'is_active'])
            ->withTimestamps();
    }

    public function courtSports(): HasMany
    {
        return $this->hasMany(CourtSport::class);
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(CourtBlock::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
