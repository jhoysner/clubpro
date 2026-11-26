<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Services\ImageUploader;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sport extends Model
{
    use BelongsToTenant, HasFactory;

    protected $appends = ['image_url'];

    protected $fillable = [
        'tenant_id',
        'name',
        'slug',
        'icon',
        'color',
        'image_path',
        'default_slot_minutes',
        'is_active',
        'sort',
    ];

    protected function casts(): array
    {
        return [
            'default_slot_minutes' => 'integer',
            'is_active' => 'boolean',
            'sort' => 'integer',
        ];
    }

    public function getImageUrlAttribute(): ?string
    {
        return ImageUploader::url($this->image_path);
    }

    public function courts(): BelongsToMany
    {
        return $this->belongsToMany(Court::class, 'court_sport')
            ->withPivot(['id', 'tenant_id', 'price_usd', 'night_start_time', 'night_price_usd', 'weekend_price_usd', 'is_active'])
            ->withTimestamps();
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
