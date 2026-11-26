<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuCategory extends Model
{
    use BelongsToTenant, HasFactory;

    public const SECTIONS = [
        'bar',
        'kitchen',
        'pro_shop',
        'rental',
    ];

    protected $fillable = [
        'tenant_id',
        'name',
        'slug',
        'icon',
        'section',
        'show_on_public',
        'sort',
    ];

    protected function casts(): array
    {
        return [
            'show_on_public' => 'boolean',
            'sort' => 'integer',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(MenuItem::class);
    }
}
