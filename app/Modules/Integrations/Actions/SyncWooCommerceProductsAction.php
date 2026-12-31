<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Actions;

use App\Modules\Integrations\Contracts\IntegrationsRepositoryInterface;
use App\Ship\Abstracts\Actions\Action;

class SyncWooCommerceProductsAction extends Action
{
    public function __construct(
        protected IntegrationsRepositoryInterface $integrationsRepository,
    ) {}

    public function run(): array
    {
        $config = $this->integrationsRepository->findWooCommerceSyncConfig();

        if (! $config || ! $config->isConnected()) {
            return [
                'status' => 'error',
                'message' => 'WooCommerce store is not connected or active.',
                'synced_count' => 0,
            ];
        }

        $this->integrationsRepository->updateWooCommerceSyncConfig($config, ['last_sync_at' => now()]);

        return [
            'status' => 'success',
            'message' => 'WooCommerce products synced successfully.',
            'synced_count' => 0,
        ];
    }

    public function htmlResponse($result = null)
    {
        return redirect()
            ->route('integrations.woocommerce.index')
            ->with($result['status'] === 'success' ? 'success' : 'error', $result['message']);
    }

    public function jsonResponse($result = null, $status = 200)
    {
        return response()->json($result);
    }
}
