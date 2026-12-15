<?php

declare(strict_types=1);

namespace App\Services;

use App\Events\BookingCancelled;
use App\Events\BookingCreated;
use App\Events\BookingStatusChanged;
use App\Jobs\SendPushNotification;
use App\Models\Booking;
use App\Models\Coupon;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use App\Models\UserNotification;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingService
{
    public function __construct(
        private readonly RoomService $roomService,
        private readonly PricingService $pricingService,
        private readonly ReferenceGeneratorService $referenceGeneratorService
    ) {}

    public function create(User $user, array $data): Booking
    {
        $checkIn = Carbon::parse($data['check_in_date'] ?? $data['check_in']);
        $checkOut = Carbon::parse($data['check_out_date'] ?? $data['check_out']);

        if ($checkOut->lessThanOrEqualTo($checkIn)) {
            throw new \InvalidArgumentException('تاريخ المغادرة يجب أن يكون بعد تاريخ الوصول.');
        }

        $booking = DB::transaction(function () use ($user, $data, $checkIn, $checkOut): Booking {
            $property = Property::findOrFail($data['property_id']);

            $roomId = $data['room_id'] ?? null;
            $room = null;
            $nightlyRate = (float) $property->base_price;
            $roomNameAr = null;

            if ($roomId) {
                $room = Room::where('id', $roomId)
                    ->where('property_id', $property->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $nightlyRate = (float) $room->price_per_night;
                $roomNameAr = $room->name_ar;

                $isAvailable = $this->roomService->checkAvailability(
                    $room->id,
                    $checkIn->format('Y-m-d'),
                    $checkOut->format('Y-m-d')
                );

                if (!$isAvailable) {
                    throw new \Exception('الوحدة غير متوفرة في التواريخ المحددة.');
                }
            }

            $rawCouponCode = $data['promo_code'] ?? $data['coupon_code'] ?? null;
            $couponCode = $rawCouponCode ? strtoupper(trim((string) $rawCouponCode)) : null;
            $coupon = null;
            $couponDiscount = 0.0;

            if ($couponCode) {
                $coupon = Coupon::where('code', $couponCode)->lockForUpdate()->first();
                if (!$coupon || !$coupon->isValid()) {
                    throw new \Exception('كوبون الخصم غير صالح أو منتهي الصلاحية.');
                }
                $couponDiscount = (float) $coupon->discount_percentage;
            }

            $propertyDiscount = (float) ($property->discount_percentage ?? 0);

            $priceData = $this->pricingService->calculateBookingPrice(
                $nightlyRate,
                $checkIn,
                $checkOut,
                $propertyDiscount,
                $couponDiscount
            );

            if ($coupon) {
                if ($coupon->min_booking_amount && $priceData['subtotal'] < (float) $coupon->min_booking_amount) {
                    throw new \Exception('إجمالي الحجز أقل من الحد الأدنى المطلوب لاستخدام هذا الكوبون.');
                }

                if ($coupon->max_discount_amount !== null && $priceData['discount_amount'] > (float) $coupon->max_discount_amount) {
                    $cappedDiscount = round((float) $coupon->max_discount_amount, 2);
                    $priceData['discount_amount'] = $cappedDiscount;
                    $priceData['total_price'] = round(max(0.0, $priceData['subtotal'] - $cappedDiscount), 2);
                }
            }

            $referenceCode = $this->referenceGeneratorService->generate();
            $paymentMethodStr = (string) ($data['payment_method'] ?? 'pay_on_arrival');

            $guestName = $data['guest_name'] ?? $user->full_name ?? 'نزيل';
            $guestPhone = $data['guest_phone'] ?? $user->phone ?? '';
            $guestsCount = (int) ($data['guests_count'] ?? $data['guests'] ?? 1);
            $childrenCount = (int) ($data['children_count'] ?? $data['children'] ?? 0);

            $booking = Booking::create([
                'id' => Str::uuid()->toString(),
                'reference_code' => $referenceCode,
                'property_id' => $property->id,
                'property_name_ar' => $property->name_ar,
                'property_name_en' => $property->name_en,
                'property_category' => $property->category_id,
                'room_id' => $room?->id,
                'room_name_ar' => $roomNameAr,
                'guest_id' => $user->id,
                'guest_name' => $guestName,
                'guest_phone' => $guestPhone,
                'check_in_date' => $checkIn->format('Y-m-d'),
                'check_out_date' => $checkOut->format('Y-m-d'),
                'number_of_nights' => $priceData['number_of_nights'],
                'guests_count' => $guestsCount,
                'children_count' => $childrenCount,
                'total_price' => $priceData['total_price'],
                'tax_amount' => $priceData['tax_amount'],
                'discount_amount' => $priceData['discount_amount'],
                'promo_code' => $couponCode,
                'payment_method' => $paymentMethodStr,
                // Always start as pending until verified by payment gateway or cash confirmation
                'payment_status' => 'pending',
                'status' => 'pending',
                'special_requests' => $data['special_requests'] ?? null,
                'cancellation_deadline' => $checkIn->copy()->subDays(1)->format('Y-m-d H:i:s'),
                'qr_code_data' => json_encode([
                    'reference' => $referenceCode,
                    'user_id' => $user->id,
                    'property_id' => $property->id,
                ]),
            ]);

            if ($coupon) {
                $coupon->increment('times_used');
            }

            $user->increment('total_bookings_count');
            $user->increment('loyalty_points', 100);

            UserNotification::create([
                'id' => Str::uuid()->toString(),
                'user_id' => $user->id,
                'title' => 'تم استلام طلب حجزك ⏳',
                'body' => "تم استلام طلب حجزك في {$property->name_ar} برقم المرجع: {$referenceCode}",
                'target_route' => "/bookings/{$booking->id}",
                'icon' => 'Clock',
                'is_read' => false,
            ]);

            return $booking;
        });

        dispatch(new SendPushNotification(
            $user->id,
            'تم استلام طلب حجزك ⏳',
            "تم استلام طلب حجزك في {$booking->property_name_ar} برقم المرجع: {$booking->reference_code}",
            ['booking_id' => $booking->id, 'reference_code' => $booking->reference_code]
        ));

        event(new BookingCreated($booking));

        return $booking->load(['property', 'room', 'guest']);
    }

    public function getMyBookings(string $userId, ?string $status = null): Collection
    {
        $query = Booking::where('guest_id', $userId)
            ->with(['property', 'room']);

        if ($status === 'upcoming') {
            $query->whereIn('status', ['pending', 'confirmed', 'checked_in'])
                ->whereDate('check_out_date', '>=', Carbon::today()->toDateString());
        } elseif ($status === 'past') {
            $query->where(function ($q) {
                $q->whereIn('status', ['completed', 'cancelled', 'refunded'])
                    ->orWhereDate('check_out_date', '<', Carbon::today()->toDateString());
            });
        } elseif ($status) {
            $query->where('status', $status);
        }

        return $query->orderBy('created_at', 'desc')->get();
    }

    public function getById(string $id): Booking
    {
        return Booking::with(['property', 'room', 'guest'])->findOrFail($id);
    }

    public function cancel(User $user, string $bookingId): Booking
    {
        $booking = Booking::findOrFail($bookingId);

        if ($booking->guest_id !== $user->id && !$user->hasRole('admin')) {
            throw new \Exception('غير مصرح لك بإلغاء هذا الحجز.');
        }

        $statusStr = $booking->status instanceof \BackedEnum ? $booking->status->value : (string) $booking->status;

        if (in_array($statusStr, ['checked_in', 'completed', 'cancelled', 'refunded'], true)) {
            throw new \Exception('لا يمكن إلغاء هذا الحجز في حالته الحالية.');
        }

        $booking->update(['status' => 'cancelled']);

        UserNotification::create([
            'id' => Str::uuid()->toString(),
            'user_id' => $booking->guest_id,
            'title' => 'إلغاء الحجز',
            'body' => "تم إلغاء حجزك رقم المرجع: {$booking->reference_code}",
            'target_route' => "/bookings/{$booking->id}",
            'icon' => 'XCircle',
            'is_read' => false,
        ]);

        dispatch(new SendPushNotification(
            $booking->guest_id,
            'إلغاء الحجز',
            "تم إلغاء حجزك رقم المرجع: {$booking->reference_code}",
            ['booking_id' => $booking->id, 'reference_code' => $booking->reference_code]
        ));

        event(new BookingCancelled($booking));

        return $booking->fresh(['property', 'room', 'guest']);
    }

    public function getAll(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = Booking::with(['property', 'room', 'guest']);

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['property_id'])) {
            $query->where('property_id', $filters['property_id']);
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate('check_in_date', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate('check_out_date', '<=', $filters['date_to']);
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $operator = DB::connection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
            $query->where(function ($q) use ($search, $operator) {
                $q->where('reference_code', $operator, "%{$search}%")
                  ->orWhere('guest_name', $operator, "%{$search}%")
                  ->orWhere('guest_phone', $operator, "%{$search}%")
                  ->orWhere('property_name_ar', $operator, "%{$search}%");
            });
        }

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    public function updateStatus(string $bookingId, string $status): Booking
    {
        $booking = Booking::findOrFail($bookingId);
        $oldStatus = $booking->status instanceof \BackedEnum ? $booking->status->value : (string) $booking->status;

        $booking->update(['status' => $status]);

        $messages = [
            'confirmed' => 'تم تأكيد حجزك بنجاح! 🎉',
            'checked_in' => 'تم تسجيل وصولك بنجاح! مرحباً بك 🏨',
            'completed' => 'شكراً لإقامتك معنا! نتمنى لك تجربة رائعة ⭐',
            'cancelled' => 'تم إلغاء حجزك. نأسف لذلك 😔',
            'refunded' => 'تم استرداد المبلغ بنجاح 💰',
        ];

        if (isset($messages[$status]) && $booking->guest_id) {
            UserNotification::create([
                'id' => Str::uuid()->toString(),
                'user_id' => $booking->guest_id,
                'title' => 'تحديث حالة الحجز',
                'body' => $messages[$status],
                'target_route' => "/bookings/{$booking->id}",
                'icon' => 'Bell',
                'is_read' => false,
            ]);

            dispatch(new SendPushNotification(
                $booking->guest_id,
                'تحديث حالة الحجز',
                $messages[$status],
                ['booking_id' => $booking->id, 'status' => $status]
            ));
        }

        event(new BookingStatusChanged($booking, $oldStatus));

        return $booking->fresh(['property', 'room', 'guest']);
    }

    public function update(string $id, array $data): Booking
    {
        $booking = Booking::findOrFail($id);
        $oldStatus = $booking->status instanceof \BackedEnum ? $booking->status->value : (string) $booking->status;
        $newStatus = isset($data['status']) ? (string) $data['status'] : $oldStatus;

        $booking->update($data);

        if (isset($data['status']) && $newStatus !== $oldStatus) {
            return $this->updateStatus($id, $newStatus);
        }

        return $booking->fresh(['property', 'room', 'guest']);
    }

    public function delete(string $id): void
    {
        $booking = Booking::findOrFail($id);
        $booking->delete();
    }
}
