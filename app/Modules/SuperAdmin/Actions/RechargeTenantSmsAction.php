<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\SuperAdmin\Models\TenantSmsTransaction;
use App\Modules\SuperAdmin\Models\TenantSmsWallet;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RechargeTenantSmsAction extends Action
{
    /**
     * Atomically credit SMS credits to a tenant's central wallet.
     */
    public function run(
        string $tenantId,
        int $credits,
        float $amount = 0.0,
        string $paymentMethod = 'manual',
        ?string $referenceId = null,
        ?string $description = null,
        ?int $createdBy = null,
        ?float $costPerSms = null
    ): TenantSmsWallet {
        return DB::connection('central')->transaction(function () use (
            $tenantId,
            $credits,
            $amount,
            $paymentMethod,
            $referenceId,
            $description,
            $createdBy,
            $costPerSms
        ) {
            /** @var TenantSmsWallet $wallet */
            $wallet = TenantSmsWallet::on('central')
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->first();

            if (! $wallet) {
                $wallet = TenantSmsWallet::on('central')->create([
                    'tenant_id' => $tenantId,
                    'balance_credits' => 0,
                    'total_credited' => 0,
                    'total_used' => 0,
                    'cost_per_sms' => ($costPerSms !== null && $costPerSms > 0) ? $costPerSms : 0.40,
                ]);
                $wallet = TenantSmsWallet::on('central')
                    ->where('tenant_id', $tenantId)
                    ->lockForUpdate()
                    ->first();
            }

            $wallet->balance_credits = max(0, $wallet->balance_credits + $credits);
            $wallet->total_credited = max(0, $wallet->total_credited + $credits);
            if ($costPerSms !== null && $costPerSms > 0) {
                $wallet->cost_per_sms = $costPerSms;
            }
            $wallet->save();

            TenantSmsTransaction::on('central')->create([
                'tenant_id' => $tenantId,
                'type' => 'credit',
                'credits' => $credits,
                'balance_after' => $wallet->balance_credits,
                'amount' => $amount,
                'payment_method' => $paymentMethod,
                'reference_id' => $referenceId,
                'description' => $description ?: "SMS Recharge: +{$credits} credits",
                'created_by' => $createdBy,
            ]);

            Log::info("RechargeTenantSmsAction: Credited {$credits} SMS to tenant {$tenantId}. New balance: {$wallet->balance_credits}");

            return $wallet;
        });
    }
}
