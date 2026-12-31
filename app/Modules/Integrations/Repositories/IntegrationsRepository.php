<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Repositories;

use App\Modules\Accounting\Models\AccountingSyncConfig;
use App\Modules\Identity\Models\ApiKey;
use App\Modules\Integrations\Contracts\IntegrationsRepositoryInterface;
use App\Modules\Integrations\Models\Webhook;
use App\Modules\Integrations\Models\WooCommerceSyncConfig;
use App\Modules\Integrations\Models\WooCommerceWebhookEvent;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\PaymentGateway;
use App\Modules\Sales\Models\PaymentGatewaySetting;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

class IntegrationsRepository implements IntegrationsRepositoryInterface
{
    public function getWooCommerceSetting(): ?WooCommerceSyncConfig
    {
        return WooCommerceSyncConfig::first();
    }

    public function saveWooCommerceSetting(array $data): WooCommerceSyncConfig
    {
        $setting = WooCommerceSyncConfig::first();
        if ($setting) {
            $setting->update($data);

            return $setting->fresh();
        }

        return WooCommerceSyncConfig::create($data);
    }

    public function listPaymentGateways(): Collection
    {
        return PaymentGatewaySetting::all();
    }

    public function savePaymentGateway(string $gatewayName, array $config): PaymentGatewaySetting
    {
        return PaymentGatewaySetting::updateOrCreate(
            ['gateway_name' => $gatewayName],
            ['credentials' => $config, 'is_active' => $config['is_active'] ?? true]
        );
    }

    public function listApiKeys(): Collection
    {
        return ApiKey::orderBy('id', 'desc')->get();
    }

    public function findApiKeyById(int|string $id): ?ApiKey
    {
        return ApiKey::find($id);
    }

    public function createApiKey(array $data): ApiKey
    {
        return ApiKey::create($data);
    }

    public function generateApiKey(string $name): array
    {
        $result = ApiKey::createKey($name);
        $apiKey = ApiKey::where('key_prefix', $result['prefix'])->latest()->first();

        return [
            'apiKey' => $apiKey,
            'plainKey' => $result['plain'],
            'name' => $name,
        ];
    }

    public function revokeApiKey(int|string $id): bool
    {
        return $this->deleteApiKey($id);
    }

    public function deleteApiKey(int|string $id): bool
    {
        $key = ApiKey::find($id);

        return $key ? (bool) $key->delete() : false;
    }

    public function listWebhooks(bool $activeOnly = false): Collection
    {
        $query = Webhook::query();
        if ($activeOnly) {
            $query->where('is_active', true);
        }

        return $query->orderBy('id', 'desc')->get();
    }

    public function findWebhookById(int|string $id): ?Webhook
    {
        return Webhook::find($id);
    }

    public function listWebhooksForEvent(string $eventType): Collection
    {
        return Webhook::query()
            ->where('is_active', true)
            ->whereJsonContains('events', $eventType)
            ->get();
    }

    public function createWebhook(array $data): Webhook
    {
        return Webhook::create($data);
    }

    public function updateWebhook(Webhook $webhook, array $data): Webhook
    {
        $webhook->update($data);

        return $webhook->fresh();
    }

    public function deleteWebhook(int|string $id): bool
    {
        $hook = Webhook::find($id);

        return $hook ? (bool) $hook->delete() : false;
    }

    public function rotateWebhookSecret(Webhook $webhook): string
    {
        $newSecret = Str::random(32);
        $webhook->update(['secret' => $newSecret]);

        return $newSecret;
    }

    public function recordWebhookDelivery(Webhook $webhook, int $statusCode, ?\DateTimeInterface $timestamp = null): void
    {
        $webhook->update([
            'last_triggered_at' => $timestamp ?? now(),
            'last_status_code' => $statusCode,
        ]);
    }

    public function updateSyncConfig(AccountingSyncConfig $config, array $data): AccountingSyncConfig
    {
        $config->update($data);

        return $config->fresh();
    }

    public function findWooCommerceSyncConfig(): ?WooCommerceSyncConfig
    {
        $tenantId = function_exists('tenant') ? tenant('id') : null;

        return WooCommerceSyncConfig::where('tenant_id', $tenantId)->first();
    }

    public function createWooCommerceSyncConfig(array $data): WooCommerceSyncConfig
    {
        return WooCommerceSyncConfig::create($data);
    }

    public function updateWooCommerceSyncConfig(WooCommerceSyncConfig $config, array $data): WooCommerceSyncConfig
    {
        $config->update($data);

        return $config->fresh();
    }

    public function createWooCommerceWebhookEvent(array $data): WooCommerceWebhookEvent
    {
        $tenantId = $data['tenant_id'] ?? (function_exists('tenant') ? tenant('id') : null);
        $eventId = $data['event_id'] ?? null;

        try {
            return WooCommerceWebhookEvent::firstOrCreate(
                ['tenant_id' => $tenantId, 'event_id' => $eventId],
                $data
            );
        } catch (QueryException $e) {
            // Unique-constraint race on (tenant_id, event_id): another delivery
            // persisted first. Return the winner instead of failing.
            $existing = WooCommerceWebhookEvent::where('tenant_id', $tenantId)
                ->where('event_id', $eventId)
                ->first();

            if ($existing) {
                return $existing;
            }

            throw $e;
        }
    }

    public function findWooCommerceWebhookEvent(int|string $id): ?WooCommerceWebhookEvent
    {
        return WooCommerceWebhookEvent::find($id);
    }

    // ── Accounting Sync ──────────────────────────────────────────────

    public function listAccountingSyncConfigs(): Collection
    {
        return AccountingSyncConfig::query()->latest()->get();
    }

    public function createOrUpdateAccountingSyncConfig(array $attributes): AccountingSyncConfig
    {
        $tenantId = $attributes['tenant_id'] ?? (function_exists('tenant') ? tenant('id') : null);
        $provider = $attributes['provider'] ?? null;

        if ($tenantId && $provider) {
            return AccountingSyncConfig::updateOrCreate(
                ['tenant_id' => $tenantId, 'provider' => $provider],
                $attributes,
            );
        }

        return AccountingSyncConfig::create($attributes);
    }

    // ── Payment Gateway ──────────────────────────────────────────────

    public function findPaymentGateway(string $gatewayName): ?PaymentGateway
    {
        $tenantId = function_exists('tenant') ? tenant('id') : null;

        return PaymentGateway::where('tenant_id', $tenantId)
            ->where('gateway_name', $gatewayName)
            ->first();
    }

    public function createOrUpdatePaymentGateway(string $gatewayName, array $data): PaymentGateway
    {
        $tenantId = $data['tenant_id'] ?? (function_exists('tenant') ? tenant('id') : null);

        return PaymentGateway::updateOrCreate(
            ['tenant_id' => $tenantId, 'gateway_name' => $gatewayName],
            $data,
        );
    }
}
