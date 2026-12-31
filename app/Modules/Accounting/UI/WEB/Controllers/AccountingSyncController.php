<?php

namespace App\Modules\Accounting\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Models\AccountingSyncConfig;
use App\Modules\Accounting\Models\AccountingSyncLog;
use App\Modules\Accounting\Services\AccountingSyncConfigHelper;
use App\Modules\Accounting\Services\AccountingSyncService;
use App\Modules\Settings\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AccountingSyncController extends Controller
{
    public function index()
    {
        $this->ensureAccountingModule();

        $configs = AccountingSyncConfig::query()->all()->keyBy('provider');
        $logs = AccountingSyncLog::orderByDesc('created_at')->limit(20)->get();

        $providerConfigured = [
            'quickbooks' => AccountingSyncConfigHelper::isConfigured('quickbooks'),
            'xero' => AccountingSyncConfigHelper::isConfigured('xero'),
        ];

        $credentials = [
            'quickbooks' => [
                'client_id' => Setting::getValue('accounting_sync_quickbooks_client_id', config('accounting-sync.quickbooks.client_id')),
                'environment' => Setting::getValue('accounting_sync_quickbooks_environment', config('accounting-sync.quickbooks.environment', 'production')),
            ],
            'xero' => [
                'client_id' => Setting::getValue('accounting_sync_xero_client_id', config('accounting-sync.xero.client_id')),
            ],
        ];

        return view('settings.accounting-sync.index', compact('configs', 'logs', 'providerConfigured', 'credentials') + ['hideLayoutAlerts' => true]);
    }

    public function redirect(Request $request, string $provider)
    {
        $this->ensureAccountingModule();
        $this->validateProvider($provider);

        $config = AccountingSyncConfigHelper::getProviderConfig($provider);
        if (empty($config['client_id'])) {
            return redirect()->route('settings.accounting-sync')
                ->with('error', ucfirst($provider).' is not configured. Enter credentials in the form below.');
        }

        $state = Str::random(40);
        session(['accounting_sync_oauth_state' => $state, 'accounting_sync_provider' => $provider]);

        $params = [
            'client_id' => $config['client_id'],
            'redirect_uri' => $this->getRedirectUri($provider),
            'response_type' => 'code',
            'scope' => $this->getScopes($provider),
            'state' => $state,
        ];

        if ($provider === 'xero') {
            $params['response_type'] = 'code';
        }

        $url = $config['auth_url'].'?'.http_build_query($params);

        return redirect($url);
    }

    public function callback(Request $request, string $provider)
    {
        $this->ensureAccountingModule();
        $this->validateProvider($provider);

        if ($request->state !== session('accounting_sync_oauth_state') || session('accounting_sync_provider') !== $provider) {
            return redirect()->route('settings.accounting-sync')
                ->with('error', 'Invalid OAuth state. Please try connecting again.');
        }
        session()->forget(['accounting_sync_oauth_state', 'accounting_sync_provider']);

        $code = $request->code;
        if (! $code) {
            return redirect()->route('settings.accounting-sync')
                ->with('error', 'Authorization was denied or no code received.');
        }

        $config = AccountingSyncConfigHelper::getProviderConfig($provider);
        $redirectUri = $this->getRedirectUri($provider);

        $response = Http::asForm()->withBasicAuth($config['client_id'], $config['client_secret'])
            ->post($config['token_url'], [
                'grant_type' => 'authorization_code',
                'code' => $code,
                'redirect_uri' => $redirectUri,
            ]);

        if (! $response->successful()) {
            Log::error('Accounting sync OAuth token error', [
                'provider' => $provider,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return redirect()->route('settings.accounting-sync')
                ->with('error', 'Failed to obtain access token: '.($response->json('error_description') ?? $response->body()));
        }

        $data = $response->json();
        $realmId = $request->realmId ?? $data['realmId'] ?? $data['xero_tenant_id'] ?? null;

        if ($provider === 'xero' && ! $realmId) {
            $realmId = $this->fetchXeroTenantId($data['access_token']);
        }

        AccountingSyncConfig::updateOrCreate(
            ['tenant_id' => tenant('id'), 'provider' => $provider],
            [
                'realm_id' => $realmId,
                'access_token' => $data['access_token'],
                'refresh_token' => $data['refresh_token'] ?? null,
                'token_expires_at' => isset($data['expires_in']) ? now()->addSeconds($data['expires_in']) : null,
                'is_active' => true,
            ]
        );

        return redirect()->route('settings.accounting-sync')
            ->with('success', 'Successfully connected to '.(AccountingSyncConfig::providers()[$provider] ?? $provider).'.');
    }

    public function syncNow(Request $request, string $provider)
    {
        $this->ensureAccountingModule();
        $this->validateProvider($provider);

        $config = AccountingSyncConfig::query()->where('tenant_id', tenant('id'))->where('provider', $provider)->first();
        if (! $config || ! $config->isConnected()) {
            return redirect()->route('settings.accounting-sync')
                ->with('error', 'Not connected to '.ucfirst($provider).'. Connect first.');
        }

        $result = app(AccountingSyncService::class)->syncSales($provider);

        if ($result['success'] ?? false) {
            $msg = ($result['synced'] ?? 0).' sales order(s) synced.';
            if (($result['failed'] ?? 0) > 0) {
                $msg .= ' '.$result['failed'].' failed.';
            }

            return redirect()->route('settings.accounting-sync')->with('success', $msg);
        }

        return redirect()->route('settings.accounting-sync')
            ->with('error', $result['message'] ?? 'Sync failed.');
    }

    public function updateCredentials(Request $request)
    {
        $this->ensureAccountingModule();

        $rules = [
            'provider' => 'required|in:quickbooks,xero',
            'client_id' => 'required|string|max:255',
            'client_secret' => 'nullable|string|max:255',
            'environment' => 'nullable|in:production,sandbox',
        ];
        if (! AccountingSyncConfigHelper::isConfigured($request->provider)) {
            $rules['client_secret'] = 'required|string|max:255';
        }
        $validated = $request->validate($rules);

        $p = $validated['provider'];
        $prefix = "accounting_sync_{$p}_";

        Setting::setValue($prefix.'client_id', $validated['client_id'], 'string', 'accounting-sync', ucfirst($p).' Client ID');

        if (! empty($validated['client_secret'])) {
            Setting::setValue($prefix.'client_secret', Crypt::encryptString($validated['client_secret']), 'string', 'accounting-sync', ucfirst($p).' Client Secret (encrypted)');
        }

        if ($p === 'quickbooks') {
            Setting::setValue($prefix.'environment', $validated['environment'] ?? 'production', 'string', 'accounting-sync', 'QuickBooks environment');
        }

        return redirect()->route('settings.accounting-sync')
            ->with('success', ucfirst($p).' credentials saved. You can now connect.');
    }

    public function disconnect(Request $request, string $provider)
    {
        $this->ensureAccountingModule();
        $this->validateProvider($provider);

        AccountingSyncConfig::query()->where('tenant_id', tenant('id'))->where('provider', $provider)->delete();

        return redirect()->route('settings.accounting-sync')
            ->with('success', 'Disconnected from '.(AccountingSyncConfig::providers()[$provider] ?? $provider).'.');
    }

    private function ensureAccountingModule(): void
    {
        if (! tenant()?->hasModule('accounting')) {
            abort(403, 'Accounting module is required for this feature.');
        }
    }

    private function validateProvider(string $provider): void
    {
        if (! in_array($provider, [AccountingSyncConfig::PROVIDER_QUICKBOOKS, AccountingSyncConfig::PROVIDER_XERO])) {
            abort(404, 'Unknown provider.');
        }
    }

    private function getRedirectUri(string $provider): string
    {
        return url("/accounting-sync/{$provider}/callback");
    }

    private function getScopes(string $provider): string
    {
        return match ($provider) {
            'quickbooks' => 'com.intuit.quickbooks.accounting',
            'xero' => 'openid profile email accounting.transactions offline_access',
            default => '',
        };
    }

    private function fetchXeroTenantId(string $accessToken): ?string
    {
        $config = AccountingSyncConfigHelper::getProviderConfig('xero');
        $url = $config['connections_url'] ?? config('accounting-sync.xero.connections_url');
        $res = Http::withToken($accessToken)->get($url);
        if (! $res->successful()) {
            return null;
        }
        $tenants = $res->json();

        return $tenants[0]['tenantId'] ?? null;
    }
}
