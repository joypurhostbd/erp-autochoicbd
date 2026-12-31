<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Dtos\DepositWalletDto;
use App\Modules\Partner\Enums\WalletTransactionDirection;
use App\Modules\Partner\Enums\WalletTransactionType;
use App\Modules\Partner\Exceptions\BillingAccountInactiveException;
use App\Modules\Partner\Exceptions\InvalidWalletOperationException;
use App\Modules\Partner\Models\PartnerBillingAccount;
use App\Modules\Partner\Models\PartnerWalletTransaction;
use App\Modules\Partner\Services\PartnerTelemetryService;
use App\Ship\Abstracts\Actions\Action;

/**
 * Deposits prepaid wholesale balance into a Partner Billing Account.
 *
 * Concurrency-safe via pessimistic row locking and idempotent via idempotency keys.
 */
class DepositWalletAction extends Action
{
    public function rules(): array
    {
        return [
            'partner_id' => 'required|integer',
            'amount' => 'required|numeric|gt:0',
            'idempotency_key' => 'nullable|string|max:128',
            'description' => 'nullable|string|max:255',
            'reference_type' => 'nullable|string|max:100',
            'reference_id' => 'nullable|string|max:64',
            'created_by' => 'nullable|integer',
        ];
    }

    public function run(DepositWalletDto $dto): PartnerWalletTransaction
    {
        if ($dto->amount <= 0.0) {
            throw InvalidWalletOperationException::invalidAmount($dto->amount);
        }

        return $this->transaction(function () use ($dto) {
            // 1. Idempotency assertion
            if (! empty($dto->idempotency_key)) {
                $existingTx = PartnerWalletTransaction::where('partner_id', $dto->partner_id)
                    ->where('idempotency_key', $dto->idempotency_key)
                    ->first();

                if ($existingTx !== null) {
                    return $existingTx;
                }
            }

            // 2. Pessimistic lock on billing account
            /** @var PartnerBillingAccount $account */
            $account = PartnerBillingAccount::where('partner_id', $dto->partner_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $account->isOperable()) {
                throw BillingAccountInactiveException::forPartner($dto->partner_id, $account->status);
            }

            // 3. Compute balances
            $balanceBefore = (float) $account->cached_balance;
            $balanceAfter = round($balanceBefore + $dto->amount, 2);

            // 4. Update cached balance
            $account->update(['cached_balance' => $balanceAfter]);

            // 5. Generate unique transaction number and record immutable ledger entry
            $transactionNumber = $account->generateTransactionNumber('DEP');

            $tx = PartnerWalletTransaction::create([
                'partner_id' => $dto->partner_id,
                'billing_account_id' => $account->id,
                'transaction_number' => $transactionNumber,
                'idempotency_key' => $dto->idempotency_key,
                'type' => WalletTransactionType::DEPOSIT,
                'direction' => WalletTransactionDirection::CREDIT,
                'amount' => $dto->amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'reference_type' => $dto->reference_type,
                'reference_id' => $dto->reference_id,
                'description' => $dto->description ?? 'Prepaid wholesale wallet deposit',
                'created_by' => $dto->created_by,
                'metadata' => $dto->metadata,
                'created_at' => now(),
            ]);

            app(PartnerTelemetryService::class)->bustTelemetryCache($dto->partner_id);

            return $tx;
        });
    }
}
