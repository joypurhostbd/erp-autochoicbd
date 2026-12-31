<?php

declare(strict_types=1);

namespace App\Modules\Integrations\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Integrations\Models\WooCommerceSyncConfig;
use App\Modules\Integrations\Models\WooCommerceSyncLog;
use App\Modules\Integrations\Models\WooCommerceWebhookEvent;
use App\Modules\Integrations\Services\WooCommerceSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class WooCommerceIntegrationController extends Controller
{
    public function __construct(protected WooCommerceSyncService $syncService) {}

    public function index()
    {
        $config = Schema::hasTable('woocommerce_sync_configs') ? WooCommerceSyncConfig::first() : null;
        $logs = Schema::hasTable('woocommerce_sync_logs')
            ? WooCommerceSyncLog::orderByDesc('created_at')->limit(20)->get()
            : collect();
        $events = Schema::hasTable('woocommerce_webhook_events')
            ? WooCommerceWebhookEvent::orderByDesc('created_at')->limit(20)->get()
            : collect();
        $webhookUrl = route('integrations.woocommerce.webhook');

        return view('settings.woocommerce.index', compact('config', 'logs', 'events', 'webhookUrl') + ['hideLayoutAlerts' => true]);
    }

    public function updateCredentials(Request $request)
    {
        $existing = WooCommerceSyncConfig::first();

        $validated = $request->validate([
            'store_url' => 'required|url|max:2048',
            'consumer_key' => $existing ? 'nullable|string|max:255' : 'required|string|max:255',
            'consumer_secret' => $existing ? 'nullable|string|max:255' : 'required|string|max:255',
            'sync_mode' => 'nullable|in:realtime,manual,scheduled',
            'is_active' => 'nullable|boolean',
        ]);

        $payload = [
            'tenant_id' => tenant('id'),
            'store_url' => $this->syncService->normalizeStoreUrl((string) $validated['store_url']),
            'is_active' => $request->boolean('is_active', true),
        ];
        if (Schema::hasColumn('woocommerce_sync_configs', 'sync_mode')) {
            $payload['sync_mode'] = $validated['sync_mode'] ?? WooCommerceSyncConfig::SYNC_MODE_MANUAL;
        }

        if (! empty($validated['consumer_key'])) {
            $payload['consumer_key'] = $validated['consumer_key'];
        }
        if (! empty($validated['consumer_secret'])) {
            $payload['consumer_secret'] = $validated['consumer_secret'];
        }
        if (Schema::hasColumn('woocommerce_sync_configs', 'webhook_secret') && $existing && empty($existing->webhook_secret)) {
            $payload['webhook_secret'] = Str::random(48);
        }
        if (Schema::hasColumn('woocommerce_sync_configs', 'webhook_secret') && ! $existing) {
            $payload['webhook_secret'] = Str::random(48);
        }

        WooCommerceSyncConfig::updateOrCreate(
            ['tenant_id' => tenant('id')],
            $payload
        );

        return redirect()->route('settings.woocommerce')
            ->with('success', 'WooCommerce credentials saved.');
    }

    public function testConnection()
    {
        $config = WooCommerceSyncConfig::first();
        if (! $config || ! $config->isConnected()) {
            return redirect()->route('settings.woocommerce')
                ->with('error', 'Configure WooCommerce credentials first.');
        }

        $result = $this->syncService->testConnection($config);

        return redirect()->route('settings.woocommerce')
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function syncNow()
    {
        $config = WooCommerceSyncConfig::first();
        if (! $config || ! $config->isConnected()) {
            return redirect()->route('settings.woocommerce')
                ->with('error', 'Configure WooCommerce credentials first.');
        }

        $result = $this->syncService->syncNow($config);

        return redirect()->route('settings.woocommerce')
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function resyncOrder(Request $request)
    {
        $validated = $request->validate([
            'woo_order_id' => 'required|string|max:100',
        ]);

        $config = WooCommerceSyncConfig::first();
        if (! $config || ! $config->isConnected()) {
            return redirect()->route('settings.woocommerce')
                ->with('error', 'Configure WooCommerce credentials first.');
        }

        $result = $this->syncService->syncSingleOrderById($config, (string) $validated['woo_order_id']);

        return redirect()->route('settings.woocommerce')
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function disconnect()
    {
        WooCommerceSyncConfig::where('tenant_id', tenant('id'))->delete();

        return redirect()->route('settings.woocommerce')
            ->with('success', 'WooCommerce disconnected.');
    }

    public function regenerateWebhookSecret()
    {
        $config = WooCommerceSyncConfig::first();
        if (! $config) {
            return redirect()->route('settings.woocommerce')
                ->with('error', 'Configure WooCommerce credentials first.');
        }

        $config->update([
            'webhook_secret' => Str::random(48),
        ]);

        return redirect()->route('settings.woocommerce')
            ->with('success', 'Webhook secret regenerated. Update the WooCommerce webhook secret to match.');
    }

    public function webhook(Request $request)
    {
        $config = WooCommerceSyncConfig::first();
        if (! $config || ! $config->is_active) {
            return response()->json(['message' => 'Integration disabled.'], 403);
        }

        $rawPayload = (string) $request->getContent();
        $signature = $request->header('X-WC-Webhook-Signature');
        $topic = $request->header('X-WC-Webhook-Topic');
        $eventId = $request->header('X-WC-Webhook-ID');

        if (! $this->syncService->verifyWebhookSignature($config, $rawPayload, $signature)) {
            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        $payload = $request->json()->all() ?: [];
        $result = $this->syncService->processWebhook($config, $payload, $topic, $eventId);

        return response()->json(
            ['message' => $result['message']],
            $result['success'] ? 200 : 422
        );
    }
}
