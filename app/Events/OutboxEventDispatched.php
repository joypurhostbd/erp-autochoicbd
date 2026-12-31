<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Domain event dispatched when an outbox event is published.
 *
 * Listeners can subscribe to this event to react to outbox events.
 * The eventType string distinguishes the domain action
 * (e.g., 'sales_order.created', 'purchase_order.received').
 */
class OutboxEventDispatched
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly string $eventId,
        public readonly string $eventType,
        public readonly ?string $aggregateType,
        public readonly ?string $aggregateId,
        public readonly array $payload,
        public readonly ?string $tenantId,
    ) {}
}
