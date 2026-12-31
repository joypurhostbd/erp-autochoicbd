<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Actions;

use App\Modules\Integrations\Contracts\IntegrationsRepositoryInterface;
use App\Modules\Integrations\Dtos\SaveWooCommerceConfigDto;
use App\Modules\Integrations\Models\WooCommerceSyncConfig;
use App\Ship\Abstracts\Actions\Action;

class SaveWooCommerceConfigAction extends Action
{
    public function __construct(
        protected IntegrationsRepositoryInterface $repository,
    ) {}

    public function run(SaveWooCommerceConfigDto $dto): WooCommerceSyncConfig
    {
        return $this->transaction(function () use ($dto) {
            $tenantId = function_exists('tenant') ? tenant('id') : null;

            $existing = $this->repository->findWooCommerceSyncConfig();

            $data = [
                'tenant_id' => $tenantId,
                'store_url' => rtrim($dto->store_url, '/'),
                'consumer_key' => $dto->consumer_key,
                'consumer_secret' => $dto->consumer_secret,
                'sync_mode' => $dto->sync_mode ?? 'manual',
                'is_active' => $dto->is_active ?? true,
                'webhook_secret' => $dto->webhook_secret,
                'last_connection_test_at' => now(),
            ];

            if ($existing) {
                return $this->repository->updateWooCommerceSyncConfig($existing, $data);
            }

            return $this->repository->createWooCommerceSyncConfig($data);
        });
    }

    public function rules(): array
    {
        return [
            'store_url' => ['required', 'url', 'max:255'],
            'consumer_key' => ['required', 'string', 'max:255'],
            'consumer_secret' => ['required', 'string', 'max:255'],
            'sync_mode' => ['nullable', 'string', 'in:realtime,manual,scheduled'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function htmlResponse($config = null)
    {
        return redirect()
            ->route('integrations.woocommerce.index')
            ->with('success', 'WooCommerce configuration saved successfully.');
    }

    public function jsonResponse($config = null, $status = 200)
    {
        return response()->json([
            'message' => 'WooCommerce configuration saved successfully.',
            'data' => $config,
        ], $status);
    }
}
