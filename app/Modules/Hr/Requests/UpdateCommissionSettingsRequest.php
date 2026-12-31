<?php

declare(strict_types=1);

namespace App\Modules\Hr\Requests;

use App\Modules\Hr\Dtos\CommissionSettingsDto;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCommissionSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        if ($user->is_super_admin || (method_exists($user, 'hasRole') && $user->hasRole('admin'))) {
            return true;
        }

        return method_exists($user, 'hasPermission') && ($user->hasPermission('employees.manage') || $user->hasPermission('settings.manage'));
    }

    public function rules(): array
    {
        return [
            'is_enabled' => ['nullable', 'boolean'],
            'employee_commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'employee_commission_customer_added_amount' => ['nullable', 'numeric', 'min:0'],
            'employee_commission_min_order_amount' => ['nullable', 'numeric', 'min:0'],
            'employee_commission_max_per_order' => ['nullable', 'numeric', 'min:0'],
            'employee_commission_calculation_base' => ['nullable', 'string', 'in:order_total,subtotal,gross_profit'],
            'employee_commission_recipient_mode' => ['nullable', 'string', 'in:assigned_customer_rep,cashier_salesperson,hybrid'],
            'employee_commission_holding_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'employee_commission_rate_retail' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'employee_commission_rate_wholesale' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'employee_commission_rate_vip' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'fixed_products' => ['nullable', 'array'],
            'fixed_products.*.product_id' => ['nullable', 'integer'],
            'fixed_products.*.amount' => ['nullable', 'numeric', 'min:0'],
            'excluded_categories' => ['nullable', 'array'],
            'excluded_categories.*' => ['integer'],
            'employee_commission_hybrid_cashier_share' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'employee_commission_payout_trigger' => ['nullable', 'string', 'in:order_completed,payment_collected'],
            'customer_group_rates' => ['nullable', 'array'],
            'customer_group_rates.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }

    /**
     * Convert validated input into a strongly typed DTO.
     */
    public function toDto(): CommissionSettingsDto
    {
        $validated = $this->validated();

        return new CommissionSettingsDto(
            is_enabled: $this->boolean('is_enabled', true),
            employee_commission_rate: isset($validated['employee_commission_rate']) && $validated['employee_commission_rate'] !== '' ? (float) $validated['employee_commission_rate'] : 0.0,
            employee_commission_customer_added_amount: isset($validated['employee_commission_customer_added_amount']) && $validated['employee_commission_customer_added_amount'] !== '' ? (float) $validated['employee_commission_customer_added_amount'] : 0.0,
            employee_commission_min_order_amount: isset($validated['employee_commission_min_order_amount']) && $validated['employee_commission_min_order_amount'] !== '' ? (float) $validated['employee_commission_min_order_amount'] : 0.0,
            employee_commission_max_per_order: isset($validated['employee_commission_max_per_order']) && $validated['employee_commission_max_per_order'] !== '' ? (float) $validated['employee_commission_max_per_order'] : 0.0,
            employee_commission_calculation_base: (string) ($validated['employee_commission_calculation_base'] ?? 'order_total'),
            employee_commission_recipient_mode: (string) ($validated['employee_commission_recipient_mode'] ?? 'assigned_customer_rep'),
            employee_commission_holding_days: isset($validated['employee_commission_holding_days']) ? (int) $validated['employee_commission_holding_days'] : 0,
            employee_commission_rate_retail: isset($validated['employee_commission_rate_retail']) && $validated['employee_commission_rate_retail'] !== '' ? (float) $validated['employee_commission_rate_retail'] : null,
            employee_commission_rate_wholesale: isset($validated['employee_commission_rate_wholesale']) && $validated['employee_commission_rate_wholesale'] !== '' ? (float) $validated['employee_commission_rate_wholesale'] : null,
            employee_commission_rate_vip: isset($validated['employee_commission_rate_vip']) && $validated['employee_commission_rate_vip'] !== '' ? (float) $validated['employee_commission_rate_vip'] : null,
            fixed_products: (array) ($validated['fixed_products'] ?? []),
            excluded_categories: (array) ($validated['excluded_categories'] ?? []),
            employee_commission_hybrid_cashier_share: isset($validated['employee_commission_hybrid_cashier_share']) && $validated['employee_commission_hybrid_cashier_share'] !== '' ? (float) $validated['employee_commission_hybrid_cashier_share'] : 50.0,
            employee_commission_payout_trigger: (string) ($validated['employee_commission_payout_trigger'] ?? 'order_completed'),
            customer_group_rates: (array) ($validated['customer_group_rates'] ?? []),
        );
    }
}
