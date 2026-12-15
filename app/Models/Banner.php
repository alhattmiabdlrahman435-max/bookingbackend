<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'banners';
    protected $keyType = 'string';
    public $incrementing = false;
    const UPDATED_AT = null;

    protected $fillable = [
        'title_ar',
        'title_en',
        'subtitle_ar',
        'subtitle_en',
        'cta_text_ar',
        'cta_text_en',
        'promo_code',
        'discount_percentage',
        'image_url',
        'bg_gradient',
        'target_type',
        'target_value',
        'is_active',
        'position',
        'clicks_count',
        'views_count',
        'start_date',
        'end_date',
    ];

    protected $casts = [
        'discount_percentage' => 'integer',
        'is_active' => 'boolean',
        'position' => 'integer',
        'clicks_count' => 'integer',
        'views_count' => 'integer',
        'start_date' => 'datetime',
        'end_date' => 'datetime',
    ];

    /**
     * Backward-compatibility accessor / mutator for 'title'
     */
    protected function title(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->title_ar,
            set: fn ($value) => ['title_ar' => $value],
        );
    }

    /**
     * Backward-compatibility accessor / mutator for 'display_order'
     */
    protected function displayOrder(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->position,
            set: fn ($value) => ['position' => $value],
        );
    }
}
