<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\SuperAdmin\Models\TenantSmsTransaction;
use App\Modules\SuperAdmin\Models\TenantSmsWallet;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RefundTenantSmsAction extends Action
{
    /**
     * Atomically refund previously reserved SMS credits to a tenant's central wallet.
     *
     * @return bool True if refund was successful, false otherwise
     */
    public function run(
        string $tenantId,
        int $creditsToRefund,
        ?string $referenceId = null,
        ?string $description = null
    ): bool {
        if ($creditsToRefund <= 0) {
            return true;
        }

        return DB::connection('central')->transaction(function () use (
            $tenantId,
            $creditsToRefund,
            $referenceId,
            $description
        ) {
            /** @var TenantSmsWallet|null $wallet */
            $wallet = TenantSmsWallet::on('central')
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->first();

            if (! $wallet) {
                Log::error("RefundTenantSmsAction: Wallet not found for tenant {$tenantId} during refund.");

                return false;
            }

            $wallet->balance_credits += $creditsToRefund;
            $wallet->total_used = max(0, $wallet->total_used - $creditsToRefund);
            $wallet->save();

            TenantSmsTransaction::on('central')->create([
                'tenant_id' => $tenantId,
                'type' => 'refund',
                'credits' => $creditsToRefund,
                'balance_after' => $wallet->balance_credits,
                'amount' => 0.0,
                'payment_method' => 'wallet_refund',
                'reference_id' => $referenceId,
                'description' => $description ?: "SMS Refund: +{$creditsToRefund} credit(s) (Delivery Failed)",
            ]);

            Log::info("RefundTenantSmsAction: Refunded {$creditsToRefund} SMS credit(s) to tenant {$tenantId}. New balance: {$wallet->balance_credits}");

            return true;
        });
    }
}
