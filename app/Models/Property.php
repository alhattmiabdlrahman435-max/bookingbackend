<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Property extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'properties';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'name_ar',
        'name_en',
        'category_id',
        'description_ar',
        'description_en',
        'city_id',
        'city_name',
        'address',
        'latitude',
        'longitude',
        'base_price',
        'discount_percentage',
        'rating',
        'reviews_count',
        'image_urls',
        'owner_id',
        'owner_name',
        'is_halal',
        'is_sustainable',
        'has_free_cancellation',
        'has_breakfast',
        'has_virtual_tour',
        'amenities',
        'specifics',
        'is_active',
    ];

    protected $casts = [
        'image_urls' => 'array',
        'amenities' => 'array',
        'specifics' => 'array',
        'base_price' => 'float',
        'discount_percentage' => 'integer',
        'rating' => 'float',
        'reviews_count' => 'integer',
        'latitude' => 'float',
        'longitude' => 'float',
        'is_halal' => 'boolean',
        'is_sustainable' => 'boolean',
        'has_free_cancellation' => 'boolean',
        'has_breakfast' => 'boolean',
        'has_virtual_tour' => 'boolean',
        'is_active' => 'boolean',
    ];

    /**
     * Backward-compatibility accessor / mutator for 'name'
     */
    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->name_ar,
            set: fn ($value) => ['name_ar' => $value],
        );
    }

    /**
     * Backward-compatibility accessor / mutator for 'description'
     */
    protected function description(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->description_ar,
            set: fn ($value) => ['description_ar' => $value],
        );
    }

    /**
     * Backward-compatibility accessor / mutator for 'review_count'
     */
    protected function reviewCount(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->reviews_count,
            set: fn ($value) => ['reviews_count' => $value],
        );
    }

    /**
     * Backward-compatibility accessor / mutator for 'has_ar_vr_tour'
     */
    protected function hasArVrTour(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->has_virtual_tour,
            set: fn ($value) => ['has_virtual_tour' => $value],
        );
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id', 'id');
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class, 'city_id', 'id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    public function propertyAmenities(): BelongsToMany
    {
        return $this->belongsToMany(Amenity::class, 'property_amenities', 'property_id', 'amenity_id');
    }
}
