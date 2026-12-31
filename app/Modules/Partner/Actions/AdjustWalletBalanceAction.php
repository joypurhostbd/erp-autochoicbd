<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Dtos\AdjustWalletBalanceDto;
use App\Modules\Partner\Enums\WalletTransactionDirection;
use App\Modules\Partner\Enums\WalletTransactionType;
use App\Modules\Partner\Exceptions\BillingAccountInactiveException;
use App\Modules\Partner\Exceptions\InsufficientWalletBalanceException;
use App\Modules\Partner\Exceptions\InvalidWalletOperationException;
use App\Modules\Partner\Models\PartnerBillingAccount;
use App\Modules\Partner\Models\PartnerWalletTransaction;
use App\Modules\Partner\Services\PartnerTelemetryService;
use App\Ship\Abstracts\Actions\Action;

/**
 * Executes audited manual balance adjustments (credit or debit) by Platform SuperAdmin.
 */
class AdjustWalletBalanceAction extends Action
{
    public function rules(): array
    {
        return [
            'partner_id' => 'required|integer',
            'amount' => 'required|numeric|gt:0',
            'reason' => 'required|string|max:255',
            'idempotency_key' => 'nullable|string|max:128',
            'created_by' => 'nullable|integer',
        ];
    }

    public function run(AdjustWalletBalanceDto $dto): PartnerWalletTransaction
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

            $balanceBefore = (float) $account->cached_balance;

            // 3. Compute balance based on direction
            if ($dto->direction === WalletTransactionDirection::DEBIT) {
                if (! $account->hasAvailableBalance($dto->amount)) {
                    throw InsufficientWalletBalanceException::forWholesaleDebit(
                        $dto->partner_id,
                        $dto->amount,
                        $account->getEffectiveBalance(),
                        $account->currency
                    );
                }
                $balanceAfter = round($balanceBefore - $dto->amount, 2);
            } else {
                $balanceAfter = round($balanceBefore + $dto->amount, 2);
            }

            // 4. Update cached balance
            $account->update(['cached_balance' => $balanceAfter]);

            // 5. Record immutable adjustment transaction
            $transactionNumber = $account->generateTransactionNumber('ADJ');

            $tx = PartnerWalletTransaction::create([
                'partner_id' => $dto->partner_id,
                'billing_account_id' => $account->id,
                'transaction_number' => $transactionNumber,
                'idempotency_key' => $dto->idempotency_key,
                'type' => WalletTransactionType::MANUAL_ADJUSTMENT,
                'direction' => $dto->direction,
                'amount' => $dto->amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'reference_type' => 'manual_adjustment',
                'reference_id' => null,
                'description' => $dto->reason,
                'created_by' => $dto->created_by,
                'metadata' => $dto->metadata,
                'created_at' => now(),
            ]);

            app(PartnerTelemetryService::class)->bustTelemetryCache($dto->partner_id);

            return $tx;
        });
    }
}
