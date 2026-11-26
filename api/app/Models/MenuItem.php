<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Services\ImageUploader;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MenuItem extends Model
{
    use BelongsToTenant, HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'menu_category_id',
        'sku',
        'name',
        'slug',
        'description',
        'price_usd',
        'cost_usd',
        'is_rental',
        'track_stock',
        'stock',
        'min_stock',
        'image_path',
        'show_on_public_menu',
        'is_available',
        'sort',
    ];

    protected $appends = ['image_url'];

    protected function casts(): array
    {
        return [
            'price_usd' => 'decimal:2',
            'cost_usd' => 'decimal:2',
            'is_rental' => 'boolean',
            'track_stock' => 'boolean',
            'stock' => 'integer',
            'min_stock' => 'integer',
            'show_on_public_menu' => 'boolean',
            'is_available' => 'boolean',
            'sort' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MenuCategory::class, 'menu_category_id');
    }

    public function getImageUrlAttribute(): ?string
    {
        return ImageUploader::url($this->image_path);
    }
}
