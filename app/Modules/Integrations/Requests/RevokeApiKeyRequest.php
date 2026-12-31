<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Requests;

use App\Modules\Identity\Models\ApiKey;
use Illuminate\Foundation\Http\FormRequest;

class RevokeApiKeyRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        $apiKey = $this->route('apiKey');
        if ($apiKey instanceof ApiKey) {
            if ($apiKey->tenant_id !== tenant('id')) {
                return false;
            }
        }

        return $user->hasRole('Super Admin') ||
               $user->hasPermission('integrations.manage') ||
               $user->hasPermission('integrations.apikeys');
    }

    public function rules(): array
    {
        return [];
    }
}
