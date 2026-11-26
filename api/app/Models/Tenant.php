<?php

namespace App\Models;

use App\Services\ImageUploader;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_SUSPENDED = 'suspended';

    public const BOOKING_MODE_WHATSAPP_ONLY = 'whatsapp_only';
    public const BOOKING_MODE_PRE_BOOKING = 'pre_booking_whatsapp';
    public const BOOKING_MODE_INSTANT = 'instant';

    public const BOOKING_MODES = [
        self::BOOKING_MODE_WHATSAPP_ONLY,
        self::BOOKING_MODE_PRE_BOOKING,
        self::BOOKING_MODE_INSTANT,
    ];

    protected $appends = ['logo_url', 'cover_url'];

    protected $fillable = [
        'name',
        'slug',
        'subdomain',
        'custom_domain',
        'theme',
        'logo_path',
        'cover_path',
        'primary_color',
        'secondary_color',
        'whatsapp',
        'phone',
        'email',
        'city',
        'address',
        'maps_url',
        'schedule_text',
        'social_links',
        'exchange_rate',
        'exchange_rate_updated_at',
        'booking_mode',
        'hold_minutes',
        'max_courts',
        'features',
        'landing_config',
        'status',
        'billing_notes',
    ];

    protected function casts(): array
    {
        return [
            'social_links' => 'array',
            'features' => 'array',
            'landing_config' => 'array',
            'exchange_rate' => 'decimal:4',
            'exchange_rate_updated_at' => 'datetime',
            'hold_minutes' => 'integer',
            'max_courts' => 'integer',
        ];
    }

    public function getLogoUrlAttribute(): ?string
    {
        return ImageUploader::url($this->logo_path);
    }

    public function getCoverUrlAttribute(): ?string
    {
        return ImageUploader::url($this->cover_path);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function sports(): HasMany
    {
        return $this->hasMany(Sport::class);
    }

    public function courts(): HasMany
    {
        return $this->hasMany(Court::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isSuspended(): bool
    {
        return $this->status === self::STATUS_SUSPENDED;
    }

    public function hasFeature(string $feature): bool
    {
        return (bool) ($this->features[$feature] ?? false);
    }

    public static function forHost(?string $rawHost): ?self
    {
        if (! $rawHost) {
            return null;
        }

        $host = strtolower(trim(explode(':', $rawHost)[0]));
        if ($host === '') {
            return null;
        }

        // 1. Custom domain exact match
        $byCustom = self::query()->where('custom_domain', $host)->first();
        if ($byCustom) {
            return $byCustom;
        }

        // 2. Subdomain match against configured base domain (e.g. arenaspalas.localhost)
        $baseDomain = strtolower((string) config('clubpro.base_domain', 'localhost'));
        $suffix = '.'.$baseDomain;

        if (str_ends_with($host, $suffix)) {
            $subdomain = substr($host, 0, -strlen($suffix));
            if ($subdomain !== '' && ! str_contains($subdomain, '.')) {
                return self::query()->where('subdomain', $subdomain)->first();
            }
        }

        return null;
    }
}
