<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Services;

use App\Modules\Integrations\Contracts\IntegrationsRepositoryInterface;
use App\Modules\Integrations\Jobs\DeliverOutgoingWebhookJob;
use Illuminate\Support\Str;

/**
 * Dispatches outgoing webhook events to tenant-registered endpoints asynchronously.
 *
 * When an outbox or domain event occurs (sale.created, payment.received, etc.),
 * this service locates all active webhook subscriptions for the event type
 * and dispatches DeliverOutgoingWebhookJob to the queue.
 */
class OutgoingWebhookDispatchService
{
    public function __construct(
        protected IntegrationsRepositoryInterface $repository,
    ) {}

    /**
     * Dispatch an event to all active webhooks that subscribe to it.
     *
     * @param  string  $eventType  e.g. "sale.created", "payment.received", "sale.completed"
     * @param  array  $payload  Event data payload
     * @param  string|null  $tenantId  Optional explicit tenant ID
     * @return array{dispatched: int, event_type: string}
     */
    public function dispatch(string $eventType, array $payload, ?string $tenantId = null): array
    {
        $tenantId = $tenantId ?? (function_exists('tenant') && tenant() ? (string) tenant('id') : null);
        if (! $tenantId) {
            return ['dispatched' => 0, 'event_type' => $eventType];
        }

        $webhooks = $this->repository->listWebhooksForEvent($eventType);

        if ($webhooks->isEmpty()) {
            return ['dispatched' => 0, 'event_type' => $eventType];
        }

        $dispatched = 0;
        $timestamp = now()->toIso8601String();

        foreach ($webhooks as $webhook) {
            $deliveryId = 'wh_'.Str::uuid()->toString();

            DeliverOutgoingWebhookJob::dispatch(
                webhookId: $webhook->id,
                tenantId: $tenantId,
                eventType: $eventType,
                payload: $payload,
                deliveryId: $deliveryId,
                timestamp: $timestamp,
            )->onQueue('webhooks');

            $dispatched++;
        }

        return [
            'dispatched' => $dispatched,
            'event_type' => $eventType,
        ];
    }
}
