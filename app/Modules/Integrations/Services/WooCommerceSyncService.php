<?php

namespace App\Modules\Integrations\Services;

use App\Modules\Crm\Models\Customer;
use App\Modules\Integrations\Models\Webhook;
use App\Modules\Integrations\Models\WooCommerceOrderSync;
use App\Modules\Integrations\Models\WooCommerceSyncConfig;
use App\Modules\Integrations\Models\WooCommerceSyncLog;
use App\Modules\Integrations\Models\WooCommerceWebhookEvent;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Product\Models\Product;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class WooCommerceSyncService
{
    public function normalizeStoreUrl(string $storeUrl): string
    {
        $url = trim($storeUrl);
        if (! preg_match('/^https?:\/\//i', $url)) {
            $url = 'https://'.$url;
        }

        return rtrim($url, '/');
    }

    public function testConnection(WooCommerceSyncConfig $config): array
    {
        $log = WooCommerceSyncLog::create([
            'tenant_id' => tenant('id'),
            'status' => WooCommerceSyncLog::STATUS_FAILED,
            'entity_type' => 'connection_test',
            'records_synced' => 0,
            'records_failed' => 0,
            'started_at' => now(),
        ]);

        $response = $this->request($config, '/system_status');
        if (! $response->successful()) {
            $message = 'Connection failed: HTTP '.$response->status().' ('.$response->body().')';
            $log->update(['error_message' => $message, 'completed_at' => now()]);

            return [
                'success' => false,
                'message' => $message,
            ];
        }

        $config->update(['last_connection_test_at' => now()]);
        $log->update(['status' => WooCommerceSyncLog::STATUS_SUCCESS, 'completed_at' => now()]);

        return [
            'success' => true,
            'message' => 'WooCommerce connected successfully.',
        ];
    }

    public function syncNow(WooCommerceSyncConfig $config): array
    {
        $log = WooCommerceSyncLog::create([
            'tenant_id' => tenant('id'),
            'status' => WooCommerceSyncLog::STATUS_FAILED,
            'entity_type' => 'orders',
            'records_synced' => 0,
            'records_failed' => 0,
            'started_at' => now(),
        ]);

        try {
            $ordersResponse = $this->request($config, '/orders', [
                'per_page' => 20,
                'orderby' => 'date',
                'order' => 'desc',
            ]);

            if (! $ordersResponse->successful()) {
                $message = 'Sync failed: HTTP '.$ordersResponse->status().' ('.$ordersResponse->body().')';
                $log->update(['error_message' => $message, 'completed_at' => now()]);

                return ['success' => false, 'message' => $message, 'records_synced' => 0, 'records_failed' => 1];
            }

            $orders = $ordersResponse->json();
            if (! is_array($orders)) {
                $orders = [];
            }

            $synced = 0;
            $failed = 0;
            foreach ($orders as $orderPayload) {
                $result = $this->importWooOrder($orderPayload);
                if ($result['success']) {
                    $synced++;
                } else {
                    $failed++;
                }
            }

            $log->update([
                'status' => $failed > 0 ? WooCommerceSyncLog::STATUS_PARTIAL : WooCommerceSyncLog::STATUS_SUCCESS,
                'records_synced' => $synced,
                'records_failed' => $failed,
                'completed_at' => now(),
            ]);

            $config->update(['last_sync_at' => now(), 'is_active' => true]);

            return [
                'success' => $failed === 0,
                'message' => "WooCommerce sync completed. {$synced} synced, {$failed} failed.",
                'records_synced' => $synced,
                'records_failed' => $failed,
            ];
        } catch (\Throwable $e) {
            $message = 'Sync failed: '.$e->getMessage();
            $log->update(['error_message' => $message, 'completed_at' => now()]);

            return ['success' => false, 'message' => $message, 'records_synced' => 0, 'records_failed' => 1];
        }
    }

    public function fetchRemoteCounts(WooCommerceSyncConfig $config): array
    {
        $productsResponse = $this->request($config, '/products', ['per_page' => 1]);
        $ordersResponse = $this->request($config, '/orders', ['per_page' => 1]);

        return [
            'products' => (int) ($productsResponse->header('X-WP-Total') ?? 0),
            'orders' => (int) ($ordersResponse->header('X-WP-Total') ?? 0),
        ];
    }

    public function verifyWebhookSignature(WooCommerceSyncConfig $config, string $rawPayload, ?string $signature): bool
    {
        $secret = trim((string) ($config->webhook_secret ?? ''));
        if ($secret === '') {
            Log::warning('WooCommerce webhook rejected: empty webhook secret.', [
                'tenant_id' => tenant('id'),
            ]);

            return false;
        }
        if (! $signature) {
            Log::warning('WooCommerce webhook rejected: missing signature header.', [
                'tenant_id' => tenant('id'),
            ]);

            return false;
        }

        $received = trim((string) $signature);
        if (str_starts_with(strtolower($received), 'sha256=')) {
            $received = substr($received, 7);
        }
        $received = trim($received, " \t\n\r\0\x0B\"'");

        $computedBase64 = base64_encode(hash_hmac('sha256', $rawPayload, $secret, true));
        $computedHex = hash_hmac('sha256', $rawPayload, $secret);
        $computedBase64Url = rtrim(strtr($computedBase64, '+/', '-_'), '=');
        $receivedBase64Normalized = rtrim(strtr($received, '-_', '+/'), '=');
        $computedBase64Normalized = rtrim($computedBase64, '=');

        $valid = hash_equals($computedBase64, $received)
            || hash_equals($computedHex, strtolower($received))
            || hash_equals($computedBase64Url, rtrim($received, '='))
            || hash_equals($computedBase64Normalized, $receivedBase64Normalized);

        if (! $valid) {
            Log::warning('WooCommerce webhook signature mismatch.', [
                'tenant_id' => tenant('id'),
                'signature_len' => strlen($received),
                'payload_len' => strlen($rawPayload),
                'received_prefix' => substr($received, 0, 16),
                'computed_b64_prefix' => substr($computedBase64, 0, 16),
                'computed_hex_prefix' => substr($computedHex, 0, 16),
            ]);
        }

        return $valid;
    }

    public function processWebhook(WooCommerceSyncConfig $config, array $payload, ?string $topic, ?string $eventId): array
    {
        $resourceId = isset($payload['id']) ? (string) $payload['id'] : null;
        $eventType = $topic ?: 'unknown';
        $uniqueEventId = $eventId ?: ('wc-'.Str::uuid()->toString());

        $event = WooCommerceWebhookEvent::firstOrCreate(
            ['tenant_id' => tenant('id'), 'event_id' => $uniqueEventId],
            [
                'event_type' => $eventType,
                'resource_id' => $resourceId,
                'status' => 'received',
                'attempts' => 0,
                'payload' => $payload,
            ]
        );

        if ($event->status === 'processed') {
            return ['success' => true, 'message' => 'Event already processed.'];
        }

        try {
            $event->attempts = (int) $event->attempts + 1;
            $result = $this->handleWebhookTopic($eventType, $payload);

            $event->status = $result['success'] ? 'processed' : 'failed';
            $event->error_message = $result['success'] ? null : ($result['message'] ?? 'Webhook processing failed.');
            $event->processed_at = now();
            $event->save();

            WooCommerceSyncLog::create([
                'tenant_id' => tenant('id'),
                'status' => $result['success'] ? WooCommerceSyncLog::STATUS_SUCCESS : WooCommerceSyncLog::STATUS_FAILED,
                'entity_type' => $eventType,
                'records_synced' => (int) ($result['records_synced'] ?? 0),
                'records_failed' => (int) ($result['records_failed'] ?? 0),
                'error_message' => $result['success'] ? null : ($result['message'] ?? null),
                'started_at' => now(),
                'completed_at' => now(),
            ]);

            return $result;
        } catch (\Throwable $e) {
            $event->attempts = (int) $event->attempts + 1;
            $event->status = 'failed';
            $event->error_message = $e->getMessage();
            $event->save();

            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public function syncSingleOrderById(WooCommerceSyncConfig $config, string $wooOrderId): array
    {
        $res = $this->request($config, '/orders/'.urlencode($wooOrderId));
        if (! $res->successful()) {
            return [
                'success' => false,
                'message' => 'Order fetch failed: HTTP '.$res->status().' ('.$res->body().')',
            ];
        }

        return $this->importWooOrder((array) $res->json());
    }

    public function retryFailedWebhookEvents(int $limit = 100): array
    {
        $processed = 0;
        $failed = 0;

        $events = WooCommerceWebhookEvent::query()
            ->where('status', 'failed')
            ->where('attempts', '<', 5)
            ->orderBy('created_at')
            ->limit($limit)
            ->get();

        $config = WooCommerceSyncConfig::first();
        if (! $config) {
            return [
                'processed' => 0,
                'failed' => 0,
                'total' => 0,
            ];
        }

        foreach ($events as $event) {
            $result = $this->processWebhook(
                config: $config,
                payload: is_array($event->payload) ? $event->payload : [],
                topic: $event->event_type,
                eventId: $event->event_id
            );

            if ($result['success']) {
                $processed++;
            } else {
                $failed++;
            }
        }

        return [
            'processed' => $processed,
            'failed' => $failed,
            'total' => $events->count(),
        ];
    }

    protected function request(WooCommerceSyncConfig $config, string $path, array $query = [])
    {
        $base = $this->normalizeStoreUrl((string) $config->store_url);

        return Http::timeout(30)
            ->retry(1, 250)
            ->acceptJson()
            ->get($base.'/wp-json/wc/v3'.$path, array_merge($query, [
                'consumer_key' => (string) $config->consumer_key,
                'consumer_secret' => (string) $config->consumer_secret,
            ]));
    }

    protected function handleWebhookTopic(string $eventType, array $payload): array
    {
        if (str_starts_with($eventType, 'order.')) {
            return $this->importWooOrder($payload);
        }

        // Keep webhook pipeline healthy for non-order topics for now.
        return [
            'success' => true,
            'message' => 'Webhook received (no-op for this topic).',
            'records_synced' => 0,
            'records_failed' => 0,
        ];
    }

    protected function importWooOrder(array $payload): array
    {
        $wooId = (string) ($payload['id'] ?? '');
        if ($wooId === '') {
            return ['success' => false, 'message' => 'Missing WooCommerce order ID.', 'records_synced' => 0, 'records_failed' => 1];
        }

        $warehouseId = $this->resolveWarehouseId();
        if (! $warehouseId) {
            return ['success' => false, 'message' => 'No active warehouse found for order import.', 'records_synced' => 0, 'records_failed' => 1];
        }

        try {
            $result = DB::transaction(function () use ($payload, $wooId, $warehouseId) {
                $status = $this->mapWooStatusToPosStatus((string) ($payload['status'] ?? 'pending'));
                $customerId = $this->resolveCustomerId($payload);

                $order = null;
                $syncLink = WooCommerceOrderSync::where('woo_order_id', $wooId)->first();
                if ($syncLink && $syncLink->sales_order_id) {
                    $order = SalesOrder::find($syncLink->sales_order_id);
                }

                $orderData = [
                    'tenant_id' => tenant('id'),
                    'customer_id' => $customerId,
                    'warehouse_id' => $warehouseId,
                    'order_date' => ! empty($payload['date_created']) ? date('Y-m-d', strtotime((string) $payload['date_created'])) : now()->toDateString(),
                    'order_type' => SalesOrder::TYPE_ONLINE,
                    'status' => $status,
                    'subtotal' => (float) ($payload['subtotal'] ?? $payload['total'] ?? 0),
                    'discount_amount' => (float) ($payload['discount_total'] ?? 0),
                    'tax_amount' => (float) ($payload['total_tax'] ?? 0),
                    'shipping_cost' => (float) ($payload['shipping_total'] ?? 0),
                    'total_amount' => (float) ($payload['total'] ?? 0),
                    'paid_amount' => (float) ($payload['total'] ?? 0),
                    'due_amount' => 0,
                    'payment_status' => 'paid',
                    'payment_method' => $this->normalizePaymentMethod((string) ($payload['payment_method'] ?? '')),
                    'notes' => trim('WooCommerce Order #'.$wooId.' '.((string) ($payload['customer_note'] ?? ''))),
                    'customer_notes' => (string) ($payload['customer_note'] ?? ''),
                    'created_by' => 'woocommerce',
                    'completed_at' => in_array($status, [SalesOrder::STATUS_COMPLETED, SalesOrder::STATUS_REFUNDED], true) ? now() : null,
                ];

                if ($order) {
                    $order->update($orderData);
                } else {
                    $order = SalesOrder::create($orderData);
                }

                $itemStats = $this->syncOrderItems($order, $payload);

                WooCommerceOrderSync::updateOrCreate(
                    ['tenant_id' => tenant('id'), 'woo_order_id' => $wooId],
                    [
                        'sales_order_id' => $order->id,
                        'woo_status' => (string) ($payload['status'] ?? null),
                        'sync_status' => $itemStats['failed'] > 0 ? 'partial' : 'synced',
                        'last_error' => $itemStats['failed'] > 0 ? ($itemStats['errors'][0] ?? 'Some line items could not be matched.') : null,
                        'last_synced_at' => now(),
                        'payload' => $payload,
                    ]
                );

                return $itemStats;
            });

            return [
                'success' => true,
                'message' => "Order {$wooId} synced.",
                'records_synced' => 1,
                'records_failed' => (int) ($result['failed'] > 0 ? 1 : 0),
            ];
        } catch (\Throwable $e) {
            WooCommerceOrderSync::updateOrCreate(
                ['tenant_id' => tenant('id'), 'woo_order_id' => $wooId],
                [
                    'woo_status' => (string) ($payload['status'] ?? null),
                    'sync_status' => 'failed',
                    'last_error' => $e->getMessage(),
                    'last_synced_at' => now(),
                    'payload' => $payload,
                ]
            );

            return [
                'success' => false,
                'message' => 'Order sync failed: '.$e->getMessage(),
                'records_synced' => 0,
                'records_failed' => 1,
            ];
        }
    }

    protected function syncOrderItems(SalesOrder $order, array $payload): array
    {
        $lineItems = $payload['line_items'] ?? [];
        if (! is_array($lineItems)) {
            $lineItems = [];
        }

        SalesOrderItem::where('sales_order_id', $order->id)->delete();

        $failed = 0;
        $errors = [];
        foreach ($lineItems as $line) {
            $product = $this->resolveProductForLineItem((array) $line);
            if (! $product) {
                $failed++;
                $errors[] = 'Product not found for line item: '.((string) (($line['sku'] ?? $line['name']) ?? 'unknown'));

                continue;
            }

            SalesOrderItem::create([
                'tenant_id' => tenant('id'),
                'sales_order_id' => $order->id,
                'product_id' => $product->id,
                'product_name' => (string) ($line['name'] ?? $product->name),
                'product_sku' => (string) ($line['sku'] ?? $product->sku),
                'quantity' => (float) ($line['quantity'] ?? 1),
                'unit_price' => (float) ($line['price'] ?? 0),
                'unit_cost' => (float) ($product->cost_price ?? 0),
                'discount_amount' => 0,
                'tax_amount' => (float) ($line['total_tax'] ?? 0),
                'subtotal' => (float) ($line['subtotal'] ?? $line['total'] ?? 0),
                'total_amount' => (float) ($line['total'] ?? 0),
                'notes' => 'Imported from WooCommerce',
            ]);
        }

        return [
            'failed' => $failed,
            'errors' => $errors,
        ];
    }

    protected function resolveWarehouseId(): ?int
    {
        $default = Warehouse::where('is_active', true)->where('is_default', true)->first();
        if ($default) {
            return $default->id;
        }

        return Warehouse::where('is_active', true)->value('id');
    }

    protected function resolveCustomerId(array $payload): ?int
    {
        $billing = is_array($payload['billing'] ?? null) ? $payload['billing'] : [];
        $email = trim((string) ($billing['email'] ?? ''));
        $phone = trim((string) ($billing['phone'] ?? ''));
        $name = trim(((string) ($billing['first_name'] ?? '')).' '.((string) ($billing['last_name'] ?? '')));
        $name = $name !== '' ? $name : ('Woo Customer '.(string) ($payload['customer_id'] ?? 'Guest'));

        if ($email !== '') {
            $existing = Customer::where('email', $email)->first();
            if ($existing) {
                return $existing->id;
            }
        }
        if ($phone !== '') {
            $existing = Customer::where('phone', $phone)->first();
            if ($existing) {
                return $existing->id;
            }
        }

        $customer = Customer::create([
            'tenant_id' => tenant('id'),
            'name' => $name,
            'email' => $email !== '' ? $email : null,
            'phone' => $phone !== '' ? $phone : null,
            'address' => (string) ($billing['address_1'] ?? null),
            'city' => (string) ($billing['city'] ?? null),
            'state' => (string) ($billing['state'] ?? null),
            'zip_code' => (string) ($billing['postcode'] ?? null),
            'country' => (string) ($billing['country'] ?? null),
            'is_active' => true,
        ]);

        return $customer->id;
    }

    protected function resolveProductForLineItem(array $line): ?Product
    {
        $sku = trim((string) ($line['sku'] ?? ''));
        if ($sku !== '') {
            $bySku = Product::where('sku', $sku)->first();
            if ($bySku) {
                return $bySku;
            }
        }

        $name = trim((string) ($line['name'] ?? ''));
        if ($name !== '') {
            return Product::where('name', $name)->first();
        }

        return null;
    }

    protected function mapWooStatusToPosStatus(string $wooStatus): string
    {
        return match (strtolower($wooStatus)) {
            'pending', 'on-hold' => SalesOrder::STATUS_PENDING,
            'processing' => SalesOrder::STATUS_PROCESSING,
            'completed' => SalesOrder::STATUS_COMPLETED,
            'cancelled', 'failed' => SalesOrder::STATUS_CANCELLED,
            'refunded' => SalesOrder::STATUS_REFUNDED,
            default => SalesOrder::STATUS_PENDING,
        };
    }

    protected function normalizePaymentMethod(string $method): ?string
    {
        $method = strtolower(trim($method));

        return match ($method) {
            'cod', 'cash' => 'cash',
            'bacs', 'card', 'stripe' => 'card',
            'bkash' => 'bkash',
            'nagad' => 'nagad',
            'rocket' => 'rocket',
            default => null,
        };
    }
}
