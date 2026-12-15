<?php

declare(strict_types=1);

namespace App\Http\Requests\Property;

use Illuminate\Foundation\Http\FormRequest;

class CreatePropertyRequest extends FormRequest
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
            'description_ar' => ['required_without:description', 'string'],
            'description' => ['sometimes', 'string'],
            'description_en' => ['nullable', 'string'],
            'category_id' => ['required', 'string'],
            'city_id' => ['nullable', 'string'],
            'city_name' => ['nullable', 'string'],
            'city' => ['nullable', 'string'],
            'address' => ['required', 'string'],
            'latitude' => ['required', 'numeric'],
            'longitude' => ['required', 'numeric'],
            'base_price' => ['required', 'numeric', 'min:0'],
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
        ];
    }
}
