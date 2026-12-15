<?php

declare(strict_types=1);

namespace App\Services;

use Carbon\Carbon;

class PricingService
{
    /**
     * Calculate booking price details.
     *
     * @param float $nightlyRate
     * @param string|\DateTimeInterface $checkIn
     * @param string|\DateTimeInterface $checkOut
     * @param float $propertyDiscountPercentage
     * @param float $couponDiscountPercentage
     * @return array{
     *   number_of_nights: int,
     *   nightly_rate: float,
     *   subtotal: float,
     *   discount_amount: float,
     *   tax_amount: float,
     *   total_price: float
     * }
     */
    public function calculateBookingPrice(
        float $nightlyRate,
        string|\DateTimeInterface $checkIn,
        string|\DateTimeInterface $checkOut,
        float $propertyDiscountPercentage = 0,
        float $couponDiscountPercentage = 0
    ): array {
        $checkInDate = Carbon::parse($checkIn);
        $checkOutDate = Carbon::parse($checkOut);

        $numberOfNights = max(1, $checkInDate->diffInDays($checkOutDate));
        $subtotal = $nightlyRate * $numberOfNights;

        // Combine discounts (cap at 100%)
        $totalDiscountPercentage = min(100.0, $propertyDiscountPercentage + $couponDiscountPercentage);
        $discountAmount = $subtotal * ($totalDiscountPercentage / 100);
        $totalPrice = max(0.0, $subtotal - $discountAmount);
        $taxAmount = 0.0;

        return [
            'number_of_nights' => $numberOfNights,
            'nightly_rate' => $nightlyRate,
            'subtotal' => round($subtotal, 2),
            'discount_amount' => round($discountAmount, 2),
            'tax_amount' => $taxAmount,
            'total_price' => round($totalPrice, 2),
        ];
    }
}
