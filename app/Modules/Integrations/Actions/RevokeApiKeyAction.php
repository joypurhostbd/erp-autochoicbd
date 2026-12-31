<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Actions;

use App\Modules\Identity\Models\ApiKey;
use App\Modules\Integrations\Contracts\IntegrationsRepositoryInterface;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class RevokeApiKeyAction extends Action
{
    public function __construct(
        protected IntegrationsRepositoryInterface $repository,
    ) {}

    public function run(ApiKey $apiKey): bool
    {
        return $this->transaction(function () use ($apiKey) {
            return $this->repository->deleteApiKey($apiKey->id);
        });
    }

    public function htmlResponse($data = null): RedirectResponse
    {
        return redirect()
            ->route('settings.webhooks-api-keys')
            ->with('success', 'API key deleted.');
    }

    public function jsonResponse($data = null, $status = 200): JsonResponse
    {
        return response()->json(['message' => 'API key deleted successfully.']);
    }
}
