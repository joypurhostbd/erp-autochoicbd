<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\SuperAdmin\Models\TenantImageTransaction;
use App\Modules\SuperAdmin\Models\TenantImageWallet;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DeductTenantImageCreditAction extends Action
{
    /**
     * Atomically deduct image credits from a tenant's central wallet.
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
            /** @var TenantImageWallet|null $wallet */
            $wallet = TenantImageWallet::on('central')
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->first();

            if (! $wallet) {
                app(GetTenantImageWalletAction::class)->run($tenantId);
                $wallet = TenantImageWallet::on('central')
                    ->where('tenant_id', $tenantId)
                    ->lockForUpdate()
                    ->first();
            }

            if (! $wallet || $wallet->balance_credits < $creditsToDeduct) {
                Log::warning("DeductTenantImageCreditAction: Insufficient credits for tenant {$tenantId}. Required: {$creditsToDeduct}, Available: ".($wallet?->balance_credits ?? 0));

                return false;
            }

            $wallet->balance_credits = max(0, $wallet->balance_credits - $creditsToDeduct);
            $wallet->total_used += $creditsToDeduct;
            $wallet->save();

            TenantImageTransaction::on('central')->create([
                'tenant_id' => $tenantId,
                'type' => 'debit',
                'credits' => $creditsToDeduct,
                'balance_after' => $wallet->balance_credits,
                'amount' => round($creditsToDeduct * (float) $wallet->cost_per_image, 2),
                'reference_id' => $referenceId,
                'description' => $description ?: 'Image optimization / AI Studio processing',
            ]);

            return true;
        });
    }
}
