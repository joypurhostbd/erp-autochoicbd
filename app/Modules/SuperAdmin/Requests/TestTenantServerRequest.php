<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TestTenantServerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'server_deployment_mode' => ['required', 'string', 'in:remote_ssh,local_vhost'],
            'ssh_host' => ['required_if:server_deployment_mode,remote_ssh', 'nullable', 'string', 'max:255'],
            'ssh_port' => ['nullable', 'numeric', 'between:1,65535'],
            'ssh_username' => ['required_if:server_deployment_mode,remote_ssh', 'nullable', 'string', 'max:255'],
            'ssh_auth_type' => ['nullable', 'string', 'in:key,password'],
            'ssh_credential' => ['nullable', 'string'],
            'remote_app_path' => ['nullable', 'string', 'max:500'],
        ];
    }
}
