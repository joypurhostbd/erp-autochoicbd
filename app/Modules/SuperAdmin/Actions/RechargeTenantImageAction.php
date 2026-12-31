<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\SuperAdmin\Models\TenantImageTransaction;
use App\Modules\SuperAdmin\Models\TenantImageWallet;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\DB;

class RechargeTenantImageAction extends Action
{
    /**
     * Atomically credit an image wallet.
     *
     * @return array{success: bool, new_balance: int, message: string}
     */
    public function run(
        string $tenantId,
        int $creditsToAdd,
        float $amount = 0.00,
        ?string $paymentMethod = null,
        ?string $referenceId = null,
        ?string $description = null,
        ?int $createdBy = null,
        ?float $costPerImage = null
    ): array {
        if ($creditsToAdd <= 0) {
            return [
                'success' => false,
                'new_balance' => 0,
                'message' => 'Credits to add must be greater than zero.',
            ];
        }

        return DB::connection('central')->transaction(function () use (
            $tenantId,
            $creditsToAdd,
            $amount,
            $paymentMethod,
            $referenceId,
            $description,
            $createdBy,
            $costPerImage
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
                    ->firstOrFail();
            }

            // Idempotency check: if transaction with this referenceId already exists
            if ($referenceId !== null) {
                $existingTx = TenantImageTransaction::on('central')
                    ->where('tenant_id', $tenantId)
                    ->where('reference_id', $referenceId)
                    ->first();

                if ($existingTx) {
                    return [
                        'success' => true,
                        'new_balance' => $wallet->balance_credits,
                        'message' => "Transaction already processed: {$referenceId}.",
                    ];
                }
            }

            $wallet->balance_credits += $creditsToAdd;
            $wallet->total_credited += $creditsToAdd;
            if ($costPerImage !== null && $costPerImage > 0) {
                $wallet->cost_per_image = $costPerImage;
            }
            $wallet->save();

            TenantImageTransaction::on('central')->create([
                'tenant_id' => $tenantId,
                'type' => 'credit',
                'credits' => $creditsToAdd,
                'balance_after' => $wallet->balance_credits,
                'amount' => $amount,
                'payment_method' => $paymentMethod ?: 'manual',
                'reference_id' => $referenceId,
                'description' => $description ?: "Recharged {$creditsToAdd} image credits",
                'created_by' => $createdBy,
            ]);

            return [
                'success' => true,
                'new_balance' => $wallet->balance_credits,
                'message' => "Successfully added {$creditsToAdd} credits. New balance: {$wallet->balance_credits}.",
            ];
        });
    }
}
