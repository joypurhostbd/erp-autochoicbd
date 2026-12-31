<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

/**
 * FormRequest for updating an existing tenant.
 *
 * All fields are optional (PATCH semantics) but validated when present.
 */
class UpdateTenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->is_super_admin
            || (bool) DB::connection('central')
                ->table('users')
                ->where('id', $this->user()->id)
                ->where('is_super_admin', true)
                ->exists();
    }

    public function rules(): array
    {
        return [
            'plan' => ['nullable', 'string', 'max:50'],
            'is_active' => ['nullable', 'boolean'],
            'is_suspended' => ['nullable', 'boolean'],
            'suspension_reason' => ['nullable', 'string', 'max:255'],
            'trial_ends_at' => ['nullable', 'date'],
            'subscription_ends_at' => ['nullable', 'date'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'resource_limits' => ['nullable', 'array'],
            'resource_limits.user_limit' => ['nullable', 'integer', 'min:0'],
            'resource_limits.product_limit' => ['nullable', 'integer', 'min:0'],
            'resource_limits.outlet_limit' => ['nullable', 'integer', 'min:0'],
            'resource_limits.warehouse_limit' => ['nullable', 'integer', 'min:0'],
            'resource_limits.order_limit' => ['nullable', 'integer', 'min:0'],
            'resource_limits.storage_limit' => ['nullable', 'integer', 'min:0'],
            'admin_name' => ['nullable', 'string', 'max:255'],
            'admin_email' => ['nullable', 'email', 'max:255'],
            'admin_password' => ['nullable', 'string', 'min:8'],
            'admin_password_confirmation' => ['nullable', 'string', 'same:admin_password'],
            'primary_domain' => ['nullable', 'string', 'max:255'],
        ];
    }
}
