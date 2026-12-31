<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Requests;

use App\Modules\Accounting\Dtos\LedgerStatementQueryDto;
use App\Modules\Accounting\Models\LedgerAccount;
use Illuminate\Foundation\Http\FormRequest;

class LedgerStatementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ledger_account_id' => ['nullable', 'integer', 'exists:ledger_accounts,id'],
            'account_id' => ['nullable', 'integer', 'exists:ledger_accounts,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ];
    }

    public function toDto(): LedgerStatementQueryDto
    {
        $accountId = null;
        if ($this->route('ledgerAccount')) {
            $routeParam = $this->route('ledgerAccount');
            $accountId = $routeParam instanceof LedgerAccount ? $routeParam->id : (int) $routeParam;
        } elseif ($this->filled('ledger_account_id')) {
            $accountId = (int) $this->input('ledger_account_id');
        } elseif ($this->filled('account_id')) {
            $accountId = (int) $this->input('account_id');
        }

        return new LedgerStatementQueryDto(
            ledgerAccountId: $accountId ? (int) $accountId : null,
            dateFrom: $this->input('date_from'),
            dateTo: $this->input('date_to'),
        );
    }
}
