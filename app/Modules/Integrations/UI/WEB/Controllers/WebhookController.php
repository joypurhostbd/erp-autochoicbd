<?php

declare(strict_types=1);

namespace App\Modules\Integrations\UI\WEB\Controllers;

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
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

class WebhookController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        protected IntegrationsRepositoryInterface $repository,
    ) {}

    public function index(): View
    {
        $this->authorize('viewAny', Webhook::class);

        $apiKeys = $this->repository->listApiKeys();
        $webhooks = $this->repository->listWebhooks();

        return view('settings.webhooks-api-keys', compact('apiKeys', 'webhooks') + ['hideLayoutAlerts' => true]);
    }

    public function edit(Webhook $webhook): View
    {
        $this->authorize('update', $webhook);

        return view('settings.webhooks-edit', compact('webhook') + ['hideLayoutAlerts' => true]);
    }

    public function store(CreateWebhookRequest $request, CreateWebhookAction $action): RedirectResponse
    {
        $dto = new CreateWebhookDto(
            name: $request->input('name'),
            url: $request->input('url'),
            events: $request->input('events', []),
            is_active: $request->boolean('is_active', true),
        );

        $webhook = $action->run($dto);

        return $action->htmlResponse($webhook);
    }

    public function update(UpdateWebhookRequest $request, Webhook $webhook, UpdateWebhookAction $action): RedirectResponse
    {
        $dto = new UpdateWebhookDto(
            name: $request->input('name'),
            url: $request->input('url'),
            events: $request->input('events', []),
            is_active: $request->boolean('is_active', true),
        );

        $updated = $action->run($webhook, $dto);

        return $action->htmlResponse($updated);
    }

    public function rotateSecret(RotateWebhookSecretRequest $request, Webhook $webhook, RotateWebhookSecretAction $action): RedirectResponse
    {
        $newSecret = $action->run($webhook);

        return $action->htmlResponse($newSecret);
    }

    public function destroy(Webhook $webhook, DeleteWebhookAction $action): RedirectResponse
    {
        $this->authorize('delete', $webhook);

        $result = $action->run($webhook);

        return $action->htmlResponse($result);
    }
}
