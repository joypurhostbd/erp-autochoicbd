<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\UI\API\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Models\TenantImageWallet;
use App\Modules\SuperAdmin\Models\TenantSmsWallet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CentralHeartbeatApiController extends Controller
{
    /**
     * Ingest telemetry heartbeat from dedicated tenant and respond with latest licensing & quota status.
     */
    public function sync(Request $request): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('central_tenant');

        $metrics = (array) $request->input('metrics', []);

        // Update central tenant operational heartbeat and usage stats
        $updateData = [
            'server_last_heartbeat_at' => now(),
        ];

        if (isset($metrics['storage_bytes_used'])) {
            $updateData['storage_bytes_used'] = (int) $metrics['storage_bytes_used'];
        }

        $existingStats = is_array($tenant->usage_stats) ? $tenant->usage_stats : [];
        $updateData['usage_stats'] = array_merge($existingStats, $metrics, ['last_heartbeat_at' => now()->toIso8601String()]);

        $tenant->update($updateData);

        // Fetch wallet balances
        $imageWallet = TenantImageWallet::on('central')->where('tenant_id', $tenant->id)->first();
        $smsWallet = TenantSmsWallet::on('central')->where('tenant_id', $tenant->id)->first();

        return new JsonResponse([
            'success' => true,
            'status' => [
                'tenant_id' => $tenant->id,
                'is_active' => (bool) $tenant->is_active,
                'is_suspended' => (bool) $tenant->is_suspended,
                'suspension_reason' => $tenant->suspension_reason,
                'plan' => $tenant->plan,
                'subscription_ends_at' => $tenant->subscription_ends_at?->toIso8601String(),
                'trial_ends_at' => $tenant->trial_ends_at?->toIso8601String(),
                'resource_limits' => $tenant->resource_limits,
                'wallets' => [
                    'image_credits' => $imageWallet?->balance_credits ?? 0,
                    'sms_credits' => $smsWallet?->balance_credits ?? 0,
                ],
                'synced_at' => now()->toIso8601String(),
            ],
        ]);
    }
}
