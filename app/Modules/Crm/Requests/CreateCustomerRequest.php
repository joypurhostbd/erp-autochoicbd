<?php

declare(strict_types=1);

namespace App\Modules\Crm\Requests;

use App\Modules\Crm\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermission('customers.create');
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
            'name' => 'required|string|max:255',
            'phone' => [
                'required',
                'string',
                'max:50',
                Rule::unique('customers', 'phone')->where(function ($query) {
                    $q = $query->whereNull('deleted_at');
                    if (tenant('id')) {
                        $q->where('tenant_id', tenant('id'));
                    }

                    return $q;
                }),
            ],
            'email' => [
                'nullable',
                'email',
                'max:100',
                Rule::unique('customers', 'email')->where(function ($query) {
                    $q = $query->whereNull('deleted_at');
                    if (tenant('id')) {
                        $q->where('tenant_id', tenant('id'));
                    }

                    return $q;
                }),
            ],
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:255',
            'zip_code' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:255',
            'business_name' => 'nullable|string|max:255',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|in:male,female,other',
            'assigned_employee_id' => 'nullable|integer',
            'store_credit_balance' => 'nullable|numeric|min:0',
            'initial_due_balance' => 'nullable|numeric|min:0',
            'due_balance' => 'nullable|numeric|min:0',
            'initial_due_note' => 'nullable|string|max:255',
            'opening_balance' => 'nullable|numeric',
            'credit_limit' => 'nullable|numeric|min:0',
            'customer_group' => 'nullable|string|max:255',
            'customer_group_id' => 'nullable|exists:customer_groups,id',
            'notes' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'phone.required' => 'Phone number is required.',
            'phone.unique' => 'A customer with this phone number already exists.',
            'email.unique' => 'A customer with this email already exists.',
        ];
    }
}
