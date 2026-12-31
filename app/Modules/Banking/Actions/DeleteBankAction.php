<?php

declare(strict_types=1);

namespace App\Modules\Banking\Actions;

use App\Modules\Banking\Contracts\BankingRepositoryInterface;
use App\Modules\Banking\Models\Bank;
use App\Ship\Abstracts\Actions\Action;

class DeleteBankAction extends Action
{
    public function __construct(
        protected BankingRepositoryInterface $bankingRepository,
    ) {}

    public function run(Bank $bank): bool
    {
        return $this->transaction(function () use ($bank) {
            return $this->bankingRepository->deleteBank($bank);
        });
    }

    public function htmlResponse($data = null)
    {
        return redirect()
            ->route('banks.index')
            ->with('success', 'Bank account deleted successfully.');
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json(['message' => 'Bank account deleted successfully.']);
    }
}
