<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Contracts;

/**
 * Contract for a webhook event handler.
 *
 * A handler is responsible for applying a single type of webhook event to the
 * tenant's data. The pipeline locates the right handler via supports().
 */
interface WebhookHandlerInterface
{
    /**
     * Process a verified webhook payload.
     */
    public function handle(array $payload): void;

    /**
     * Whether this handler can process the given event type (e.g. "order.created").
     */
    public function supports(string $eventType): bool;
}
