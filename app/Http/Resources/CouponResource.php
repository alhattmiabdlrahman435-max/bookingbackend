<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CouponResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->code,
            'code' => $this->code,
            'discount_percentage' => (float) $this->discount_percentage,
            'discountPercentage' => (float) $this->discount_percentage,
            'max_discount_amount' => $this->max_discount_amount !== null ? (float) $this->max_discount_amount : null,
            'maxDiscountAmount' => $this->max_discount_amount !== null ? (float) $this->max_discount_amount : null,
            'min_booking_amount' => (float) ($this->min_booking_amount ?? 0),
            'minBookingAmount' => (float) ($this->min_booking_amount ?? 0),
            'valid_from' => $this->valid_from?->toISOString(),
            'validFrom' => $this->valid_from?->toISOString(),
            'valid_until' => $this->valid_until?->toISOString(),
            'validUntil' => $this->valid_until?->toISOString(),
            'usage_limit' => $this->usage_limit,
            'usageLimit' => $this->usage_limit,
            'max_uses' => $this->usage_limit,
            'times_used' => (int) ($this->times_used ?? 0),
            'timesUsed' => (int) ($this->times_used ?? 0),
            'current_uses' => (int) ($this->times_used ?? 0),
            'is_active' => (bool) ($this->is_active ?? true),
            'isActive' => (bool) ($this->is_active ?? true),
            'created_at' => $this->created_at?->toISOString(),
            'createdAt' => $this->created_at?->toISOString(),
        ];
    }
}
