<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Dtos\DebitWholesaleRenewalDto;
use App\Modules\Partner\Enums\WalletTransactionDirection;
use App\Modules\Partner\Enums\WalletTransactionType;
use App\Modules\Partner\Exceptions\BillingAccountInactiveException;
use App\Modules\Partner\Exceptions\InsufficientWalletBalanceException;
use App\Modules\Partner\Exceptions\InvalidWalletOperationException;
use App\Modules\Partner\Models\PartnerBillingAccount;
use App\Modules\Partner\Models\PartnerWalletTransaction;
use App\Ship\Abstracts\Actions\Action;

/**
 * Debits wholesale subscription renewal fees from a Partner Billing Account.
 */
class DebitWholesaleRenewalAction extends Action
{
    public function rules(): array
    {
        return [
            'partner_id' => 'required|integer',
            'tenant_id' => 'required|string|max:64',
            'amount' => 'required|numeric|gt:0',
            'idempotency_key' => 'nullable|string|max:128',
            'description' => 'nullable|string|max:255',
        ];
    }

    public function run(DebitWholesaleRenewalDto $dto): PartnerWalletTransaction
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

            // 3. Verify available balance
            if (! $account->hasAvailableBalance($dto->amount)) {
                throw InsufficientWalletBalanceException::forWholesaleDebit(
                    $dto->partner_id,
                    $dto->amount,
                    $account->getEffectiveBalance(),
                    $account->currency
                );
            }

            // 4. Compute balance states
            $balanceBefore = (float) $account->cached_balance;
            $balanceAfter = round($balanceBefore - $dto->amount, 2);

            // 5. Update cached balance
            $account->update(['cached_balance' => $balanceAfter]);

            // 6. Record immutable renewal debit ledger entry
            $transactionNumber = $account->generateTransactionNumber('RNW');

            return PartnerWalletTransaction::create([
                'partner_id' => $dto->partner_id,
                'billing_account_id' => $account->id,
                'transaction_number' => $transactionNumber,
                'idempotency_key' => $dto->idempotency_key,
                'type' => WalletTransactionType::RENEWAL_DEBIT,
                'direction' => WalletTransactionDirection::DEBIT,
                'amount' => $dto->amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'reference_type' => 'tenant',
                'reference_id' => $dto->tenant_id,
                'description' => $dto->description ?? sprintf('Wholesale renewal debit for tenant [%s]', $dto->tenant_id),
                'created_by' => null,
                'metadata' => $dto->metadata,
                'created_at' => now(),
            ]);
        });
    }
}
