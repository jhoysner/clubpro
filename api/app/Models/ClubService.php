<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Services\ImageUploader;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClubService extends Model
{
    use BelongsToTenant, HasFactory;

    public const CATEGORIES = [
        'academy',
        'tournament',
        'kids_zone',
        'events',
        'shop',
        'other',
    ];

    protected $fillable = [
        'tenant_id',
        'category',
        'title',
        'subtitle',
        'description',
        'schedule_text',
        'price_label',
        'image_path',
        'whatsapp_message',
        'is_published',
        'sort',
    ];

    protected $appends = ['image_url'];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'sort' => 'integer',
        ];
    }

    public function getImageUrlAttribute(): ?string
    {
        return ImageUploader::url($this->image_path);
    }
}
