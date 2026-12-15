<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Jobs\SendPushNotification;
use App\Models\Booking;
use App\Models\UserNotification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PaymentService
{
    public function initiatePayment(Booking $booking, string $method, array $paymentData): array
    {
        $apiKey = config('moyasar.api_key');
        if (empty($apiKey)) {
            throw new \RuntimeException('بوابة الدفع الإلكتروني غير مفعلة حالياً.');
        }

        $payload = array_merge([
            'amount' => (int) round((float) $booking->total_price * 100),
            'currency' => 'SAR',
            'description' => "Booking {$booking->reference_code}",
            'callback_url' => config('moyasar.callback_url'),
            'metadata' => [
                'booking_id' => $booking->id,
                'reference_code' => $booking->reference_code,
            ],
        ], $paymentData);

        $response = Http::timeout(15)
            ->withBasicAuth($apiKey, '')
            ->post(rtrim((string) config('moyasar.base_url'), '/') . '/payments', $payload);

        if ($response->failed()) {
            throw new \RuntimeException('فشل بدء عملية الدفع: ' . $response->body());
        }

        return $response->json();
    }

    public function handleWebhook(array $payload): void
    {
        $status = $payload['status'] ?? null;
        $metadata = $payload['metadata'] ?? [];
        $bookingId = $metadata['booking_id'] ?? null;
        $paymentId = $payload['id'] ?? null;
        $paidAmountHalalas = isset($payload['amount']) ? (int) $payload['amount'] : null;

        if ($paymentId && config('moyasar.api_key')) {
            $verificationResponse = Http::timeout(10)
                ->withBasicAuth((string) config('moyasar.api_key'), '')
                ->get(rtrim((string) config('moyasar.base_url'), '/') . '/payments/' . $paymentId);

            if (!$verificationResponse->successful()) {
                Log::warning('Moyasar API verification failed for payment: ' . $paymentId);
                return;
            }

            $verifiedData = $verificationResponse->json();
            $status = $verifiedData['status'] ?? $status;
            $metadata = $verifiedData['metadata'] ?? $metadata;
            $bookingId = $metadata['booking_id'] ?? $bookingId;
            $paidAmountHalalas = isset($verifiedData['amount']) ? (int) $verifiedData['amount'] : $paidAmountHalalas;
        }

        if (!$bookingId || !$status) {
            return;
        }

        $booking = Booking::find($bookingId);
        if (!$booking) {
            return;
        }

        $currentPayStatus = $booking->payment_status instanceof \BackedEnum
            ? $booking->payment_status->value
            : (string) $booking->payment_status;

        if ($status === 'paid') {
            if ($currentPayStatus === PaymentStatus::Paid->value) {
                return;
            }

            $expectedHalalas = (int) round((float) $booking->total_price * 100);
            if ($paidAmountHalalas !== null && $paidAmountHalalas < $expectedHalalas) {
                Log::warning("Payment amount mismatch for booking {$booking->id}: got {$paidAmountHalalas}, expected {$expectedHalalas}");
                return;
            }

            $booking->update([
                'payment_status' => PaymentStatus::Paid->value,
                'status' => 'confirmed',
            ]);

            if ($booking->guest_id) {
                UserNotification::create([
                    'id' => Str::uuid()->toString(),
                    'user_id' => $booking->guest_id,
                    'title' => 'الدفع ناجح',
                    'body' => "تم استلام دفعتك وتأكيد الحجز رقم {$booking->reference_code} بنجاح.",
                    'target_route' => "/bookings/{$booking->id}",
                    'icon' => 'CheckCircle',
                    'is_read' => false,
                ]);

                dispatch(new SendPushNotification(
                    $booking->guest_id,
                    'الدفع ناجح',
                    "تم استلام دفعتك وتأكيد الحجز رقم {$booking->reference_code} بنجاح.",
                    ['booking_id' => $booking->id]
                ));
            }
        } elseif ($status === 'failed' && $currentPayStatus !== PaymentStatus::Paid->value) {
            $booking->update(['payment_status' => PaymentStatus::Failed->value]);
        }
    }

    public function getPaymentStatus(string $bookingId): array
    {
        $booking = Booking::findOrFail($bookingId);

        return [
            'payment_status' => $booking->payment_status instanceof \BackedEnum ? $booking->payment_status->value : $booking->payment_status,
            'payment_method' => $booking->payment_method instanceof \BackedEnum ? $booking->payment_method->value : $booking->payment_method,
        ];
    }
}
