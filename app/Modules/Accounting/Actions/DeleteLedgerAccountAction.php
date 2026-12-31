<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Actions;

use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Modules\Accounting\Models\LedgerAccount;
use App\Ship\Abstracts\Actions\Action;

class DeleteLedgerAccountAction extends Action
{
    public function __construct(
        protected AccountingRepositoryInterface $accountingRepository,
    ) {}

    public function run(LedgerAccount $account): bool
    {
        return $this->transaction(function () use ($account) {
            return $this->accountingRepository->deleteAccount($account);
        });
    }

    public function htmlResponse($data = null)
    {
        return redirect()
            ->route('accounting.accounts.index')
            ->with('success', 'Account deleted successfully.');
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json(['message' => 'Account deleted successfully.']);
    }
}
