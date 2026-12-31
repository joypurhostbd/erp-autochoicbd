<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Requests\Git;

use Illuminate\Foundation\Http\FormRequest;

class GitBranchCreateRequest extends FormRequest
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
            'branch_name' => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z0-9_\.\-\/]+$/'],
            'base_branch' => ['nullable', 'string', 'max:100', 'regex:/^[a-zA-Z0-9_\.\-\/]+$/'],
            'checkout' => ['nullable', 'boolean'],
        ];
    }
}
