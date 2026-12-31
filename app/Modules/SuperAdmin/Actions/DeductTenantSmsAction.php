<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\SuperAdmin\Models\TenantSmsTransaction;
use App\Modules\SuperAdmin\Models\TenantSmsWallet;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DeductTenantSmsAction extends Action
{
    /**
     * Atomically deduct SMS credits from a tenant's central wallet.
     *
     * @return bool True if deduction was successful, false if insufficient credits
     */
    public function run(
        string $tenantId,
        int $creditsToDeduct = 1,
        ?string $referenceId = null,
        ?string $description = null
    ): bool {
        if ($creditsToDeduct <= 0) {
            return true;
        }

        return DB::connection('central')->transaction(function () use (
            $tenantId,
            $creditsToDeduct,
            $referenceId,
            $description
        ) {
            /** @var TenantSmsWallet|null $wallet */
            $wallet = TenantSmsWallet::on('central')
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->first();

            if (! $wallet) {
                app(GetTenantSmsWalletAction::class)->run($tenantId);
                $wallet = TenantSmsWallet::on('central')
                    ->where('tenant_id', $tenantId)
                    ->lockForUpdate()
                    ->first();
            }

            if (! $wallet || $wallet->balance_credits < $creditsToDeduct) {
                Log::warning("DeductTenantSmsAction: Insufficient SMS credits for tenant {$tenantId}. Required: {$creditsToDeduct}, Available: ".($wallet?->balance_credits ?? 0));

                return false;
            }

            $wallet->balance_credits = max(0, $wallet->balance_credits - $creditsToDeduct);
            $wallet->total_used += $creditsToDeduct;
            $wallet->save();

            TenantSmsTransaction::on('central')->create([
                'tenant_id' => $tenantId,
                'type' => 'debit',
                'credits' => $creditsToDeduct,
                'balance_after' => $wallet->balance_credits,
                'amount' => 0.0,
                'payment_method' => 'wallet_deduction',
                'reference_id' => $referenceId,
                'description' => $description ?: "SMS Sent: -{$creditsToDeduct} credit(s)",
            ]);

            return true;
        });
    }
}
