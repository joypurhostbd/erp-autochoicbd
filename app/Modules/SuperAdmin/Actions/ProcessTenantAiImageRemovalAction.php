<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\Integrations\Services\AiImageBackgroundRemovalService;
use App\Modules\Integrations\Services\Drivers\NullImageRemovalDriver;
use App\Modules\SuperAdmin\Models\TenantImageWallet;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Log;

class ProcessTenantAiImageRemovalAction extends Action
{
    /**
     * Process AI background removal for a tenant, validating credits and deducting atomically on success.
     *
     * @return array{
     *     success: bool,
     *     cutout_binary?: string,
     *     remaining_credits: int,
     *     message: string
     * }
     */
    public function run(
        string $tenantId,
        string $imageBinaryRaw,
        string $format = 'png',
        ?AiImageBackgroundRemovalService $aiService = null,
        ?DeductTenantImageCreditAction $deductAction = null
    ): array {
        if (empty($tenantId)) {
            return [
                'success' => false,
                'remaining_credits' => 0,
                'message' => 'Invalid tenant context provided.',
            ];
        }

        if (empty($imageBinaryRaw)) {
            return [
                'success' => false,
                'remaining_credits' => 0,
                'message' => 'Empty image binary provided.',
            ];
        }

        // 1. Retrieve or auto-initialize tenant wallet
        $wallet = TenantImageWallet::on('central')->where('tenant_id', $tenantId)->first();
        if (! $wallet) {
            app(GetTenantImageWalletAction::class)->run($tenantId);
            $wallet = TenantImageWallet::on('central')->where('tenant_id', $tenantId)->first();
        }

        $balance = (int) ($wallet?->balance_credits ?? 0);
        if ($balance < 1) {
            return [
                'success' => false,
                'remaining_credits' => $balance,
                'message' => 'Insufficient image credits in your Image Wallet. Please recharge to use AI Studio.',
            ];
        }

        // 2. Resolve AI removal service and driver
        $service = $aiService ?? app(AiImageBackgroundRemovalService::class);
        $driver = $service->getDriver();

        if ($driver instanceof NullImageRemovalDriver) {
            return [
                'success' => false,
                'remaining_credits' => $balance,
                'message' => 'Central AI Studio service is currently unconfigured or disabled.',
            ];
        }

        // 3. Execute background removal
        try {
            $cutoutBinary = $service->removeBackground($imageBinaryRaw, $format);

            if (empty($cutoutBinary)) {
                return [
                    'success' => false,
                    'remaining_credits' => $balance,
                    'message' => 'AI background removal service returned empty output.',
                ];
            }

            // 4. Atomically deduct 1 credit upon success
            $deduction = $deductAction ?? app(DeductTenantImageCreditAction::class);
            $deducted = $deduction->run(
                $tenantId,
                1,
                'ai_cutout_'.substr(md5($imageBinaryRaw), 0, 12),
                'AI Studio Background Removal'
            );

            if (! $deducted) {
                return [
                    'success' => false,
                    'remaining_credits' => $balance,
                    'message' => 'Failed to deduct image credit from central wallet.',
                ];
            }

            $updatedWallet = TenantImageWallet::on('central')->where('tenant_id', $tenantId)->first();
            $newBalance = (int) ($updatedWallet?->balance_credits ?? max(0, $balance - 1));

            return [
                'success' => true,
                'cutout_binary' => $cutoutBinary,
                'remaining_credits' => $newBalance,
                'message' => 'Background removed successfully.',
            ];
        } catch (\Throwable $e) {
            Log::error('ProcessTenantAiImageRemovalAction error: '.$e->getMessage(), [
                'tenant_id' => $tenantId,
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'remaining_credits' => $balance,
                'message' => 'AI background removal failed: '.$e->getMessage(),
            ];
        }
    }
}
