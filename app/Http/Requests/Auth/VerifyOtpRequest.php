<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class VerifyOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'max:20'],
            'otp' => ['required_without:code', 'nullable', 'string', 'size:6'],
            'code' => ['required_without:otp', 'nullable', 'string', 'size:6'],
            'full_name' => ['nullable', 'string', 'max:255'],
        ];
    }
}
