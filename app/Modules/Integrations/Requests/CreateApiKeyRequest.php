<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateApiKeyRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        return $user->hasRole('Super Admin') ||
               $user->hasPermission('integrations.manage') ||
               $user->hasPermission('integrations.apikeys');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
        ];
    }
}
