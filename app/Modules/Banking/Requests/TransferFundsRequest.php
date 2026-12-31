<?php

declare(strict_types=1);

namespace App\Modules\Banking\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransferFundsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermission('accounting.post');
    }

    public function rules(): array
    {
        return [
            'from_bank_id' => 'required|exists:banks,id|different:to_bank_id',
            'to_bank_id' => 'required|exists:banks,id',
            'amount' => 'required|numeric|min:0.01',
            'transfer_date' => 'required|date',
            'reference_number' => 'nullable|string|max:100',
            'note' => 'nullable|string',
        ];
    }
}
