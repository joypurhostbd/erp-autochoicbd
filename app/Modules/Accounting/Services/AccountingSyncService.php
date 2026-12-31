<?php

namespace App\Modules\Accounting\Services;

use App\Modules\Accounting\Models\AccountingSyncConfig;
use App\Modules\Accounting\Models\AccountingSyncLog;
use App\Modules\Accounting\Models\AccountingSyncRecord;
use App\Modules\Sales\Models\SalesOrder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AccountingSyncService
{
    public function syncSales(string $provider): array
    {
        $config = AccountingSyncConfig::where('tenant_id', tenant('id'))
            ->where('provider', $provider)
            ->where('is_active', true)
            ->first();

        if (! $config || ! $config->isConnected()) {
            return ['success' => false, 'message' => 'Not connected to '.$provider];
        }

        $log = AccountingSyncLog::create([
            'tenant_id' => tenant('id'),
            'provider' => $provider,
            'status' => AccountingSyncLog::STATUS_SUCCESS,
            'entity_type' => AccountingSyncRecord::ENTITY_SALES_ORDER,
            'records_synced' => 0,
            'records_failed' => 0,
            'started_at' => now(),
        ]);

        try {
            $this->refreshTokenIfNeeded($config);

            $syncedIds = AccountingSyncRecord::where('tenant_id', tenant('id'))
                ->where('provider', $provider)
                ->where('entity_type', AccountingSyncRecord::ENTITY_SALES_ORDER)
                ->pluck('entity_id');

            $orders = SalesOrder::where('tenant_id', tenant('id'))
                ->where('status', SalesOrder::STATUS_COMPLETED)
                ->whereNotIn('id', $syncedIds)
                ->orderBy('order_date')
                ->limit(50)
                ->with(['items', 'customer'])
                ->get();

            $synced = 0;
            $failed = 0;
            $lastError = null;

            foreach ($orders as $order) {
                try {
                    if ($provider === AccountingSyncConfig::PROVIDER_QUICKBOOKS) {
                        $externalId = $this->syncSalesOrderToQuickBooks($config, $order);
                    } else {
                        $externalId = $this->syncSalesOrderToXero($config, $order);
                    }

                    if ($externalId) {
                        AccountingSyncRecord::create([
                            'tenant_id' => tenant('id'),
                            'provider' => $provider,
                            'entity_type' => AccountingSyncRecord::ENTITY_SALES_ORDER,
                            'entity_id' => $order->id,
                            'external_id' => $externalId,
                            'synced_at' => now(),
                        ]);
                        $synced++;
                    } else {
                        $failed++;
                    }
                } catch (\Throwable $e) {
                    $failed++;
                    $lastError = $e->getMessage();
                    Log::warning('Accounting sync: single order failed', [
                        'order_id' => $order->id,
                        'provider' => $provider,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            $config->update(['last_sync_at' => now()]);
            $log->update([
                'status' => $failed > 0 ? ($synced > 0 ? AccountingSyncLog::STATUS_PARTIAL : AccountingSyncLog::STATUS_FAILED) : AccountingSyncLog::STATUS_SUCCESS,
                'records_synced' => $synced,
                'records_failed' => $failed,
                'error_message' => $lastError,
                'completed_at' => now(),
            ]);

            return [
                'success' => $synced > 0 || $failed === 0,
                'synced' => $synced,
                'failed' => $failed,
                'total' => $orders->count(),
            ];
        } catch (\Throwable $e) {
            $log->update([
                'status' => AccountingSyncLog::STATUS_FAILED,
                'error_message' => $e->getMessage(),
                'completed_at' => now(),
            ]);
            Log::error('Accounting sync failed', ['provider' => $provider, 'error' => $e->getMessage()]);

            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    private function refreshTokenIfNeeded(AccountingSyncConfig $config): void
    {
        if (! $config->isTokenExpired() || ! $config->refresh_token) {
            return;
        }

        $provider = $config->provider;
        $cfg = AccountingSyncConfigHelper::getProviderConfig($provider);
        $redirectUri = url("/accounting-sync/{$provider}/callback");

        $response = Http::asForm()->withBasicAuth($cfg['client_id'], $cfg['client_secret'])
            ->post($cfg['token_url'], [
                'grant_type' => 'refresh_token',
                'refresh_token' => $config->refresh_token,
                'redirect_uri' => $redirectUri,
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException('Failed to refresh token: '.($response->json('error_description') ?? $response->body()));
        }

        $data = $response->json();
        $config->update([
            'access_token' => $data['access_token'],
            'refresh_token' => $data['refresh_token'] ?? $config->refresh_token,
            'token_expires_at' => isset($data['expires_in']) ? now()->addSeconds($data['expires_in']) : null,
        ]);
    }

    private function syncSalesOrderToQuickBooks(AccountingSyncConfig $config, SalesOrder $order): ?string
    {
        $cfg = AccountingSyncConfigHelper::getProviderConfig('quickbooks');
        $baseUrl = ($cfg['environment'] ?? 'production') === 'sandbox'
            ? 'https://sandbox-quickbooks.api.intuit.com'
            : 'https://quickbooks.api.intuit.com';

        $customerName = $order->customer?->name ?? 'Walk-in Customer';
        $customerDisplayName = substr($customerName, 0, 100);
        $customerId = $this->getOrCreateQuickBooksCustomer($config, $baseUrl, $customerDisplayName);

        $lineItems = [];
        foreach ($order->items as $item) {
            $lineItems[] = [
                'DetailType' => 'SalesItemLineDetail',
                'Amount' => round((float) $item->total_amount, 2),
                'SalesItemLineDetail' => [
                    'Qty' => (float) $item->quantity,
                    'UnitPrice' => round((float) $item->unit_price, 2),
                ],
                'Description' => substr($item->product_name ?? 'Item', 0, 4000),
            ];
        }

        if (empty($lineItems)) {
            $lineItems[] = [
                'DetailType' => 'SalesItemLineDetail',
                'Amount' => round((float) $order->total_amount, 2),
                'SalesItemLineDetail' => [
                    'Qty' => 1,
                    'UnitPrice' => round((float) $order->total_amount, 2),
                ],
                'Description' => 'POS Sale – Order '.$order->order_number,
            ];
        }

        $payload = [
            'CustomerRef' => [
                'value' => $customerId,
                'name' => $customerDisplayName,
            ],
            'TxnDate' => $order->order_date->format('Y-m-d'),
            'DocNumber' => $order->order_number,
            'Line' => $lineItems,
        ];

        $response = Http::withToken($config->access_token)
            ->post("{$baseUrl}/v3/company/{$config->realm_id}/invoice", $payload);

        if (! $response->successful()) {
            throw new \RuntimeException('QB API: '.($response->json('Fault.Error.0.Message') ?? $response->body()));
        }

        $body = $response->json();

        return (string) ($body['Invoice']['Id'] ?? null);
    }

    private function syncSalesOrderToXero(AccountingSyncConfig $config, SalesOrder $order): ?string
    {
        $mappings = $config->account_mappings ?? [];
        $salesAccount = $mappings['xero_sales_account'] ?? '200';

        $customerName = $order->customer?->name ?? 'Walk-in Customer';
        $lineItems = [];

        foreach ($order->items as $item) {
            $lineItems[] = [
                'Description' => substr($item->product_name ?? 'Item', 0, 500),
                'Quantity' => (float) $item->quantity,
                'UnitAmount' => round((float) $item->unit_price, 2),
                'AccountCode' => $salesAccount,
                'TaxType' => 'NONE',
            ];
        }

        if (empty($lineItems)) {
            $lineItems[] = [
                'Description' => 'POS Sale – Order '.$order->order_number,
                'Quantity' => 1,
                'UnitAmount' => round((float) $order->total_amount, 2),
                'AccountCode' => $salesAccount,
                'TaxType' => 'NONE',
            ];
        }

        $payload = [
            'Type' => 'ACCREC',
            'Contact' => ['Name' => substr($customerName, 0, 255)],
            'Date' => $order->order_date->format('Y-m-d'),
            'InvoiceNumber' => $order->order_number,
            'LineItems' => $lineItems,
        ];

        $response = Http::withToken($config->access_token)
            ->withHeaders(['Xero-Tenant-Id' => $config->realm_id])
            ->post('https://api.xero.com/api.xro/2.0/Invoices', ['Invoices' => [$payload]]);

        if (! $response->successful()) {
            $err = $response->json();
            $msg = $err['Elements'][0]['ValidationErrors'][0]['Message'] ?? $err['Message'] ?? $response->body();
            throw new \RuntimeException('Xero API: '.$msg);
        }

        $body = $response->json();
        $invoice = $body['Invoices'][0] ?? null;

        return $invoice ? (string) $invoice['InvoiceID'] : null;
    }

    private function getOrCreateQuickBooksCustomer(AccountingSyncConfig $config, string $baseUrl, string $displayName): string
    {
        $mappings = $config->account_mappings ?? [];
        if (! empty($mappings['default_customer_id'])) {
            return (string) $mappings['default_customer_id'];
        }

        $query = "SELECT * FROM Customer WHERE DisplayName = '".str_replace("'", "\\'", $displayName)."' MAXRESULTS 1";
        $response = Http::withToken($config->access_token)
            ->get("{$baseUrl}/v3/company/{$config->realm_id}/query", ['query' => $query]);

        if ($response->successful()) {
            $data = $response->json();
            $customers = $data['QueryResponse']['Customer'] ?? [];
            if (! empty($customers[0]['Id'])) {
                return (string) $customers[0]['Id'];
            }
        }

        $createResponse = Http::withToken($config->access_token)
            ->post("{$baseUrl}/v3/company/{$config->realm_id}/customer", [
                'DisplayName' => $displayName,
                'CompanyName' => $displayName,
            ]);

        if (! $createResponse->successful()) {
            throw new \RuntimeException('Failed to create QB customer: '.($createResponse->json('Fault.Error.0.Message') ?? $createResponse->body()));
        }

        $body = $createResponse->json();

        return (string) ($body['Customer']['Id'] ?? '0');
    }
}
