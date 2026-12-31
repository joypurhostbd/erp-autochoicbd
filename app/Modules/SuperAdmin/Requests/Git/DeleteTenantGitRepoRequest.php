<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Requests\Git;

use Illuminate\Foundation\Http\FormRequest;

class DeleteTenantGitRepoRequest extends FormRequest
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

        if ($this->has('repository_id') && trim((string) $this->input('repository_id')) === '') {
            $this->merge(['repository_id' => null]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tenant_id' => ['nullable', 'string', 'exists:central.tenants,id'],
            'repository_id' => ['nullable', 'integer', 'exists:central.tenant_git_repositories,id'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if (empty($this->input('tenant_id')) && empty($this->input('repository_id'))) {
                $validator->errors()->add('target', 'Either a tenant ID or repository ID must be specified to delete or disconnect.');
            }
        });
    }
}
