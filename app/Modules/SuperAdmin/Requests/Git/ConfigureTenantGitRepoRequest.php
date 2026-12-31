<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Requests\Git;

use Illuminate\Foundation\Http\FormRequest;

class ConfigureTenantGitRepoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('tenant_id') && trim((string) $this->input('tenant_id')) === '') {
            $this->merge(['tenant_id' => null]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tenant_id' => ['nullable', 'string', 'exists:central.tenants,id'],
            'name' => ['nullable', 'string', 'max:255'],
            'git_repository_url' => ['nullable', 'string', 'max:500'],
            'git_branch' => ['nullable', 'string', 'max:100', 'regex:/^[a-zA-Z0-9_\.\-\/]+$/'],
            'seed_baseline' => ['nullable', 'boolean'],
            'generate_deploy_key' => ['nullable', 'boolean'],
            'deploy_key_public' => ['nullable', 'string', 'max:5000'],
            'deploy_key_private' => ['nullable', 'string', 'max:10000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
