<?php

declare(strict_types=1);

namespace App\Modules\Sales\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ApproveSalesReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('approve', $this->route('return')) ?? false;
    }

    public function rules(): array
    {
        return [
            'approval_notes' => 'nullable|string|max:1000',
            'override_restocking_fee' => 'nullable|numeric|min:0',
        ];
    }
}
