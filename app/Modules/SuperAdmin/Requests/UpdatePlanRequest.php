<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Requests;

use App\Modules\SuperAdmin\Enums\BillingPeriod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $plan = $this->route('plan');
        $planId = is_object($plan) ? $plan->id : (int) $plan;

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('central.plans', 'name')->ignore($planId),
            ],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('central.plans', 'slug')->ignore($planId),
            ],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'yearly_price' => ['nullable', 'numeric', 'min:0'],
            'billing_period' => ['required', 'string', Rule::in(BillingPeriod::values())],
            'trial_days' => ['nullable', 'integer', 'min:0'],
            'max_users' => ['nullable', 'integer', 'min:0'],
            'max_products' => ['nullable', 'integer', 'min:0'],
            'max_warehouses' => ['nullable', 'integer', 'min:0'],
            'max_orders_per_month' => ['nullable', 'integer', 'min:0'],
            'storage_limit_mb' => ['nullable', 'integer', 'min:0'],
            'default_sms_credits' => ['nullable', 'integer', 'min:0'],
            'sms_package_id' => ['nullable', 'integer', 'exists:central.sms_packages,id'],
            'features' => ['nullable', 'array'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer'],
            'modules' => ['nullable', 'array'],
            'modules.*' => ['integer', 'exists:central.modules,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Plan name is required.',
            'name.unique' => 'A plan with this name already exists.',
            'slug.unique' => 'A plan with this slug already exists.',
            'price.required' => 'Plan price is required.',
            'billing_period.required' => 'Billing period is required.',
        ];
    }
}
