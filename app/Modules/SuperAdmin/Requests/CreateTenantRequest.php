<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

/**
 * FormRequest for creating a new tenant.
 *
 * Validates all required and optional fields for tenant provisioning
 * including organization, domain, plan, trial, and resource limits.
 */
class CreateTenantRequest extends FormRequest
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
            'organization' => ['required', 'string', 'max:255'],
            'domain' => ['nullable', 'string', 'max:255', 'unique:domains,domain'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'plan' => ['nullable', 'string', 'max:50'],
            'is_active' => ['nullable', 'boolean'],
            'trial_ends_at' => ['nullable', 'date'],
            'subscription_ends_at' => ['nullable', 'date', 'after_or_equal:today'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'admin_name' => ['nullable', 'string', 'max:255'],
            'admin_email' => ['nullable', 'email', 'max:255'],
            'admin_password' => ['nullable', 'string', 'min:8'],
        ];
    }

    public function messages(): array
    {
        return [
            'organization.required' => 'The tenant organization name is required.',
            'domain.unique' => 'This domain is already assigned to another tenant.',
            'admin_password.min' => 'The admin password must be at least 8 characters.',
        ];
    }
}
