<?php

declare(strict_types=1);

namespace App\Modules\Settings\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VerifyManagerPinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'pin' => ['required', 'string', 'min:4', 'max:8'],
            'action_type' => ['nullable', 'string', 'max:50'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'pin.required' => 'PIN is required.',
            'pin.min' => 'PIN must be at least 4 digits.',
            'pin.max' => 'PIN may not be greater than 8 digits.',
        ];
    }
}
