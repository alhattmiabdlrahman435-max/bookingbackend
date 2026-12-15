<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\CreateBookingRequest;
use App\Http\Requests\Booking\UpdateBookingStatusRequest;
use App\Http\Resources\BookingResource;
use App\Services\BookingService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    use ApiResponse;

    public function __construct(private BookingService $bookingService)
    {
    }

    public function store(CreateBookingRequest $request): JsonResponse
    {
        try {
            $booking = $this->bookingService->create($request->user(), $request->validated());
            return $this->successResponse(
                new BookingResource($booking),
                'تم إنشاء الحجز بنجاح',
                201
            );
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    public function myBookings(Request $request): JsonResponse
    {
        $bookings = $this->bookingService->getMyBookings(
            $request->user()->id,
            $request->query('status')
        );
        
        return $this->successResponse(
            BookingResource::collection($bookings),
            'تم استرجاع الحجوزات بنجاح'
        );
    }

    public function show(string $id): JsonResponse
    {
        try {
            $booking = $this->bookingService->getById($id);
            $user = Auth::user();

            if ($booking->guest_id !== $user->id && !$user->hasRole('admin', 'owner')) {
                return $this->errorResponse('غير مصرح لك بعرض هذا الحجز', 403);
            }

            return $this->successResponse(
                new BookingResource($booking),
                'تم استرجاع الحجز بنجاح'
            );
        } catch (\Exception $e) {
            return $this->errorResponse('الحجز غير موجود', 404);
        }
    }

    public function cancel(string $id): JsonResponse
    {
        try {
            $booking = $this->bookingService->cancel(Auth::user(), $id);
            return $this->successResponse(
                new BookingResource($booking),
                'تم إلغاء الحجز بنجاح'
            );
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    public function index(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user->hasRole('admin')) {
            return $this->errorResponse('غير مصرح', 403);
        }

        $filters = $request->only(['status', 'property_id', 'date_from', 'date_to', 'search']);
        $bookings = $this->bookingService->getAll($filters, (int) $request->query('per_page', 15));

        return $this->successResponse([
            'items' => BookingResource::collection($bookings->items()),
            'total' => $bookings->total(),
            'current_page' => $bookings->currentPage(),
            'last_page' => $bookings->lastPage(),
        ], 'تم استرجاع الحجوزات بنجاح');
    }

    public function updateStatus(UpdateBookingStatusRequest $request, string $id): JsonResponse
    {
        $user = Auth::user();
        if (!$user->hasRole('admin')) {
            return $this->errorResponse('غير مصرح', 403);
        }

        try {
            $booking = $this->bookingService->updateStatus($id, $request->validated('status'));
            return $this->successResponse(
                new BookingResource($booking),
                'تم تحديث حالة الحجز بنجاح'
            );
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $user = Auth::user();
        if (!$user->hasRole('admin')) {
            return $this->errorResponse('غير مصرح', 403);
        }

        $methods = array_column(PaymentMethod::cases(), 'value');
        $validated = $request->validate([
            'guest_name' => ['sometimes', 'string', 'max:255'],
            'guest_phone' => ['sometimes', 'string', 'max:25'],
            'check_in_date' => ['sometimes', 'date'],
            'check_out_date' => ['sometimes', 'date', 'after:check_in_date'],
            'number_of_nights' => ['sometimes', 'integer', 'min:1'],
            'guests_count' => ['sometimes', 'integer', 'min:1', 'max:30'],
            'children_count' => ['sometimes', 'integer', 'min:0', 'max:20'],
            'total_price' => ['sometimes', 'numeric', 'min:0'],
            'tax_amount' => ['sometimes', 'numeric', 'min:0'],
            'discount_amount' => ['sometimes', 'numeric', 'min:0'],
            'promo_code' => ['sometimes', 'nullable', 'string', 'max:50'],
            'payment_method' => ['sometimes', 'string', Rule::in($methods)],
            'payment_status' => ['sometimes', 'string', 'in:pending,paid,refunded'],
            'status' => ['sometimes', 'string', 'in:pending,confirmed,checked_in,completed,cancelled,refunded'],
            'special_requests' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ]);

        try {
            $booking = $this->bookingService->update($id, $validated);
            return $this->successResponse(
                new BookingResource($booking),
                'تم تحديث بيانات الحجز بنجاح'
            );
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    public function destroy(string $id): JsonResponse
    {
        $user = Auth::user();
        if (!$user->hasRole('admin')) {
            return $this->errorResponse('غير مصرح', 403);
        }

        $this->bookingService->delete($id);

        return $this->successResponse(null, 'تم حذف الحجز بنجاح');
    }
}
