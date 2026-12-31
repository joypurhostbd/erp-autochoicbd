<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Contracts;

use App\Modules\Accounting\Models\AccountingSyncConfig;
use App\Modules\Identity\Models\ApiKey;
use App\Modules\Integrations\Models\Webhook;
use App\Modules\Integrations\Models\WooCommerceSyncConfig;
use App\Modules\Integrations\Models\WooCommerceWebhookEvent;
use App\Modules\Sales\Models\PaymentGateway;
use App\Modules\Sales\Models\PaymentGatewaySetting;
use Illuminate\Database\Eloquent\Collection;

interface IntegrationsRepositoryInterface
{
    public function getWooCommerceSetting(): ?WooCommerceSyncConfig;

    public function saveWooCommerceSetting(array $data): WooCommerceSyncConfig;

    public function listPaymentGateways(): Collection;

    public function savePaymentGateway(string $gatewayName, array $config): PaymentGatewaySetting;

    public function listApiKeys(): Collection;

    public function findApiKeyById(int|string $id): ?ApiKey;

    public function createApiKey(array $data): ApiKey;

    public function generateApiKey(string $name): array;

    public function revokeApiKey(int|string $id): bool;

    public function deleteApiKey(int|string $id): bool;

    public function listWebhooks(bool $activeOnly = false): Collection;

    public function findWebhookById(int|string $id): ?Webhook;

    public function listWebhooksForEvent(string $eventType): Collection;

    public function createWebhook(array $data): Webhook;

    public function updateWebhook(Webhook $webhook, array $data): Webhook;

    public function deleteWebhook(int|string $id): bool;

    public function rotateWebhookSecret(Webhook $webhook): string;

    public function recordWebhookDelivery(Webhook $webhook, int $statusCode, ?\DateTimeInterface $timestamp = null): void;

    public function updateSyncConfig(AccountingSyncConfig $config, array $data): AccountingSyncConfig;

    public function findWooCommerceSyncConfig(): ?WooCommerceSyncConfig;

    public function createWooCommerceSyncConfig(array $data): WooCommerceSyncConfig;

    public function updateWooCommerceSyncConfig(WooCommerceSyncConfig $config, array $data): WooCommerceSyncConfig;

    public function createWooCommerceWebhookEvent(array $data): WooCommerceWebhookEvent;

    public function findWooCommerceWebhookEvent(int|string $id): ?WooCommerceWebhookEvent;

    // ── Accounting Sync ──────────────────────────────────────────────

    /** @return Collection<AccountingSyncConfig> */
    public function listAccountingSyncConfigs(): Collection;

    public function createOrUpdateAccountingSyncConfig(array $attributes): AccountingSyncConfig;

    // ── Payment Gateway ──────────────────────────────────────────────

    public function findPaymentGateway(string $gatewayName): ?PaymentGateway;

    public function createOrUpdatePaymentGateway(string $gatewayName, array $data): PaymentGateway;
}
