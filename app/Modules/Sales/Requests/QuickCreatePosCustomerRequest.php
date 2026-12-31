<?php

declare(strict_types=1);

namespace App\Modules\Sales\Requests;

use App\Modules\Crm\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class QuickCreatePosCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('phone')) {
            $this->merge([
                'phone' => Customer::normalizePhoneNumber($this->input('phone')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'max:255'],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('customers')->where(function ($query) {
                    return $query->where('tenant_id', tenant('id'))->whereNull('deleted_at');
                }),
            ],
            'phone' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('customers', 'phone')->where(function ($query) {
                    return $query->where('tenant_id', tenant('id'))->whereNull('deleted_at');
                }),
            ],
            'address' => ['nullable', 'string', 'max:255'],
            'assigned_employee_id' => ['nullable', 'integer', 'exists:employees,id'],
        ];
    }
}
