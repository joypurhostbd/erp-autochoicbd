<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Requests\Git;

use Illuminate\Foundation\Http\FormRequest;

class ConnectGitRepositoryRequest extends FormRequest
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
            'remote_url' => [
                'required',
                'string',
                'max:255',
                'regex:/^(https?:\/\/[a-zA-Z0-9_\-\.]+(:[0-9]+)?\/[a-zA-Z0-9_\-\.\/]+(\.git)?|git@[a-zA-Z0-9_\-\.]+:([a-zA-Z0-9_\-\.\/]+)(\.git)?)$/',
            ],
            'default_branch' => ['nullable', 'string', 'max:100', 'regex:/^(?!-)[a-zA-Z0-9_\.\-\/]+$/'],
            'github_token' => ['nullable', 'string', 'max:255', 'regex:/^[^\s\r\n\0]+$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'remote_url.regex' => 'The repository URL must be a valid HTTPS (https://github.com/org/repo.git) or SSH (git@github.com:org/repo.git) address.',
        ];
    }
}
