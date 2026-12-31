<?php

declare(strict_types=1);

namespace App\Modules\Sales\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReceiveSalesReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('receive', $this->route('return')) ?? false;
    }

    public function rules(): array
    {
        return [
            'received_quantity' => 'required|array',
            'received_quantity.*' => 'nullable|numeric|min:0',
        ];
    }
}
