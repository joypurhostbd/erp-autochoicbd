<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Contracts;

/**
 * Contract for an external integration provider adapter.
 *
 * Adapters encapsulate provider-specific authentication, signature
 * verification, and payload handling behind a stable interface so the
 * webhook pipeline never needs to know provider specifics.
 */
interface IntegrationProviderInterface
{
    /**
     * The unique provider name (e.g. "woocommerce", "shopify").
     */
    public function getProviderName(): string;

    /**
     * Verify that an incoming webhook was signed by this provider.
     */
    public function verifyWebhookSignature(string $payload, string $signature, string $secret): bool;

    /**
     * Process a verified webhook payload.
     */
    public function processWebhook(array $payload): void;
}
