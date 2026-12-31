<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Actions;

use App\Modules\Integrations\Contracts\IntegrationsRepositoryInterface;
use App\Modules\Integrations\Models\Webhook;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class DeleteWebhookAction extends Action
{
    public function __construct(
        protected IntegrationsRepositoryInterface $repository,
    ) {}

    public function run(Webhook $webhook): bool
    {
        return $this->transaction(function () use ($webhook) {
            return $this->repository->deleteWebhook($webhook->id);
        });
    }

    public function htmlResponse($data = null): RedirectResponse
    {
        return redirect()
            ->route('settings.webhooks-api-keys')
            ->with('success', 'Webhook deleted.');
    }

    public function jsonResponse($data = null, $status = 200): JsonResponse
    {
        return response()->json(['message' => 'Webhook deleted successfully.']);
    }
}
