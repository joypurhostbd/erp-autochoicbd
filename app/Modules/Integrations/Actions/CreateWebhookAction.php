<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Actions;

use App\Modules\Integrations\Contracts\IntegrationsRepositoryInterface;
use App\Modules\Integrations\Dtos\CreateWebhookDto;
use App\Modules\Integrations\Models\Webhook;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class CreateWebhookAction extends Action
{
    public function __construct(
        protected IntegrationsRepositoryInterface $integrationsRepository,
    ) {}

    public function run(CreateWebhookDto $dto): Webhook
    {
        return $this->transaction(function () use ($dto) {
            $tenantId = function_exists('tenant') ? tenant('id') : null;

            return $this->integrationsRepository->createWebhook([
                'tenant_id' => $tenantId,
                'name' => $dto->name ?: null,
                'url' => rtrim($dto->url, '/'),
                'events' => $dto->events,
                'secret' => $dto->secret ?: Str::random(32),
                'is_active' => $dto->is_active,
            ]);
        });
    }

    public function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'max:255'],
            'url' => ['required', 'url', 'max:2048'],
            'events' => ['required', 'array', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function htmlResponse($webhook = null): RedirectResponse
    {
        return redirect()
            ->route('settings.webhooks-api-keys')
            ->with('success', 'Webhook created.');
    }

    public function jsonResponse($webhook = null, $status = 201): JsonResponse
    {
        return response()->json([
            'message' => 'Webhook created successfully.',
            'data' => $webhook,
        ], $status);
    }
}
