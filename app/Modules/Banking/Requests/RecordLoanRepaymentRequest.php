<?php

declare(strict_types=1);

namespace App\Modules\Banking\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RecordLoanRepaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'loan_installment_id' => 'nullable|exists:loan_installments,id',
            'principal_paid' => 'required|numeric|min:0',
            'interest_paid' => 'required|numeric|min:0',
            'payment_date' => 'required|date',
            'payment_method' => 'required|in:cash,bank',
            'bank_id' => 'required_if:payment_method,bank|nullable|exists:banks,id',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'notes' => 'nullable|string|max:2000',
        ];
    }
}
