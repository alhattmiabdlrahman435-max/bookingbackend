<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\PaymentService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PaymentController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly PaymentService $paymentService)
    {
    }

    public function initiate(Request $request): JsonResponse
    {
        $request->validate([
            'booking_id' => ['required', 'uuid', 'exists:bookings,id'],
            'method' => ['required', 'string'],
            'payment_data' => ['required', 'array'],
        ]);

        $booking = Booking::findOrFail($request->booking_id);

        if ($booking->guest_id !== Auth::id()) {
            return $this->errorResponse('غير مصرح', 403);
        }

        try {
            $response = $this->paymentService->initiatePayment(
                $booking,
                $request->method,
                $request->payment_data
            );

            return $this->successResponse($response, 'تم بدء الدفع بنجاح');
        } catch (\Throwable $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    public function webhook(Request $request): JsonResponse
    {
        $configuredSecret = config('moyasar.webhook_secret');
        if (app()->isProduction() && empty($configuredSecret)) {
            return response()->json(['status' => 'error', 'message' => 'Webhook secret not configured'], 503);
        }

        if (!empty($configuredSecret)) {
            $receivedSecret = $request->header('X-Moyasar-Secret')
                ?? $request->header('X-Webhook-Secret')
                ?? $request->query('secret');

            if (!$receivedSecret || !hash_equals((string) $configuredSecret, (string) $receivedSecret)) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized webhook access'], 401);
            }
        }

        try {
            $this->paymentService->handleWebhook($request->all());
            return response()->json(['status' => 'success']);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 400);
        }
    }

    public function status(string $bookingId): JsonResponse
    {
        $booking = Booking::findOrFail($bookingId);
        $user = Auth::user();

        if ($booking->guest_id !== $user->id && !$user->hasRole('admin')) {
            return $this->errorResponse('غير مصرح', 403);
        }

        try {
            $status = $this->paymentService->getPaymentStatus($bookingId);
            return $this->successResponse($status, 'تم استرجاع حالة الدفع بنجاح');
        } catch (\Throwable $e) {
            return $this->errorResponse($e->getMessage(), 404);
        }
    }
}
