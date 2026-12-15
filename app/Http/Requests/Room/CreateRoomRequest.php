<?php

declare(strict_types=1);

namespace App\Http\Requests\Room;

use Illuminate\Foundation\Http\FormRequest;

class CreateRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name_ar' => ['required_without:name', 'string', 'max:255'],
            'name' => ['sometimes', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'description_ar' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'description_en' => ['nullable', 'string'],
            'price_per_night' => ['required', 'numeric', 'min:0'],
            'max_guests' => ['sometimes', 'integer', 'min:1'],
            'max_children' => ['sometimes', 'integer', 'min:0'],
            'bed_type' => ['nullable', 'string'],
            'room_size_sq_m' => ['nullable', 'numeric'],
            'room_size' => ['nullable', 'numeric'],
            'is_available' => ['sometimes', 'boolean'],
            'remaining_rooms' => ['sometimes', 'integer', 'min:0'],
            'total_rooms' => ['sometimes', 'integer', 'min:1'],
            'booked_rooms' => ['sometimes', 'integer', 'min:0'],
            'is_high_demand' => ['sometimes', 'boolean'],
            'has_free_cancellation' => ['sometimes', 'boolean'],
            'image_urls' => ['sometimes', 'array'],
            'amenities' => ['sometimes', 'array'],
        ];
    }
}
