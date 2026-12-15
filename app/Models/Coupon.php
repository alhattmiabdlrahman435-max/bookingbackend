<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    use HasFactory;

    protected $table = 'coupons';
    protected $primaryKey = 'code';
    protected $keyType = 'string';
    public $incrementing = false;
    const UPDATED_AT = null;

    protected $fillable = [
        'code',
        'discount_percentage',
        'max_discount_amount',
        'min_booking_amount',
        'valid_from',
        'valid_until',
        'usage_limit',
        'times_used',
        'is_active',
    ];

    protected $casts = [
        'discount_percentage' => 'float',
        'max_discount_amount' => 'float',
        'min_booking_amount' => 'float',
        'valid_from' => 'datetime',
        'valid_until' => 'datetime',
        'usage_limit' => 'integer',
        'times_used' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * Backward-compatibility accessor / mutator for 'max_uses'
     */
    protected function maxUses(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->usage_limit,
            set: fn ($value) => ['usage_limit' => $value],
        );
    }

    /**
     * Backward-compatibility accessor / mutator for 'current_uses'
     */
    protected function currentUses(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->times_used,
            set: fn ($value) => ['times_used' => $value],
        );
    }

    public function isValid(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        if ($this->usage_limit !== null && $this->times_used >= $this->usage_limit) {
            return false;
        }

        $now = Carbon::now();
        if ($this->valid_from && $now->lt($this->valid_from)) {
            return false;
        }

        if ($this->valid_until && $now->gt($this->valid_until)) {
            return false;
        }

        return true;
    }
}
