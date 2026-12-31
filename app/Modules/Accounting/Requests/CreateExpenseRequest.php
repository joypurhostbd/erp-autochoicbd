<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermission('accounting.post');
    }

    public function rules(): array
    {
        return [
            'category_id' => 'required|exists:expense_categories,id',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'expense_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'title' => 'required|string|max:255',
            'payment_method' => 'required|string|in:cash,bank,mobile_banking',
            'bank_id' => 'nullable|exists:banks,id',
            'reference_number' => 'nullable|string|max:100',
            'note' => 'nullable|string',
        ];
    }
}
