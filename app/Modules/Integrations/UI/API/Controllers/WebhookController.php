<?php

declare(strict_types=1);

namespace App\Modules\Integrations\UI\API\Controllers;

use App\Modules\Integrations\Actions\CreateWebhookAction;
use App\Modules\Integrations\Actions\DeleteWebhookAction;
use App\Modules\Integrations\Actions\RotateWebhookSecretAction;
use App\Modules\Integrations\Actions\UpdateWebhookAction;
use App\Modules\Integrations\Contracts\IntegrationsRepositoryInterface;
use App\Modules\Integrations\Dtos\CreateWebhookDto;
use App\Modules\Integrations\Dtos\UpdateWebhookDto;
use App\Modules\Integrations\Models\Webhook;
use App\Modules\Integrations\Requests\CreateWebhookRequest;
use App\Modules\Integrations\Requests\RotateWebhookSecretRequest;
use App\Modules\Integrations\Requests\UpdateWebhookRequest;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class WebhookController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        protected IntegrationsRepositoryInterface $repository,
    ) {}

    public function index(): JsonResponse
    {
        $this->authorize('viewAny', Webhook::class);

        $webhooks = $this->repository->listWebhooks();

        return response()->json([
            'success' => true,
            'data' => $webhooks,
        ]);
    }

    public function store(CreateWebhookRequest $request, CreateWebhookAction $action): JsonResponse
    {
        $dto = new CreateWebhookDto(
            name: $request->input('name'),
            url: $request->input('url'),
            events: $request->input('events', []),
            is_active: $request->boolean('is_active', true),
        );

        $webhook = $action->run($dto);

        return $action->jsonResponse($webhook, 201);
    }

    public function update(UpdateWebhookRequest $request, Webhook $webhook, UpdateWebhookAction $action): JsonResponse
    {
        $dto = new UpdateWebhookDto(
            name: $request->input('name'),
            url: $request->input('url'),
            events: $request->input('events', []),
            is_active: $request->boolean('is_active', true),
        );

        $updated = $action->run($webhook, $dto);

        return $action->jsonResponse($updated, 200);
    }

    public function rotateSecret(RotateWebhookSecretRequest $request, Webhook $webhook, RotateWebhookSecretAction $action): JsonResponse
    {
        $newSecret = $action->run($webhook);

        return $action->jsonResponse($newSecret, 200);
    }

    public function destroy(Webhook $webhook, DeleteWebhookAction $action): JsonResponse
    {
        $this->authorize('delete', $webhook);

        $result = $action->run($webhook);

        return $action->jsonResponse($result, 200);
    }
}
