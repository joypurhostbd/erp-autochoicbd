<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCapitalAmountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'capital_title' => ['required', 'string', 'max:255'],
            'capital_date' => ['required', 'date'],
            'warehouse_id' => ['nullable', 'exists:warehouses,id'],
            'user_id' => ['nullable', 'exists:users,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'deposit_type' => ['required', 'in:cash,bank'],
            'deposit_bank_id' => ['required_if:deposit_type,bank', 'nullable', 'exists:banks,id'],
            'details' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
