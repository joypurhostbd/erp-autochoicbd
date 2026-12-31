<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Actions;

use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Modules\Accounting\Dtos\CreateLedgerAccountDto;
use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\SuperAdmin\Services\ResourceLimitService;
use App\Ship\Abstracts\Actions\Action;
use RuntimeException;

class CreateLedgerAccountAction extends Action
{
    public function __construct(
        protected AccountingRepositoryInterface $accountingRepository,
    ) {}

    public function run(CreateLedgerAccountDto $dto): LedgerAccount
    {
        if (class_exists(ResourceLimitService::class)) {
            $limitError = ResourceLimitService::getLimitError('ledger_accounts');
            if ($limitError) {
                throw new RuntimeException($limitError);
            }
        }

        return $this->transaction(function () use ($dto) {
            $data = $dto->toArray();
            $data['current_balance'] = $dto->opening_balance ?? 0.0;

            return $this->accountingRepository->createAccount($data);
        });
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50'],
            'type' => ['nullable', 'string', 'max:50'],
            'balance_type' => ['nullable', 'string', 'in:debit,credit'],
            'account_group_id' => ['nullable', 'integer'],
            'opening_balance' => ['nullable', 'numeric'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function htmlResponse($account = null)
    {
        return redirect()
            ->route('accounting.accounts.index')
            ->with('success', 'Ledger account created successfully.');
    }

    public function jsonResponse($account = null, $status = 201)
    {
        return response()->json([
            'message' => 'Ledger account created successfully.',
            'data' => $account,
        ], $status);
    }
}
