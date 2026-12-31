<?php

declare(strict_types=1);

namespace App\Modules\Banking\Actions;

use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\Banking\Contracts\BankingRepositoryInterface;
use App\Modules\Banking\Dtos\UpdateBankDto;
use App\Modules\Banking\Models\Bank;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Route;

class UpdateBankAction extends Action
{
    public function __construct(
        protected BankingRepositoryInterface $bankingRepository,
    ) {}

    public function run(Bank $bank, UpdateBankDto $dto): Bank
    {
        return $this->transaction(function () use ($bank, $dto) {
            $updatedBank = $this->bankingRepository->updateBank($bank, $dto->onlyChanged());

            if ($updatedBank->ledger_account_id) {
                $acc = LedgerAccount::find($updatedBank->ledger_account_id);
                if ($acc) {
                    $accName = $updatedBank->name.($updatedBank->account_number ? ' ('.$updatedBank->account_number.')' : '');
                    $acc->updateQuietly(['name' => $accName]);
                }
            }

            return $updatedBank;
        });
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50'],
            'branch_name' => ['nullable', 'string', 'max:255'],
            'account_number' => ['nullable', 'string', 'max:100'],
            'account_holder_name' => ['nullable', 'string', 'max:255'],
            'opening_balance' => ['nullable', 'numeric'],
            'notes' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function htmlResponse($bank = null)
    {
        $routeName = Route::has('banks.index') ? 'banks.index' : 'banking.banks.index';

        return redirect()
            ->route($routeName)
            ->with('success', 'Bank account updated successfully.');
    }

    public function jsonResponse($bank = null, $status = 200)
    {
        return response()->json([
            'message' => 'Bank account updated successfully.',
            'data' => $bank,
        ]);
    }
}
