<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Dtos\ReleaseWholesaleReservationDto;
use App\Modules\Partner\Enums\WalletTransactionDirection;
use App\Modules\Partner\Enums\WalletTransactionType;
use App\Modules\Partner\Exceptions\InvalidWalletOperationException;
use App\Modules\Partner\Models\PartnerBillingAccount;
use App\Modules\Partner\Models\PartnerWalletTransaction;
use App\Ship\Abstracts\Actions\Action;

/**
 * Releases a wholesale fund reservation back to the Partner Billing Account.
 *
 * Invoked when tenant provisioning fails, restoring the partner's balance
 * and preserving complete auditability.
 */
class ReleaseWholesaleReservationAction extends Action
{
    public function rules(): array
    {
        return [
            'partner_id' => 'required|integer',
            'reservation_transaction_number' => 'required|string|max:64',
            'reason' => 'nullable|string|max:255',
            'idempotency_key' => 'nullable|string|max:128',
        ];
    }

    public function run(ReleaseWholesaleReservationDto $dto): PartnerWalletTransaction
    {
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

            // 2. Find and validate original reservation
            /** @var PartnerWalletTransaction|null $reservation */
            $reservation = PartnerWalletTransaction::where('partner_id', $dto->partner_id)
                ->where('transaction_number', $dto->reservation_transaction_number)
                ->first();

            if ($reservation === null) {
                throw InvalidWalletOperationException::reservationNotFound($dto->reservation_transaction_number);
            }

            if ($reservation->type !== WalletTransactionType::PROVISIONING_RESERVATION) {
                throw InvalidWalletOperationException::notAReservation($dto->reservation_transaction_number);
            }

            // Assert that this reservation has not already been released
            $existingRelease = PartnerWalletTransaction::where('partner_id', $dto->partner_id)
                ->where('type', WalletTransactionType::PROVISIONING_RELEASE)
                ->where('reference_type', 'reservation')
                ->where('reference_id', $reservation->transaction_number)
                ->first();

            if ($existingRelease !== null) {
                return $existingRelease;
            }

            // 3. Pessimistic lock on billing account
            /** @var PartnerBillingAccount $account */
            $account = PartnerBillingAccount::where('partner_id', $dto->partner_id)
                ->lockForUpdate()
                ->firstOrFail();

            // 4. Compute balance restoration
            $releaseAmount = (float) $reservation->amount;
            $balanceBefore = (float) $account->cached_balance;
            $balanceAfter = round($balanceBefore + $releaseAmount, 2);

            // 5. Restore cached balance
            $account->update(['cached_balance' => $balanceAfter]);

            // 6. Generate transaction number and record immutable release entry
            $transactionNumber = $account->generateTransactionNumber('REL');

            $metadata = array_merge($dto->metadata ?? [], [
                'original_reservation' => $reservation->transaction_number,
                'release_reason' => $dto->reason,
            ]);

            return PartnerWalletTransaction::create([
                'partner_id' => $dto->partner_id,
                'billing_account_id' => $account->id,
                'transaction_number' => $transactionNumber,
                'idempotency_key' => $dto->idempotency_key,
                'type' => WalletTransactionType::PROVISIONING_RELEASE,
                'direction' => WalletTransactionDirection::CREDIT,
                'amount' => $releaseAmount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'reference_type' => 'reservation',
                'reference_id' => $reservation->transaction_number,
                'description' => $dto->reason ?? sprintf('Released provisioning reservation [%s]', $reservation->transaction_number),
                'created_by' => null,
                'metadata' => $metadata,
                'created_at' => now(),
            ]);
        });
    }
}
