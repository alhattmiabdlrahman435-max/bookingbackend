<?php

declare(strict_types=1);

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;

class CompleteProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:255'],
            'age' => ['required_without:date_of_birth', 'nullable', 'integer', 'min:12', 'max:120'],
            'marital_status' => ['nullable', 'string', 'max:50'],
            'date_of_birth' => ['required_without:age', 'nullable', 'date'],
            'national_id' => ['nullable', 'string', 'max:50'],
        ];
    }
}
