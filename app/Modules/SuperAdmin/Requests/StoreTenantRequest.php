<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Requests;

use App\Support\TenantDomain;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('domain')) {
            $this->merge([
                'domain' => TenantDomain::normalizeForStorage((string) $this->input('domain')),
            ]);
        }

        // If dedicated server is not enabled, explicitly purge server configuration fields
        if (! $this->boolean('use_dedicated_server')) {
            $this->merge([
                'use_dedicated_server' => false,
                'bundle_with_dedicated_db' => false,
                'server_deployment_mode' => null,
                'ssh_host' => null,
                'ssh_port' => null,
                'ssh_username' => null,
                'ssh_auth_type' => null,
                'ssh_credential' => null,
                'remote_app_path' => null,
                'git_repository_url' => null,
                'git_branch' => null,
                'auto_configure_vhost' => false,
            ]);
        }

        // Handle bundled dedicated DB or uncheck custom DB purging
        if ($this->boolean('use_dedicated_server') && $this->boolean('bundle_with_dedicated_db')) {
            $updates = [
                'use_custom_db' => true,
            ];
            if (! $this->filled('db_host') && $this->filled('ssh_host')) {
                $updates['db_host'] = $this->input('ssh_host');
            }
            if (! $this->filled('db_port')) {
                $updates['db_port'] = 5432;
            }
            if (! $this->filled('db_name') && $this->filled('id')) {
                $updates['db_name'] = 'tenant_'.$this->input('id');
            }
            if (! $this->filled('db_username')) {
                $updates['db_username'] = 'postgres';
            }
            $this->merge($updates);
        } elseif (! $this->boolean('use_custom_db')) {
            $this->merge([
                'use_custom_db' => false,
                'db_host' => null,
                'db_port' => null,
                'db_name' => null,
                'db_username' => null,
                'db_password' => null,
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'account_type' => ['nullable', 'string', 'in:new,existing'],
            'existing_user_id' => ['required_if:account_type,existing', 'nullable', 'exists:central.users,id'],
            'id' => ['required', 'string', 'max:255', 'unique:central.tenants,id'],
            'domain' => ['required', 'string', 'max:255', 'unique:central.domains,domain'],
            'admin_name' => ['required_if:account_type,new', 'nullable', 'string', 'max:255'],
            'admin_email' => ['required_if:account_type,new', 'nullable', 'email', 'max:255'],
            'admin_password' => ['required_if:account_type,new', 'nullable', 'string', 'min:8', 'confirmed'],
            'plan' => ['nullable', 'string', 'exists:central.plans,slug'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:255'],
            'trial_ends_at' => ['nullable', 'date'],
            'subscription_ends_at' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
            'is_suspended' => ['nullable', 'boolean'],
            'suspension_reason' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'resource_limits' => ['nullable', 'array'],
            'resource_limits.user_limit' => ['nullable', 'integer', 'min:0'],
            'resource_limits.product_limit' => ['nullable', 'integer', 'min:0'],
            'resource_limits.outlet_limit' => ['nullable', 'integer', 'min:0'],
            'resource_limits.order_limit' => ['nullable', 'integer', 'min:0'],
            'resource_limits.storage_limit' => ['nullable', 'integer', 'min:0'],
            'invoice_id' => ['nullable', 'exists:central.invoices,id'],
            'use_custom_db' => ['nullable', 'boolean'],
            'db_host' => [
                Rule::requiredIf(fn () => $this->boolean('use_custom_db')),
                'nullable',
                'string',
                'max:255',
            ],
            'db_port' => [
                Rule::requiredIf(fn () => $this->boolean('use_custom_db')),
                'nullable',
                'numeric',
            ],
            'db_name' => [
                Rule::requiredIf(fn () => $this->boolean('use_custom_db')),
                'nullable',
                'string',
                'max:255',
            ],
            'db_username' => [
                Rule::requiredIf(fn () => $this->boolean('use_custom_db')),
                'nullable',
                'string',
                'max:255',
            ],
            'db_password' => ['nullable', 'string', 'max:255'],
            'storage_destination_id' => ['nullable', 'integer', 'exists:central.backup_destinations,id'],
            'use_dedicated_server' => ['nullable', 'boolean'],
            'bundle_with_dedicated_db' => ['nullable', 'boolean'],
            'server_deployment_mode' => [
                Rule::requiredIf(fn () => $this->boolean('use_dedicated_server')),
                'nullable',
                'string',
                'in:remote_ssh,local_vhost',
            ],
            'ssh_host' => [
                Rule::requiredIf(fn () => $this->boolean('use_dedicated_server') && $this->input('server_deployment_mode') === 'remote_ssh'),
                'nullable',
                'string',
                'max:255',
            ],
            'ssh_port' => ['nullable', 'numeric', 'between:1,65535'],
            'ssh_username' => [
                Rule::requiredIf(fn () => $this->boolean('use_dedicated_server') && $this->input('server_deployment_mode') === 'remote_ssh'),
                'nullable',
                'string',
                'max:255',
            ],
            'ssh_auth_type' => ['nullable', 'string', 'in:key,password'],
            'ssh_credential' => ['nullable', 'string'],
            'remote_app_path' => ['nullable', 'string', 'max:500'],
            'git_repository_id' => ['nullable', 'integer', 'exists:central.tenant_git_repositories,id'],
            'git_repository_url' => ['nullable', 'string', 'max:500'],
            'git_branch' => ['nullable', 'string', 'max:255'],
            'auto_configure_vhost' => ['nullable', 'boolean'],
            'deploy_immediately' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'id.required' => 'Tenant Identifier (Slug) is required.',
            'id.unique' => 'This Tenant Identifier is already in use.',
            'domain.required' => 'Tenant Domain is required.',
            'domain.unique' => 'This domain is already mapped to another tenant.',
            'admin_password.min' => 'Admin password must be at least 8 characters.',
            'admin_password.confirmed' => 'Password confirmation does not match.',
            'db_host.required' => 'Database host is required when using a dedicated database.',
            'db_host.required_if' => 'Database host is required when using a dedicated database.',
            'db_port.required' => 'Database port is required when using a dedicated database.',
            'db_port.required_if' => 'Database port is required when using a dedicated database.',
            'db_name.required' => 'Database name is required when using a dedicated database.',
            'db_name.required_if' => 'Database name is required when using a dedicated database.',
            'db_username.required' => 'Database username is required when using a dedicated database.',
            'db_username.required_if' => 'Database username is required when using a dedicated database.',
            'ssh_host.required' => 'SSH Host is required when using a remote dedicated server.',
            'ssh_host.required_if' => 'SSH Host is required when using a remote dedicated server.',
            'ssh_username.required' => 'SSH Username is required when using a remote dedicated server.',
            'ssh_username.required_if' => 'SSH Username is required when using a remote dedicated server.',
        ];
    }
}
