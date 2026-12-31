<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Listeners;

use App\Events\OutboxEventDispatched;
use App\Modules\Integrations\Services\OutgoingWebhookDispatchService;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Listens for OutboxEventDispatched domain events and routes them to outgoing webhooks.
 */
class DispatchOutgoingWebhookListener implements ShouldQueue
{
    public string $queue = 'webhooks';

    public function __construct(
        protected OutgoingWebhookDispatchService $webhookDispatchService,
    ) {}

    public function handle(OutboxEventDispatched $event): void
    {
        $this->webhookDispatchService->dispatch(
            eventType: $event->eventType,
            payload: $event->payload,
            tenantId: $event->tenantId,
        );
    }
}
