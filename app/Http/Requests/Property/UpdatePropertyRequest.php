<?php

declare(strict_types=1);

namespace App\Http\Requests\Property;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name_ar' => ['sometimes', 'string', 'max:255'],
            'name' => ['sometimes', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'description_ar' => ['sometimes', 'string'],
            'description' => ['sometimes', 'string'],
            'description_en' => ['nullable', 'string'],
            'category_id' => ['sometimes', 'string'],
            'city_id' => ['nullable', 'string'],
            'city_name' => ['nullable', 'string'],
            'city' => ['nullable', 'string'],
            'address' => ['sometimes', 'string'],
            'latitude' => ['sometimes', 'numeric'],
            'longitude' => ['sometimes', 'numeric'],
            'base_price' => ['sometimes', 'numeric', 'min:0'],
            'discount_percentage' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'is_halal' => ['sometimes', 'boolean'],
            'is_sustainable' => ['sometimes', 'boolean'],
            'has_free_cancellation' => ['sometimes', 'boolean'],
            'has_breakfast' => ['sometimes', 'boolean'],
            'has_virtual_tour' => ['sometimes', 'boolean'],
            'has_ar_vr_tour' => ['sometimes', 'boolean'],
            'amenities' => ['sometimes', 'array'],
            'image_urls' => ['sometimes', 'array'],
            'owner_id' => ['nullable', 'uuid'],
            'owner_name' => ['nullable', 'string'],
            'specifics' => ['nullable', 'array'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
