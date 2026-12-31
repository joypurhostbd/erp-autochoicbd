<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Actions;

use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Database\Eloquent\Collection;

class ListLedgerAccountsAction extends Action
{
    public function __construct(
        protected AccountingRepositoryInterface $accountingRepository,
    ) {}

    public function run(): Collection
    {
        return $this->accountingRepository->listAccounts(false);
    }

    public function htmlResponse($accounts = null)
    {
        return view('accounting::accounts.index', compact('accounts'));
    }

    public function jsonResponse($accounts = null, $status = 200)
    {
        return response()->json(['data' => $accounts]);
    }
}
