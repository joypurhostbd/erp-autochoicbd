<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Dtos\ReconciliationResultDto;
use App\Modules\Partner\Enums\WalletTransactionDirection;
use App\Modules\Partner\Models\PartnerBillingAccount;
use App\Modules\Partner\Models\PartnerWalletTransaction;
use App\Ship\Abstracts\Actions\Action;

/**
 * Reconciles the cached balance of a Partner Billing Account against its
 * complete immutable ledger history, auditing financial integrity.
 */
class ReconcilePartnerWalletAction extends Action
{
    public function rules(): array
    {
        return [
            'partner_id' => 'required|integer',
        ];
    }

    public function run(int $partnerId, bool $autoRepair = false): ReconciliationResultDto
    {
        return $this->transaction(function () use ($partnerId, $autoRepair) {
            /** @var PartnerBillingAccount $account */
            $account = PartnerBillingAccount::where('partner_id', $partnerId)
                ->lockForUpdate()
                ->firstOrFail();

            $totalCredits = (float) PartnerWalletTransaction::where('billing_account_id', $account->id)
                ->where('direction', WalletTransactionDirection::CREDIT->value)
                ->sum('amount');

            $totalDebits = (float) PartnerWalletTransaction::where('billing_account_id', $account->id)
                ->where('direction', WalletTransactionDirection::DEBIT->value)
                ->sum('amount');

            $calculatedBalance = round($totalCredits - $totalDebits, 2);
            $cachedBalance = round((float) $account->cached_balance, 2);
            $drift = round(abs($cachedBalance - $calculatedBalance), 2);
            $isReconciled = ($drift < 0.001);

            $totalTransactions = PartnerWalletTransaction::where('billing_account_id', $account->id)->count();

            if ($autoRepair && ! $isReconciled) {
                $account->update(['cached_balance' => $calculatedBalance]);
                $cachedBalance = $calculatedBalance;
                $drift = 0.00;
                $isReconciled = true;
            }

            return new ReconciliationResultDto(
                partner_id: $partnerId,
                billing_account_id: $account->id,
                cached_balance: $cachedBalance,
                calculated_balance: $calculatedBalance,
                drift_amount: $drift,
                is_reconciled: $isReconciled,
                total_transactions: $totalTransactions,
                total_credits: round($totalCredits, 2),
                total_debits: round($totalDebits, 2),
            );
        });
    }
}
