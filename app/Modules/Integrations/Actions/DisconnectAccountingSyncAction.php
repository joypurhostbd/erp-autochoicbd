<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Actions;

use App\Modules\Accounting\Models\AccountingSyncConfig;
use App\Modules\Integrations\Contracts\IntegrationsRepositoryInterface;
use App\Ship\Abstracts\Actions\Action;

class DisconnectAccountingSyncAction extends Action
{
    public function __construct(
        protected IntegrationsRepositoryInterface $integrationsRepository,
    ) {}

    public function run(AccountingSyncConfig $config): AccountingSyncConfig
    {
        return $this->transaction(function () use ($config) {
            return $this->integrationsRepository->updateSyncConfig($config, [
                'is_connected' => false,
                'credentials' => null,
                'disconnected_at' => now(),
                'last_sync_at' => null,
            ]);
        });
    }

    public function htmlResponse($config = null)
    {
        return redirect()
            ->route('integrations.accounting.index')
            ->with('success', 'Accounting sync disconnected successfully.');
    }

    public function jsonResponse($config = null, $status = 200)
    {
        return response()->json([
            'message' => 'Accounting sync disconnected.',
            'data' => $config,
        ]);
    }
}
