<?php

declare(strict_types=1);

namespace App\Modules\Integrations\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Integrations\Models\WooCommerceSyncConfig;
use App\Modules\Integrations\Models\WooCommerceSyncLog;
use App\Modules\Integrations\Services\WooCommerceSyncService;
use Illuminate\Http\Request;

class WooCommerceSyncController extends Controller
{
    public function __construct(protected WooCommerceSyncService $syncService) {}

    public function index()
    {
        $config = WooCommerceSyncConfig::first();
        $logs = WooCommerceSyncLog::orderByDesc('created_at')->limit(20)->get();

        return view('settings.woocommerce-sync.index', compact('config', 'logs') + ['hideLayoutAlerts' => true]);
    }

    public function saveCredentials(Request $request)
    {
        $existing = WooCommerceSyncConfig::first();

        $validated = $request->validate([
            'store_url' => 'required|url|max:255',
            'consumer_key' => $existing ? 'nullable|string|max:255' : 'required|string|max:255',
            'consumer_secret' => $existing ? 'nullable|string|max:255' : 'required|string|max:255',
        ]);

        $payload = [
            'tenant_id' => tenant('id'),
            'store_url' => $this->syncService->normalizeStoreUrl((string) $validated['store_url']),
            'is_active' => true,
        ];
        if (! empty($validated['consumer_key'])) {
            $payload['consumer_key'] = $validated['consumer_key'];
        }
        if (! empty($validated['consumer_secret'])) {
            $payload['consumer_secret'] = $validated['consumer_secret'];
        }

        WooCommerceSyncConfig::updateOrCreate(
            ['tenant_id' => tenant('id')],
            $payload
        );

        return redirect()->route('settings.woocommerce-sync')
            ->with('success', 'WooCommerce credentials saved.');
    }

    public function testConnection()
    {
        $config = WooCommerceSyncConfig::first();
        if (! $config || ! $config->isConnected()) {
            return redirect()->route('settings.woocommerce-sync')
                ->with('error', 'WooCommerce is not configured yet.');
        }

        $result = $this->syncService->testConnection($config);

        return redirect()->route('settings.woocommerce-sync')
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function syncNow()
    {
        $config = WooCommerceSyncConfig::first();
        if (! $config || ! $config->isConnected()) {
            return redirect()->route('settings.woocommerce-sync')
                ->with('error', 'WooCommerce is not configured yet.');
        }

        $result = $this->syncService->syncNow($config);

        return redirect()->route('settings.woocommerce-sync')
            ->with(($result['success'] ?? false) ? 'success' : 'error', $result['message'] ?? 'WooCommerce sync completed.');
    }

    public function disconnect()
    {
        WooCommerceSyncConfig::where('tenant_id', tenant('id'))->delete();

        return redirect()->route('settings.woocommerce-sync')
            ->with('success', 'WooCommerce disconnected.');
    }
}
