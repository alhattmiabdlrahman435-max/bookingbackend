<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'bookings';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'reference_code',
        'property_id',
        'property_name_ar',
        'property_name_en',
        'property_category',
        'room_id',
        'room_name_ar',
        'guest_id',
        'guest_name',
        'guest_phone',
        'check_in_date',
        'check_out_date',
        'number_of_nights',
        'guests_count',
        'children_count',
        'total_price',
        'tax_amount',
        'discount_amount',
        'promo_code',
        'payment_method',
        'payment_status',
        'status',
        'special_requests',
        'cancellation_deadline',
        'qr_code_data',
    ];

    protected $casts = [
        'status' => BookingStatus::class,
        'payment_status' => PaymentStatus::class,
        'payment_method' => PaymentMethod::class,
        'check_in_date' => 'date',
        'check_out_date' => 'date',
        'guests_count' => 'integer',
        'children_count' => 'integer',
        'number_of_nights' => 'integer',
        'tax_amount' => 'float',
        'discount_amount' => 'float',
        'total_price' => 'float',
        'cancellation_deadline' => 'datetime',
    ];

    /**
     * Backward-compatibility accessor / mutator for 'check_in'
     */
    protected function checkIn(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->check_in_date,
            set: fn ($value) => ['check_in_date' => $value],
        );
    }

    /**
     * Backward-compatibility accessor / mutator for 'check_out'
     */
    protected function checkOut(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->check_out_date,
            set: fn ($value) => ['check_out_date' => $value],
        );
    }

    /**
     * Backward-compatibility accessor / mutator for 'guests'
     */
    protected function guests(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->guests_count,
            set: fn ($value) => ['guests_count' => $value],
        );
    }

    /**
     * Backward-compatibility accessor / mutator for 'children'
     */
    protected function children(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->children_count,
            set: fn ($value) => ['children_count' => $value],
        );
    }

    /**
     * Backward-compatibility accessor / mutator for 'coupon_code'
     */
    protected function couponCode(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->promo_code,
            set: fn ($value) => ['promo_code' => $value],
        );
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guest_id');
    }
}
