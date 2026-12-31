<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GenerateSshBootstrapCommandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ssh_username' => ['nullable', 'string', 'max:255'],
            'key_type' => ['nullable', 'string', 'in:ed25519,rsa'],
        ];
    }
}
