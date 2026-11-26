<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    use BelongsToTenant, HasFactory;

    public const STATUS_PENDING_PAYMENT = 'pending_payment';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_CHECKED_IN = 'checked_in';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_NO_SHOW = 'no_show';

    public const STATUSES = [
        self::STATUS_PENDING_PAYMENT,
        self::STATUS_CONFIRMED,
        self::STATUS_CHECKED_IN,
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
        self::STATUS_NO_SHOW,
    ];

    public const BLOCKING_STATUSES = [
        self::STATUS_CONFIRMED,
        self::STATUS_CHECKED_IN,
        self::STATUS_COMPLETED,
    ];

    protected $fillable = [
        'tenant_id',
        'court_id',
        'sport_id',
        'customer_id',
        'user_id',
        'code',
        'date',
        'starts_at',
        'ends_at',
        'duration_minutes',
        'player_name',
        'player_phone',
        'players_count',
        'status',
        'source',
        'court_price_usd',
        'extras_usd',
        'total_usd',
        'paid_usd',
        'payment_status',
        'exchange_rate',
        'hold_expires_at',
        'cancelled_reason',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'duration_minutes' => 'integer',
            'players_count' => 'integer',
            'court_price_usd' => 'decimal:2',
            'extras_usd' => 'decimal:2',
            'total_usd' => 'decimal:2',
            'paid_usd' => 'decimal:2',
            'exchange_rate' => 'decimal:4',
            'hold_expires_at' => 'datetime',
        ];
    }

    public function scopeOccupying(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereIn('status', self::BLOCKING_STATUSES)
                ->orWhere(function (Builder $pending) {
                    $pending->where('status', self::STATUS_PENDING_PAYMENT)
                        ->where(function (Builder $exp) {
                            $exp->whereNull('hold_expires_at')
                                ->orWhere('hold_expires_at', '>', now());
                        });
                });
        });
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public function sport(): BelongsTo
    {
        return $this->belongsTo(Sport::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function extras(): HasMany
    {
        return $this->hasMany(BookingExtra::class);
    }
}
