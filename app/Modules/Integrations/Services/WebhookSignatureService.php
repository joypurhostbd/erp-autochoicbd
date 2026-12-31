<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Services;

/**
 * Verifies and generates webhook signatures using HMAC-SHA256.
 *
 * Supports both:
 * - Base64 encoded digest (WooCommerce)
 * - Hex digest with optional sha256= prefix (MaccPro outbound / Stripe / GitHub)
 *
 * Verification is timing-safe via hash_equals().
 */
class WebhookSignatureService
{
    /**
     * Verify a webhook signature against the raw payload and shared secret.
     *
     * Accepts both the WooCommerce base64 digest and the raw/prefixed hex digest.
     * Fails closed when the secret or signature is empty.
     */
    public function verify(string $payload, string $signature, string $secret): bool
    {
        if ($secret === '' || $signature === '') {
            return false;
        }

        $received = trim($signature);

        // Normalize the "sha256=<digest>" prefix used by some providers.
        if (str_starts_with(strtolower($received), 'sha256=')) {
            $received = substr($received, 7);
        }

        $received = trim($received, " \t\n\r\0\x0B\"'");

        // WooCommerce: base64_encode(hash_hmac('sha256', $rawBody, $secret, true))
        $base64 = base64_encode(hash_hmac('sha256', $payload, $secret, true));

        // Plain hex digest (hash_hmac default output).
        $hex = hash_hmac('sha256', $payload, $secret);

        return hash_equals($base64, $received)
            || hash_equals($hex, strtolower($received));
    }

    /**
     * Generate a WooCommerce-compatible base64 signature for a payload.
     */
    public function generate(string $payload, string $secret): string
    {
        return base64_encode(hash_hmac('sha256', $payload, $secret, true));
    }

    /**
     * Generate HMAC-SHA256 signature with sha256= prefix for outbound webhooks.
     */
    public function sign(string $payload, string $secret): string
    {
        return 'sha256='.hash_hmac('sha256', $payload, $secret);
    }
}
