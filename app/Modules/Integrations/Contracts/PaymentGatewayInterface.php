<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Contracts;

/**
 * Contract for a payment gateway adapter.
 *
 * Adapters translate MaccPro payment operations into provider-specific API
 * calls (bKash, Stripe, SSLCommerz, etc.) and validate asynchronous callbacks.
 */
interface PaymentGatewayInterface
{
    /**
     * Authorize and capture a charge.
     */
    public function charge(array $payload): array;

    /**
     * Refund a previously captured charge.
     */
    public function refund(array $payload): array;

    /**
     * Verify an asynchronous payment callback/notification.
     */
    public function verifyCallback(array $payload): bool;
}
