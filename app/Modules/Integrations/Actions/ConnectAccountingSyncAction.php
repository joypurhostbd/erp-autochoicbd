<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Actions;

use App\Modules\Accounting\Models\AccountingSyncConfig;
use App\Modules\Integrations\Contracts\IntegrationsRepositoryInterface;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Auth;

class ConnectAccountingSyncAction extends Action
{
    public function __construct(
        protected IntegrationsRepositoryInterface $repository,
    ) {}

    public function run(string $provider, array $credentials): AccountingSyncConfig
    {
        return $this->transaction(function () use ($provider, $credentials) {
            $tenantId = function_exists('tenant') ? tenant('id') : null;

            return $this->repository->createOrUpdateAccountingSyncConfig([
                'tenant_id' => $tenantId,
                'provider' => $provider,
                'credentials' => $credentials,
                'is_connected' => true,
                'connected_at' => now(),
                'connected_by' => Auth::id(),
                'last_sync_at' => null,
            ]);
        });
    }

    public function rules(): array
    {
        return [
            'provider' => ['required', 'string', 'in:quickbooks,xero'],
            'client_id' => ['required', 'string'],
            'client_secret' => ['required', 'string'],
            'redirect_uri' => ['nullable', 'url'],
            'access_token' => ['nullable', 'string'],
            'refresh_token' => ['nullable', 'string'],
            'realm_id' => ['nullable', 'string'],
        ];
    }

    public function htmlResponse($config = null)
    {
        return redirect()
            ->route('integrations.accounting.index')
            ->with('success', ucfirst($config->provider).' connected successfully.');
    }

    public function jsonResponse($config = null, $status = 200)
    {
        return response()->json([
            'message' => 'Accounting sync connected successfully.',
            'data' => $config,
        ], $status);
    }
}
