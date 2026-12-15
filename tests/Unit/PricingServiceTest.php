<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\PricingService;
use PHPUnit\Framework\TestCase;

class PricingServiceTest extends TestCase
{
    private PricingService $pricingService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pricingService = new PricingService();
    }

    public function test_it_calculates_price_for_standard_nights(): void
    {
        $result = $this->pricingService->calculateBookingPrice(
            nightlyRate: 500.0,
            checkIn: '2026-09-01',
            checkOut: '2026-09-04',
            propertyDiscountPercentage: 0,
            couponDiscountPercentage: 0
        );

        $this->assertEquals(3, $result['number_of_nights']);
        $this->assertEquals(500.0, $result['nightly_rate']);
        $this->assertEquals(1500.0, $result['subtotal']);
        $this->assertEquals(0.0, $result['discount_amount']);
        $this->assertEquals(0.0, $result['tax_amount']);
        $this->assertEquals(1500.0, $result['total_price']);
    }

    public function test_it_ensures_minimum_one_night(): void
    {
        $result = $this->pricingService->calculateBookingPrice(
            nightlyRate: 300.0,
            checkIn: '2026-09-01',
            checkOut: '2026-09-01',
            propertyDiscountPercentage: 0
        );

        $this->assertEquals(1, $result['number_of_nights']);
        $this->assertEquals(300.0, $result['total_price']);
    }

    public function test_it_applies_property_discount(): void
    {
        $result = $this->pricingService->calculateBookingPrice(
            nightlyRate: 1000.0,
            checkIn: '2026-09-01',
            checkOut: '2026-09-03',
            propertyDiscountPercentage: 20
        );

        $this->assertEquals(2, $result['number_of_nights']);
        $this->assertEquals(2000.0, $result['subtotal']);
        $this->assertEquals(400.0, $result['discount_amount']);
        $this->assertEquals(1600.0, $result['total_price']);
    }

    public function test_it_combines_property_and_coupon_discounts(): void
    {
        $result = $this->pricingService->calculateBookingPrice(
            nightlyRate: 1000.0,
            checkIn: '2026-09-01',
            checkOut: '2026-09-03',
            propertyDiscountPercentage: 10,
            couponDiscountPercentage: 15
        );

        $this->assertEquals(2, $result['number_of_nights']);
        $this->assertEquals(2000.0, $result['subtotal']);
        // 25% discount
        $this->assertEquals(500.0, $result['discount_amount']);
        $this->assertEquals(1500.0, $result['total_price']);
    }
}
