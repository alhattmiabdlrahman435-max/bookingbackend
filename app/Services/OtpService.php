<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OtpService
{
    public function __construct(
        private readonly PhoneNormalizerService $phoneNormalizer
    ) {}

    /**
     * Send a 6-digit OTP via configured driver (nabda | mail | log).
     *
     * @return array{success: bool, message: string}
     */
    public function sendOtp(string $phone): array
    {
        $normalized = $this->phoneNormalizer->normalize($phone);
        if ($normalized === '') {
            return ['success' => false, 'message' => 'رقم الجوال غير صالح.'];
        }

        $driver = (string) config('nabda.driver', 'log');
        $ttlMinutes = max(1, (int) config('nabda.ttl_minutes', 10));
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // Store hashed OTP and reset verification attempt counter
        Cache::put($this->otpCacheKey($normalized), Hash::make($code), now()->addMinutes($ttlMinutes));
        Cache::forget($this->attemptsCacheKey($normalized));

        if ($driver === 'nabda') {
            return $this->sendViaNabda($normalized);
        }

        if ($driver === 'mail') {
            return $this->sendViaMail($normalized, $code, $ttlMinutes);
        }

        if (app()->isProduction() && $driver === 'log') {
            Log::warning("[OTP] Log driver is active in production for {$normalized}; configure OTP_DRIVER=nabda or mail.");
        } else {
            Log::info("[OTP Log Driver] Generated OTP {$code} for {$normalized}");
        }

        return [
            'success' => true,
            'message' => 'تم إرسال رمز التحقق بنجاح',
        ];
    }

    /**
     * Verify OTP against Nabda API (when configured) or cached hashed code with brute-force protection.
     *
     * @return array{success: bool, message: string}
     */
    public function verifyOtp(string $phone, string $otp): array
    {
        $normalized = $this->phoneNormalizer->normalize($phone);
        $cleanOtp = trim($otp);

        if ($normalized === '' || !preg_match('/^\d{6}$/', $cleanOtp)) {
            return [
                'success' => false,
                'message' => 'رمز التحقق غير صحيح أو منتهي الصلاحية',
            ];
        }

        $maxAttempts = max(1, (int) config('nabda.max_attempts', 5));
        $attemptsKey = $this->attemptsCacheKey($normalized);
        $attempts = (int) Cache::get($attemptsKey, 0);

        if ($attempts >= $maxAttempts) {
            return [
                'success' => false,
                'message' => 'تم تجاوز عدد محاولات التحقق المسموحة. يرجى طلب رمز جديد.',
            ];
        }

        $driver = (string) config('nabda.driver', 'log');

        if ($driver === 'nabda') {
            $remoteResult = $this->verifyViaNabda($normalized, $cleanOtp);
            if ($remoteResult['success']) {
                $this->clearOtpState($normalized);
                return $remoteResult;
            }
        }

        $hashedOtp = Cache::get($this->otpCacheKey($normalized));
        if (is_string($hashedOtp) && Hash::check($cleanOtp, $hashedOtp)) {
            $this->clearOtpState($normalized);
            return [
                'success' => true,
                'message' => 'تم التحقق من الرمز بنجاح',
            ];
        }

        Cache::put($attemptsKey, $attempts + 1, now()->addMinutes((int) config('nabda.ttl_minutes', 10)));

        return [
            'success' => false,
            'message' => 'رمز التحقق غير صحيح أو منتهي الصلاحية',
        ];
    }

    private function sendViaNabda(string $normalizedPhone): array
    {
        $apiKey = config('nabda.api_key');
        $baseUrl = rtrim((string) config('nabda.base_url'), '/');

        if (empty($apiKey) || empty($baseUrl)) {
            Log::error('[OTP Nabda] Missing NABDA_API_KEY or NABDA_BASE_URL');
            return [
                'success' => false,
                'message' => 'خدمة التحقق عبر واتساب غير مهيأة حالياً.',
            ];
        }

        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'Authorization' => $apiKey,
                    'Accept' => 'application/json',
                ])
                ->post("{$baseUrl}/send", [
                    'phone' => $normalizedPhone,
                ]);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'message' => 'تم إرسال رمز التحقق بنجاح',
                ];
            }

            Log::error('[OTP Nabda] Send failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return [
                'success' => false,
                'message' => 'تعذر إرسال رمز التحقق عبر واتساب. يرجى المحاولة لاحقاً.',
            ];
        } catch (\Throwable $e) {
            Log::error('[OTP Nabda] Send exception: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'تعذر الاتصال بخدمة التحقق. يرجى المحاولة لاحقاً.',
            ];
        }
    }

    private function verifyViaNabda(string $normalizedPhone, string $otp): array
    {
        $apiKey = config('nabda.api_key');
        $baseUrl = rtrim((string) config('nabda.base_url'), '/');

        if (empty($apiKey) || empty($baseUrl)) {
            return ['success' => false, 'message' => 'خدمة التحقق غير مهيأة.'];
        }

        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'Authorization' => $apiKey,
                    'Accept' => 'application/json',
                ])
                ->post("{$baseUrl}/verify", [
                    'phone' => $normalizedPhone,
                    'code' => $otp,
                ]);

            $payload = $response->json();
            $isSuccess = $response->successful() && (
                ($payload['success'] ?? false) === true ||
                ($payload['statusCode'] ?? null) === 200 ||
                ($payload['status'] ?? null) === 'success'
            );

            if ($isSuccess) {
                return [
                    'success' => true,
                    'message' => 'تم التحقق من الرمز بنجاح',
                ];
            }
        } catch (\Throwable $e) {
            Log::warning('[OTP Nabda] Verify exception: ' . $e->getMessage());
        }

        return [
            'success' => false,
            'message' => 'رمز التحقق غير صحيح أو منتهي الصلاحية',
        ];
    }

    private function sendViaMail(string $normalizedPhone, string $code, int $ttlMinutes): array
    {
        $user = User::where('phone', $normalizedPhone)
            ->orWhere('phone', '+' . $normalizedPhone)
            ->first();

        if (!$user || empty($user->email)) {
            return [
                'success' => false,
                'message' => 'لا يوجد بريد إلكتروني مرتبط بهذا الرقم لإرسال رمز التحقق.',
            ];
        }

        try {
            Mail::raw(
                "مرحباً {$user->full_name}،\n\nرمز التحقق الخاص بك في منصة نزيل هو: {$code}\nصالح لمدة {$ttlMinutes} دقائق.",
                function ($message) use ($user) {
                    $message->to($user->email)->subject('رمز التحقق - منصة نزيل');
                }
            );

            return [
                'success' => true,
                'message' => 'تم إرسال رمز التحقق إلى بريدك الإلكتروني بنجاح',
            ];
        } catch (\Throwable $e) {
            Log::error('[OTP Mail] Failed: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'تعذر إرسال رمز التحقق عبر البريد الإلكتروني.',
            ];
        }
    }

    private function otpCacheKey(string $normalizedPhone): string
    {
        return 'otp:code:' . $normalizedPhone;
    }

    private function attemptsCacheKey(string $normalizedPhone): string
    {
        return 'otp:attempts:' . $normalizedPhone;
    }

    private function clearOtpState(string $normalizedPhone): void
    {
        Cache::forget($this->otpCacheKey($normalizedPhone));
        Cache::forget($this->attemptsCacheKey($normalizedPhone));
    }
}
