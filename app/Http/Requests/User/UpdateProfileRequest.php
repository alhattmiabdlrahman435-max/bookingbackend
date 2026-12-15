<?php

declare(strict_types=1);

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->user()?->id;

        return [
            'full_name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId, 'id')],
            'phone' => ['sometimes', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($userId, 'id')],
            'avatar_url' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'age' => ['sometimes', 'nullable', 'integer', 'min:12', 'max:120'],
            'date_of_birth' => ['sometimes', 'nullable', 'date'],
            'national_id' => ['sometimes', 'nullable', 'string', 'max:50'],
            'marital_status' => ['sometimes', 'nullable', 'string', 'max:50'],
            'preferred_language' => ['sometimes', 'string', 'in:ar,en'],
            'preferred_currency' => ['sometimes', 'string', 'max:10'],
        ];
    }
}
