<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Amenity extends Model
{
    use HasFactory;

    protected $table = 'amenities';
    protected $keyType = 'string';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'id',
        'name_ar',
        'name_en',
        'icon',
        'icon_name',
        'category',
    ];

    protected function iconName(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ?? $this->attributes['icon'] ?? null,
            set: fn ($value) => ['icon_name' => $value, 'icon' => $value],
        );
    }

    public function properties(): BelongsToMany
    {
        return $this->belongsToMany(Property::class, 'property_amenities', 'amenity_id', 'property_id');
    }
}
