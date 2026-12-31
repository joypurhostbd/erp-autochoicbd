<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Actions;

use App\Modules\Integrations\Contracts\IntegrationsRepositoryInterface;
use App\Modules\Integrations\Dtos\UpdateWebhookDto;
use App\Modules\Integrations\Models\Webhook;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class UpdateWebhookAction extends Action
{
    public function __construct(
        protected IntegrationsRepositoryInterface $integrationsRepository,
    ) {}

    public function run(Webhook $webhook, UpdateWebhookDto $dto): Webhook
    {
        return $this->transaction(function () use ($webhook, $dto) {
            return $this->integrationsRepository->updateWebhook($webhook, [
                'name' => $dto->name ?: null,
                'url' => rtrim($dto->url, '/'),
                'events' => $dto->events,
                'is_active' => $dto->is_active,
            ]);
        });
    }

    public function htmlResponse($webhook = null): RedirectResponse
    {
        return redirect()
            ->route('settings.webhooks-api-keys')
            ->with('success', 'Webhook updated.');
    }

    public function jsonResponse($webhook = null, $status = 200): JsonResponse
    {
        return response()->json([
            'message' => 'Webhook updated successfully.',
            'data' => $webhook,
        ], $status);
    }
}
