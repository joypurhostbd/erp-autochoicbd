<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Actions;

use App\Modules\Integrations\Contracts\IntegrationsRepositoryInterface;
use App\Modules\Integrations\Models\Webhook;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class RotateWebhookSecretAction extends Action
{
    public function __construct(
        protected IntegrationsRepositoryInterface $integrationsRepository,
    ) {}

    public function run(Webhook $webhook): string
    {
        return $this->transaction(function () use ($webhook) {
            return $this->integrationsRepository->rotateWebhookSecret($webhook);
        });
    }

    public function htmlResponse($newSecret = null): RedirectResponse
    {
        return redirect()
            ->route('settings.webhooks-api-keys')
            ->with('success', 'Webhook secret rotated successfully.')
            ->with('new_webhook_secret', $newSecret);
    }

    public function jsonResponse($newSecret = null, $status = 200): JsonResponse
    {
        return response()->json([
            'message' => 'Webhook secret rotated successfully.',
            'secret' => $newSecret,
        ], $status);
    }
}
