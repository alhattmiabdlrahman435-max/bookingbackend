<?php

declare(strict_types=1);

namespace App\Http\Requests\Support;

use Illuminate\Foundation\Http\FormRequest;

class CreateTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required_without:subject', 'nullable', 'string', 'max:255'],
            'subject' => ['required_without:title', 'nullable', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'in:inquiry,complaint,suggestion,technical,general'],
            'message' => ['required', 'string', 'max:2000'],
        ];
    }
}
