<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLedgerAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermission('accounting.update');
    }

    public function rules(): array
    {
        return [
            'name' => 'sometimes|string|max:255',
            'code' => 'sometimes|string|max:50|unique:ledger_accounts,code,'.($this->route('ledger_account') ?? $this->route('id')),
            'type' => 'sometimes|string|in:asset,liability,equity,revenue,expense',
            'balance_type' => 'sometimes|string|in:debit,credit',
            'account_group_id' => 'nullable|exists:account_groups,id',
            'parent_id' => 'nullable|exists:ledger_accounts,id',
            'description' => 'nullable|string|max:500',
            'is_active' => 'nullable|boolean',
        ];
    }
}
