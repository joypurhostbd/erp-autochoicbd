<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreModuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'parent_id' => ['nullable', 'integer', 'exists:central.modules,id'],
            'name' => ['required', 'string', 'max:255', 'unique:central.modules,name'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:central.modules,slug'],
            'icon' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'category' => ['nullable', 'string', 'max:255'],
            'is_core' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer'],
            'actions_input' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Module name is required.',
            'name.unique' => 'A module with this name already exists.',
            'slug.unique' => 'A module with this slug already exists.',
            'parent_id.exists' => 'Selected parent module does not exist.',
        ];
    }
}
