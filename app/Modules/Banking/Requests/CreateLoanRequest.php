<?php

declare(strict_types=1);

namespace App\Modules\Banking\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'lender_name' => 'required|string|max:255',
            'lender_type' => 'required|in:bank,nbfi,personal,investor,other',
            'principal_amount' => 'required|numeric|min:1',
            'interest_rate' => 'required|numeric|min:0|max:100',
            'interest_type' => 'required|in:flat,reducing,fixed',
            'disbursed_date' => 'required|date',
            'repayment_frequency' => 'required|in:monthly,quarterly,yearly,one_time',
            'total_installments' => 'required|integer|min:1|max:360',
            'deposit_type' => 'required|in:cash,bank',
            'deposit_bank_id' => 'required_if:deposit_type,bank|nullable|exists:banks,id',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'notes' => 'nullable|string|max:2000',
        ];
    }
}
