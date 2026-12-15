<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\PhoneNormalizerService;
use PHPUnit\Framework\TestCase;

class PhoneNormalizerServiceTest extends TestCase
{
    private PhoneNormalizerService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new PhoneNormalizerService();
    }

    public function test_it_normalizes_yemeni_local_phone_with_zero(): void
    {
        $this->assertEquals('967771234567', $this->service->normalize('0771234567'));
    }

    public function test_it_normalizes_yemeni_phone_without_zero(): void
    {
        $this->assertEquals('967731234567', $this->service->normalize('731234567'));
    }

    public function test_it_normalizes_yemeni_phone_with_plus_code(): void
    {
        $this->assertEquals('967771234567', $this->service->normalize('+967 771 234 567'));
    }

    public function test_it_normalizes_saudi_local_phone(): void
    {
        $this->assertEquals('966501234567', $this->service->normalize('0501234567'));
    }

    public function test_it_normalizes_saudi_phone_with_plus_code(): void
    {
        $this->assertEquals('966501234567', $this->service->normalize('+966 50 123 4567'));
    }
}
