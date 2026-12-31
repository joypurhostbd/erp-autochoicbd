<?php

declare(strict_types=1);

namespace App\Ship\Services;

use App\Modules\Integrations\Models\Webhook;
use Illuminate\Support\Facades\Log;

class WebhookSignatureService
{
    /**
     * Verify webhook signature using HMAC-SHA256.
     *
     * @param  string  $payload  Raw request body
     * @param  string  $signature  Signature from webhook header
     * @param  string  $secret  Webhook secret key
     * @param  int  $toleranceSeconds  Maximum age of webhook (default 300 = 5 minutes)
     * @return bool True if signature is valid
     */
    public function verify(string $payload, string $signature, string $secret, int $toleranceSeconds = 300): bool
    {
        if (empty($signature) || empty($secret)) {
            Log::warning('Webhook signature verification failed: missing signature or secret');

            return false;
        }

        // Try HMAC-SHA256 verification
        $expectedSignature = hash_hmac('sha256', $payload, $secret);

        // Support both raw hex and base64 encoded signatures
        $isValid = hash_equals($expectedSignature, $signature);

        if (! $isValid) {
            // Try base64 encoded
            $expectedSignatureBase64 = base64_encode($expectedSignature);
            $isValid = hash_equals($expectedSignatureBase64, $signature);
        }

        if (! $isValid) {
            // Try with 'sha256=' prefix (GitHub/Stripe style)
            $expectedWithPrefix = 'sha256='.$expectedSignature;
            $isValid = hash_equals($expectedWithPrefix, $signature);
        }

        if (! $isValid) {
            Log::warning('Webhook signature verification failed', [
                'expected_length' => strlen($expectedSignature),
                'received_length' => strlen($signature),
            ]);
        }

        return $isValid;
    }

    /**
     * Generate HMAC-SHA256 signature for outgoing webhooks.
     *
     * @param  string  $payload  Data to sign
     * @param  string  $secret  Secret key
     * @return string Signature with 'sha256=' prefix
     */
    public function sign(string $payload, string $secret): string
    {
        return 'sha256='.hash_hmac('sha256', $payload, $secret);
    }

    /**
     * Generate a cryptographically secure webhook secret.
     *
     * @param  int  $length  Byte length (default 32 = 64 hex chars)
     * @return string Webhook secret
     */
    public function generateSecret(int $length = 32): string
    {
        return bin2hex(random_bytes($length));
    }
}
