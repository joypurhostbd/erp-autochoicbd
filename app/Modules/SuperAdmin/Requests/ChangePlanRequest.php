<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChangePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'plan_slug' => ['required', 'string', 'exists:plans,slug'],
            'billing_period' => ['nullable', 'string', 'in:monthly,yearly'],
            'generate_invoice' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'plan_slug.required' => 'Please select a valid subscription plan.',
            'plan_slug.exists' => 'The selected subscription plan does not exist.',
        ];
    }
}
