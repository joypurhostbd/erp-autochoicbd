<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Services;

use Illuminate\Support\Facades\Cache;

class TenantProvisioningTracker
{
    protected const CACHE_TTL_SECONDS = 7200; // 2 hours

    public static function cacheKey(int|string $invoiceId): string
    {
        return "tenant_provisioning_invoice_{$invoiceId}";
    }

    public static function tenantKey(string $tenantId): string
    {
        return "tenant_provisioning_tenant_{$tenantId}";
    }

    /**
     * Initialize provisioning state for an invoice.
     *
     * @return array<string, mixed>
     */
    public function init(int|string $invoiceId, string $tenantId, ?string $domain = null): array
    {
        $state = [
            'invoice_id' => (string) $invoiceId,
            'tenant_id' => $tenantId,
            'domain' => $domain,
            'status' => 'queued',
            'step' => 1,
            'step_title' => 'Queued for provisioning...',
            'progress' => 5,
            'logs' => [
                '['.now()->format('H:i:s').'] Provisioning request registered and queued.',
            ],
            'is_completed' => false,
            'has_failed' => false,
            'error' => null,
            'tenant_url' => $domain ? (str_starts_with($domain, 'http') ? $domain : "https://{$domain}") : null,
            'tenant_admin_url' => route('super-admin.tenants.show', $tenantId, false),
            'updated_at' => now()->toIso8601String(),
        ];

        Cache::put(self::cacheKey($invoiceId), $state, self::CACHE_TTL_SECONDS);
        Cache::put(self::tenantKey($tenantId), $state, self::CACHE_TTL_SECONDS);

        return $state;
    }

    /**
     * Update provisioning progress and step.
     *
     * @return array<string, mixed>
     */
    public function update(
        int|string $invoiceId,
        int $step,
        int $progress,
        string $title,
        ?string $log = null
    ): array {
        $state = $this->get($invoiceId) ?? [
            'invoice_id' => (string) $invoiceId,
            'tenant_id' => '',
            'logs' => [],
        ];

        $state['status'] = 'in_progress';
        $state['step'] = $step;
        $state['progress'] = min(max($progress, 0), 99);
        $state['step_title'] = $title;
        $state['is_completed'] = false;
        $state['has_failed'] = false;
        $state['updated_at'] = now()->toIso8601String();

        if (! empty($log)) {
            $formattedLog = '['.now()->format('H:i:s').'] '.$log;
            $state['logs'][] = $formattedLog;
            if (count($state['logs']) > 50) {
                $state['logs'] = array_slice($state['logs'], -50);
            }
        }

        Cache::put(self::cacheKey($invoiceId), $state, self::CACHE_TTL_SECONDS);
        if (! empty($state['tenant_id'])) {
            Cache::put(self::tenantKey($state['tenant_id']), $state, self::CACHE_TTL_SECONDS);
        }

        return $state;
    }

    /**
     * Mark provisioning as successfully completed.
     *
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    public function complete(int|string $invoiceId, string $tenantId, array $extra = []): array
    {
        $state = $this->get($invoiceId) ?? [
            'invoice_id' => (string) $invoiceId,
            'tenant_id' => $tenantId,
            'logs' => [],
        ];

        $domain = $extra['domain'] ?? ($state['domain'] ?? null);
        $state['status'] = 'completed';
        $state['step'] = 5;
        $state['progress'] = 100;
        $state['step_title'] = 'Tenant provisioning completed successfully!';
        $state['is_completed'] = true;
        $state['has_failed'] = false;
        $state['error'] = null;
        $state['tenant_id'] = $tenantId;
        $state['domain'] = $domain;
        $state['tenant_url'] = $domain ? (str_starts_with($domain, 'http') ? $domain : "https://{$domain}") : null;
        $state['tenant_admin_url'] = route('super-admin.tenants.show', $tenantId, false);
        $state['updated_at'] = now()->toIso8601String();

        $logMsg = '['.now()->format('H:i:s').'] [SUCCESS] Tenant is fully provisioned and ready.';
        $state['logs'][] = $logMsg;

        Cache::put(self::cacheKey($invoiceId), $state, self::CACHE_TTL_SECONDS);
        Cache::put(self::tenantKey($tenantId), $state, self::CACHE_TTL_SECONDS);

        return $state;
    }

    /**
     * Mark provisioning as failed.
     *
     * @return array<string, mixed>
     */
    public function fail(int|string $invoiceId, string $errorMessage): array
    {
        $state = $this->get($invoiceId) ?? [
            'invoice_id' => (string) $invoiceId,
            'tenant_id' => '',
            'logs' => [],
        ];

        $state['status'] = 'failed';
        $state['is_completed'] = false;
        $state['has_failed'] = true;
        $state['error'] = $errorMessage;
        $state['step_title'] = "Provisioning failed: {$errorMessage}";
        $state['updated_at'] = now()->toIso8601String();

        $logMsg = '['.now()->format('H:i:s').'] [ERROR] '.$errorMessage;
        $state['logs'][] = $logMsg;

        Cache::put(self::cacheKey($invoiceId), $state, self::CACHE_TTL_SECONDS);
        if (! empty($state['tenant_id'])) {
            Cache::put(self::tenantKey($state['tenant_id']), $state, self::CACHE_TTL_SECONDS);
        }

        return $state;
    }

    /**
     * Retrieve provisioning state by invoice ID.
     *
     * @return array<string, mixed>|null
     */
    public function get(int|string $invoiceId): ?array
    {
        return Cache::get(self::cacheKey($invoiceId));
    }

    /**
     * Retrieve provisioning state by tenant ID.
     *
     * @return array<string, mixed>|null
     */
    public function getByTenant(string $tenantId): ?array
    {
        return Cache::get(self::tenantKey($tenantId));
    }
}
