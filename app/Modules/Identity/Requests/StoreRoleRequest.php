<?php

declare(strict_types=1);

namespace App\Modules\Identity\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return self::getRules();
    }

    /**
     * Get validation rules for storing a new role.
     *
     * @return array<string, mixed>
     */
    public static function getRules(): array
    {
        $tenantId = function_exists('tenant') ? tenant('id') : null;

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('roles', 'name')->where(function ($q) use ($tenantId) {
                    return $tenantId ? $q->where('tenant_id', $tenantId) : $q;
                }),
            ],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('roles', 'slug')->where(function ($q) use ($tenantId) {
                    return $tenantId ? $q->where('tenant_id', $tenantId) : $q;
                }),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,id'],
        ];
    }
}
