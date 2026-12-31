<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Requests\Git;

use Illuminate\Foundation\Http\FormRequest;

class GitPullRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'remote' => ['nullable', 'string', 'max:100', 'regex:/^(?!-)[a-zA-Z0-9_\.\-]+$/'],
            'branch' => ['nullable', 'string', 'max:100', 'regex:/^(?!-)[a-zA-Z0-9_\.\-\/]+$/'],
            'auto_stash' => ['nullable', 'boolean'],
            'maintenance_mode' => ['nullable', 'boolean'],
            'run_composer' => ['nullable', 'boolean'],
            'run_migrations' => ['nullable', 'boolean'],
            'run_tenant_migrations' => ['nullable', 'boolean'],
            'build_assets' => ['nullable', 'boolean'],
            'optimize_cache' => ['nullable', 'boolean'],
            'restart_queue' => ['nullable', 'boolean'],
        ];
    }
}
