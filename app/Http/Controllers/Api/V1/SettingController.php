<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SettingController extends Controller
{
    use ApiResponse;

    private const CACHE_KEY = 'app_settings.general';

    public function show(): JsonResponse
    {
        $settings = Cache::remember(self::CACHE_KEY, now()->addMinutes(15), function (): array {
            return $this->loadOrCreate()->toArray();
        });

        if (!is_array($settings)) {
            Cache::forget(self::CACHE_KEY);
            $settings = $this->loadOrCreate()->toArray();
            Cache::put(self::CACHE_KEY, $settings, now()->addMinutes(15));
        }

        return $this->successResponse($settings, 'تم استرجاع إعدادات المنصة بنجاح');
    }

    private function loadOrCreate(): AppSetting
    {
        return AppSetting::firstOrCreate(
            ['id' => 'general'],
            [
                'platform_name' => 'نزيل - منصة الحجوزات الفندقية',
                'default_currency' => 'SAR',
                'vat_rate' => '0%',
                'tourism_tax_rate' => '0%',
                'enable_apple_pay' => true,
                'enable_credit_card' => true,
                'enable_stc_pay' => true,
                'enable_bank_transfer' => false,
                'enable_jeeb' => true,
                'enable_kuraimi' => true,
                'enable_pay_on_arrival' => true,
                'notify_new_booking' => true,
                'notify_cancellation' => true,
                'weekly_financial_report' => false,
                'min_app_version' => '1.0.0',
                'maintenance_mode' => false,
            ]
        );
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'platform_name' => ['sometimes', 'string', 'max:150'],
            'default_currency' => ['sometimes', 'string', 'max:10'],
            'vat_rate' => ['sometimes', 'string', 'max:10'],
            'tourism_tax_rate' => ['sometimes', 'string', 'max:10'],
            'enable_apple_pay' => ['sometimes', 'boolean'],
            'enable_credit_card' => ['sometimes', 'boolean'],
            'enable_stc_pay' => ['sometimes', 'boolean'],
            'enable_bank_transfer' => ['sometimes', 'boolean'],
            'enable_jeeb' => ['sometimes', 'boolean'],
            'enable_kuraimi' => ['sometimes', 'boolean'],
            'enable_pay_on_arrival' => ['sometimes', 'boolean'],
            'notify_new_booking' => ['sometimes', 'boolean'],
            'notify_cancellation' => ['sometimes', 'boolean'],
            'weekly_financial_report' => ['sometimes', 'boolean'],
            'min_app_version' => ['sometimes', 'string', 'max:20'],
            'maintenance_mode' => ['sometimes', 'boolean'],
        ]);

        $settings = AppSetting::updateOrCreate(
            ['id' => 'general'],
            $validated
        );

        Cache::forget(self::CACHE_KEY);

        return $this->successResponse($settings->fresh(), 'تم تحديث إعدادات المنصة بنجاح');
    }
}
