<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Coupon;
use Illuminate\Database\Eloquent\Collection;

class CouponService
{
    public function validate(string $code): array
    {
        $coupon = Coupon::where('code', strtoupper(trim($code)))->first();

        if (!$coupon) {
            return ['valid' => false, 'discount_percentage' => 0, 'message' => 'الكوبون غير موجود'];
        }

        if (!$coupon->is_active) {
            return ['valid' => false, 'discount_percentage' => 0, 'message' => 'الكوبون غير نشط'];
        }

        if ($coupon->usage_limit !== null && $coupon->times_used >= $coupon->usage_limit) {
            return ['valid' => false, 'discount_percentage' => 0, 'message' => 'تم الوصول للحد الأقصى لاستخدام الكوبون'];
        }

        $now = now();
        if ($coupon->valid_from && $now->lt($coupon->valid_from)) {
            return ['valid' => false, 'discount_percentage' => 0, 'message' => 'الكوبون غير صالح بعد'];
        }

        if ($coupon->valid_until && $now->gt($coupon->valid_until)) {
            return ['valid' => false, 'discount_percentage' => 0, 'message' => 'الكوبون منتهي الصلاحية'];
        }

        return [
            'valid' => true,
            'discount_percentage' => (float) $coupon->discount_percentage,
            'max_discount_amount' => $coupon->max_discount_amount !== null ? (float) $coupon->max_discount_amount : null,
            'min_booking_amount' => (float) ($coupon->min_booking_amount ?? 0),
            'message' => 'كوبون صالح للاستخدام 🎉',
        ];
    }

    public function getAll(): Collection
    {
        return Coupon::latest('created_at')->get();
    }

    public function create(array $data): Coupon
    {
        return Coupon::create($data);
    }

    public function update(string $code, array $data): Coupon
    {
        $coupon = Coupon::findOrFail($code);
        $coupon->update($data);
        return $coupon;
    }

    public function delete(string $code): void
    {
        $coupon = Coupon::findOrFail($code);
        $coupon->delete();
    }
}
