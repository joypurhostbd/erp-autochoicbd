<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Requests\Git;

use Illuminate\Foundation\Http\FormRequest;

class DeployTenantServerRequest extends FormRequest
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
            'tenant_id' => ['required', 'string', 'exists:central.tenants,id'],
        ];
    }
}
