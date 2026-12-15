<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class City extends Model
{
    use HasFactory;

    protected $table = 'cities';
    protected $keyType = 'string';
    public $incrementing = false;
    const UPDATED_AT = null;

    protected $fillable = [
        'id',
        'name_ar',
        'name_en',
        'country',
        'region',
        'image_url',
        'description_ar',
        'is_popular_destination',
        'latitude',
        'longitude',
    ];

    protected $casts = [
        'is_popular_destination' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class, 'city_id', 'id');
    }
}
