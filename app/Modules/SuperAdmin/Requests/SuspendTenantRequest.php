<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

/**
 * FormRequest for suspending a tenant.
 */
class SuspendTenantRequest extends FormRequest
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
            'suspension_reason' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'suspension_reason.required' => 'A reason is required when suspending a tenant.',
        ];
    }
}
