<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LookupServerCredentialsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'ssh_host' => ['required', 'string', 'max:255'],
            'ssh_username' => ['required', 'string', 'max:255'],
        ];
    }
}
