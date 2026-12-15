<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'rooms';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'property_id',
        'name_ar',
        'name_en',
        'description_ar',
        'description_en',
        'price_per_night',
        'max_guests',
        'max_children',
        'bed_type',
        'room_size_sq_m',
        'is_available',
        'remaining_rooms',
        'total_rooms',
        'booked_rooms',
        'is_high_demand',
        'has_free_cancellation',
        'image_urls',
        'amenities',
    ];

    protected $casts = [
        'price_per_night' => 'float',
        'max_guests' => 'integer',
        'max_children' => 'integer',
        'room_size_sq_m' => 'float',
        'is_available' => 'boolean',
        'remaining_rooms' => 'integer',
        'total_rooms' => 'integer',
        'booked_rooms' => 'integer',
        'is_high_demand' => 'boolean',
        'has_free_cancellation' => 'boolean',
        'image_urls' => 'array',
        'amenities' => 'array',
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
     * Backward-compatibility accessor / mutator for 'room_size'
     */
    protected function roomSize(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->room_size_sq_m,
            set: fn ($value) => ['room_size_sq_m' => $value],
        );
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
