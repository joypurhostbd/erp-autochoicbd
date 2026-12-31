<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Actions;

use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Modules\Accounting\Dtos\UpdateLedgerAccountDto;
use App\Modules\Accounting\Models\LedgerAccount;
use App\Ship\Abstracts\Actions\Action;

class UpdateLedgerAccountAction extends Action
{
    public function __construct(protected AccountingRepositoryInterface $accountingRepository) {}

    public function run(LedgerAccount $account, UpdateLedgerAccountDto $dto): LedgerAccount
    {
        return $this->transaction(function () use ($account, $dto) {
            return $this->accountingRepository->updateAccount($account, $dto->onlyChanged());
        });
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50'],
            'type' => ['nullable', 'string', 'max:50'],
            'balance_type' => ['nullable', 'string', 'in:debit,credit'],
            'account_group_id' => ['nullable', 'integer'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function htmlResponse($account = null)
    {
        return redirect()
            ->route('accounting.accounts.index')
            ->with('success', 'Ledger account updated successfully.');
    }

    public function jsonResponse($account = null, $status = 200)
    {
        return response()->json([
            'message' => 'Ledger account updated successfully.',
            'data' => $account,
        ]);
    }
}
