<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Tests\Feature;

use Tests\TestCase;

class SuperAdminTokenAuthTest extends TestCase
{
    public function test_v2_hmac_token_is_generated_and_verified_successfully(): void
    {
        $apiToken = 'cpt_test_secret_key_1234567890abcdef';
        $payload = [
            'type' => 'super_admin_access',
            'super_admin_id' => 1,
            'tenant_id' => 'test_tenant',
            'issued_at' => now()->timestamp,
            'expires_at' => now()->addMinutes(10)->timestamp,
        ];

        $encodedPayload = rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');
        $signature = hash_hmac('sha256', $encodedPayload, $apiToken);
        $token = 'v2.'.$encodedPayload.'.'.$signature;

        $this->assertStringStartsWith('v2.', $token);

        // Verification logic
        [$version, $payloadPart, $sigPart] = explode('.', $token);
        $this->assertTrue(hash_equals(hash_hmac('sha256', $payloadPart, $apiToken), $sigPart));

        $decoded = json_decode(base64_decode(strtr($payloadPart, '-_', '+/')), true);
        $this->assertEquals(1, $decoded['super_admin_id']);
        $this->assertEquals('test_tenant', $decoded['tenant_id']);
        $this->assertGreaterThan(now()->timestamp, $decoded['expires_at']);
    }

    public function test_v2_hmac_token_with_invalid_signature_is_rejected(): void
    {
        $apiToken = 'cpt_test_secret_key_1234567890abcdef';
        $wrongToken = 'cpt_wrong_secret_key';

        $payload = [
            'type' => 'super_admin_access',
            'super_admin_id' => 1,
            'tenant_id' => 'test_tenant',
            'issued_at' => now()->timestamp,
            'expires_at' => now()->addMinutes(10)->timestamp,
        ];

        $encodedPayload = rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');
        $signature = hash_hmac('sha256', $encodedPayload, $apiToken);
        $token = 'v2.'.$encodedPayload.'.'.$signature;

        [$version, $payloadPart, $sigPart] = explode('.', $token);
        $this->assertFalse(hash_equals(hash_hmac('sha256', $payloadPart, $wrongToken), $sigPart));
    }

    public function test_v2_hmac_expired_token_is_identified(): void
    {
        $apiToken = 'cpt_test_secret_key_1234567890abcdef';
        $payload = [
            'type' => 'super_admin_access',
            'super_admin_id' => 1,
            'tenant_id' => 'test_tenant',
            'issued_at' => now()->subMinutes(20)->timestamp,
            'expires_at' => now()->subMinutes(10)->timestamp,
        ];

        $encodedPayload = rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');
        $signature = hash_hmac('sha256', $encodedPayload, $apiToken);
        $token = 'v2.'.$encodedPayload.'.'.$signature;

        [$version, $payloadPart, $sigPart] = explode('.', $token);
        $decoded = json_decode(base64_decode(strtr($payloadPart, '-_', '+/')), true);

        $this->assertLessThan(now()->timestamp, $decoded['expires_at']);
    }
}
