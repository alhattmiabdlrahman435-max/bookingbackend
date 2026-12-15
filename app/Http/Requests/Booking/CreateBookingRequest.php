<?php

declare(strict_types=1);

namespace App\Http\Requests\Booking;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $methods = array_column(PaymentMethod::cases(), 'value');

        return [
            'property_id' => ['required', 'uuid', 'exists:properties,id'],
            'room_id' => ['nullable', 'uuid', 'exists:rooms,id'],
            'check_in' => ['required_without:check_in_date', 'nullable', 'date'],
            'check_in_date' => ['required_without:check_in', 'nullable', 'date'],
            'check_out' => ['required_without:check_out_date', 'nullable', 'date', 'after:check_in'],
            'check_out_date' => ['required_without:check_out', 'nullable', 'date', 'after:check_in_date'],
            'guests' => ['sometimes', 'integer', 'min:1', 'max:30'],
            'guests_count' => ['sometimes', 'integer', 'min:1', 'max:30'],
            'children' => ['sometimes', 'integer', 'min:0', 'max:20'],
            'children_count' => ['sometimes', 'integer', 'min:0', 'max:20'],
            'payment_method' => ['required', 'string', Rule::in($methods)],
            'coupon_code' => ['nullable', 'string', 'max:50'],
            'promo_code' => ['nullable', 'string', 'max:50'],
            'guest_name' => ['nullable', 'string', 'max:255'],
            'guest_phone' => ['nullable', 'string', 'max:25'],
            'special_requests' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
