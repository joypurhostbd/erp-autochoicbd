<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

/**
 * FormRequest for assigning modules to a plan.
 */
class AssignModulesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->is_super_admin
            || (bool) DB::connection('central')
                ->table('users')
                ->where('id', $this->user()->id)
                ->where('is_super_admin', true)
                ->exists();
    }

    public function rules(): array
    {
        return [
            'module_ids' => ['required', 'array', 'min:1'],
            'module_ids.*' => ['integer', 'exists:modules,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'module_ids.required' => 'At least one module must be selected.',
            'module_ids.*.exists' => 'One or more selected modules are invalid.',
        ];
    }
}
