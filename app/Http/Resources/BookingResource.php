<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $statusVal = $this->status instanceof \BackedEnum ? $this->status->value : $this->status;
        $payStatusVal = $this->payment_status instanceof \BackedEnum ? $this->payment_status->value : $this->payment_status;
        $payMethodVal = $this->payment_method instanceof \BackedEnum ? $this->payment_method->value : $this->payment_method;

        return [
            'id' => $this->id,
            'reference_code' => $this->reference_code,
            'referenceCode' => $this->reference_code,
            'property_id' => $this->property_id,
            'propertyId' => $this->property_id,
            'property_name_ar' => $this->property_name_ar,
            'propertyNameAr' => $this->property_name_ar,
            'property_name' => $this->property_name_ar,
            'propertyName' => $this->property_name_ar,
            'property_name_en' => $this->property_name_en,
            'propertyNameEn' => $this->property_name_en,
            'property_category' => $this->property_category,
            'propertyCategory' => $this->property_category,
            'room_id' => $this->room_id,
            'roomId' => $this->room_id,
            'room_name_ar' => $this->room_name_ar,
            'roomNameAr' => $this->room_name_ar,
            'room_name' => $this->room_name_ar,
            'roomName' => $this->room_name_ar,
            'guest_id' => $this->guest_id,
            'guestId' => $this->guest_id,
            'guest_name' => $this->guest_name,
            'guestName' => $this->guest_name,
            'guest_phone' => $this->guest_phone,
            'guestPhone' => $this->guest_phone,
            'check_in_date' => $this->check_in_date ? (is_string($this->check_in_date) ? $this->check_in_date : $this->check_in_date->format('Y-m-d')) : null,
            'checkInDate' => $this->check_in_date ? (is_string($this->check_in_date) ? $this->check_in_date : $this->check_in_date->format('Y-m-d')) : null,
            'check_in' => $this->check_in_date ? (is_string($this->check_in_date) ? $this->check_in_date : $this->check_in_date->format('Y-m-d')) : null,
            'checkIn' => $this->check_in_date ? (is_string($this->check_in_date) ? $this->check_in_date : $this->check_in_date->format('Y-m-d')) : null,
            'check_out_date' => $this->check_out_date ? (is_string($this->check_out_date) ? $this->check_out_date : $this->check_out_date->format('Y-m-d')) : null,
            'checkOutDate' => $this->check_out_date ? (is_string($this->check_out_date) ? $this->check_out_date : $this->check_out_date->format('Y-m-d')) : null,
            'check_out' => $this->check_out_date ? (is_string($this->check_out_date) ? $this->check_out_date : $this->check_out_date->format('Y-m-d')) : null,
            'checkOut' => $this->check_out_date ? (is_string($this->check_out_date) ? $this->check_out_date : $this->check_out_date->format('Y-m-d')) : null,
            'number_of_nights' => (int) ($this->number_of_nights ?? 1),
            'numberOfNights' => (int) ($this->number_of_nights ?? 1),
            'guests_count' => (int) ($this->guests_count ?? 1),
            'guestsCount' => (int) ($this->guests_count ?? 1),
            'guests' => (int) ($this->guests_count ?? 1),
            'children_count' => (int) ($this->children_count ?? 0),
            'childrenCount' => (int) ($this->children_count ?? 0),
            'children' => (int) ($this->children_count ?? 0),
            'total_price' => (float) ($this->total_price ?? 0),
            'totalPrice' => (float) ($this->total_price ?? 0),
            'tax_amount' => (float) ($this->tax_amount ?? 0),
            'taxAmount' => (float) ($this->tax_amount ?? 0),
            'discount_amount' => (float) ($this->discount_amount ?? 0),
            'discountAmount' => (float) ($this->discount_amount ?? 0),
            'promo_code' => $this->promo_code,
            'promoCode' => $this->promo_code,
            'coupon_code' => $this->promo_code,
            'couponCode' => $this->promo_code,
            'payment_method' => $payMethodVal,
            'paymentMethod' => $payMethodVal,
            'payment_status' => $payStatusVal,
            'paymentStatus' => $payStatusVal,
            'status' => $statusVal,
            'special_requests' => $this->special_requests,
            'specialRequests' => $this->special_requests,
            'cancellation_deadline' => $this->cancellation_deadline?->toISOString(),
            'cancellationDeadline' => $this->cancellation_deadline?->toISOString(),
            'qr_code_data' => $this->qr_code_data,
            'qrCodeData' => $this->qr_code_data,
            'currency' => 'SAR',
            'created_at' => $this->created_at?->toISOString(),
            'createdAt' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'property' => $this->whenLoaded('property', function () {
                return [
                    'id' => $this->property->id,
                    'name_ar' => $this->property->name_ar,
                    'name' => $this->property->name_ar,
                    'name_en' => $this->property->name_en,
                    'image_url' => !empty($this->property->image_urls) ? $this->property->image_urls[0] : null,
                    'image_urls' => $this->property->image_urls ?? [],
                ];
            }),
            'room' => $this->whenLoaded('room', function () {
                return [
                    'id' => $this->room->id,
                    'name_ar' => $this->room->name_ar,
                    'name' => $this->room->name_ar,
                    'name_en' => $this->room->name_en,
                ];
            }),
            'guest' => new UserResource($this->whenLoaded('guest')),
        ];
    }
}
