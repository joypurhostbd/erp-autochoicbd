<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PostVoucherRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            return true;
        }

        return $user->hasPermission('accounting.post') || $user->hasPermission('accounting.create');
    }

    public function rules(): array
    {
        return [
            'voucher_type' => ['required', 'string', 'in:journal,payment,receipt,contra,opening_balance,debit,credit'],
            'voucher_date' => ['required', 'date'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'narration' => ['nullable', 'string'],
            'payment_mode' => ['nullable', 'string', 'in:cash,bank,cheque,online,other'],
            'bank_account_id' => ['nullable', 'integer', 'exists:ledger_accounts,id'],
            'cash_account_id' => ['nullable', 'integer', 'exists:ledger_accounts,id'],
            'notes' => ['nullable', 'string'],
            'entries' => ['required', 'array', 'min:2'],
            'entries.*.ledger_account_id' => ['required', 'integer', 'exists:ledger_accounts,id'],
            'entries.*.sub_ledger_id' => ['nullable', 'integer', 'exists:sub_ledgers,id'],
            'entries.*.entry_type' => ['required', 'string', 'in:debit,credit'],
            'entries.*.amount' => ['required', 'numeric', 'min:0.01'],
            'entries.*.narration' => ['nullable', 'string'],
            'entries.*.description' => ['nullable', 'string'],
            'entries.*.reference' => ['nullable', 'string'],
            'idempotency_token' => ['nullable', 'string', 'max:255'],
        ];
    }
}
