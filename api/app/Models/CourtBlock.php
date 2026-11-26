<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourtBlock extends Model
{
    use BelongsToTenant;

    public const BLOCK_TYPES = [
        'maintenance',
        'academy',
        'tournament',
        'fixed_booking',
        'other',
    ];

    protected $fillable = [
        'tenant_id',
        'court_id',
        'user_id',
        'title',
        'block_type',
        'day_of_week',
        'specific_date',
        'starts_time',
        'ends_time',
        'starts_on',
        'ends_on',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'specific_date' => 'date:Y-m-d',
            'starts_on' => 'date:Y-m-d',
            'ends_on' => 'date:Y-m-d',
            'is_active' => 'boolean',
        ];
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function appliesToDate(CarbonImmutable $date): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->specific_date !== null) {
            return $this->specific_date->format('Y-m-d') === $date->format('Y-m-d');
        }

        if ($this->day_of_week === null || $this->day_of_week !== $date->dayOfWeek) {
            return false;
        }

        if ($this->starts_on !== null && $date->lt(CarbonImmutable::parse($this->starts_on->format('Y-m-d')))) {
            return false;
        }

        if ($this->ends_on !== null && $date->gt(CarbonImmutable::parse($this->ends_on->format('Y-m-d')))) {
            return false;
        }

        return true;
    }
}
