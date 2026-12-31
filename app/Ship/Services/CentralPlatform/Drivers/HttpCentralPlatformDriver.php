<?php

declare(strict_types=1);

namespace App\Ship\Services\CentralPlatform\Drivers;

use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Product\Models\Product;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Services\CentralPlatform\Contracts\CentralPlatformClientInterface;
use App\Ship\Services\CentralPlatform\DTO\CentralPlanDto;
use App\Ship\Services\CentralPlatform\DTO\CentralSmsWalletDto;
use App\Ship\Services\CentralPlatform\DTO\CentralTenantDto;
use Carbon\Carbon;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Fluent;

class HttpCentralPlatformDriver implements CentralPlatformClientInterface
{
    protected string $baseUrl;

    protected string $tenantId;

    protected string $apiToken;

    protected int $timeout;

    protected int $connectTimeout;

    protected int $cacheTtl;

    protected bool $verifySsl;

    public function __construct(
        ?string $baseUrl = null,
        ?string $tenantId = null,
        ?string $apiToken = null,
        ?int $timeout = null,
        ?int $connectTimeout = null,
        ?int $cacheTtl = null,
        ?bool $verifySsl = null
    ) {
        $isStandalone = (bool) (config('tenancy.standalone_mode') ?? env('TENANCY_STANDALONE_MODE', false))
            || config('central.driver') === 'http'
            || ! empty(config('central.api_token'))
            || ! empty(env('CENTRAL_API_TOKEN'));

        $appHost = (string) parse_url((string) config('app.url'), PHP_URL_HOST);
        $candidateUrl = (string) ($baseUrl ?: config('central.api_url'));

        // Anti-Loopback: On standalone dedicated tenants, NEVER allow self-loopback to own APP_URL
        $urlHost = (string) parse_url($candidateUrl, PHP_URL_HOST);
        $isLoopback = $isStandalone && ! empty($appHost) && strtolower($urlHost) === strtolower($appHost);

        if (empty($candidateUrl) || $isLoopback) {
            $centralDomain = config('tenancy.central_domain') ?: env('CENTRAL_DOMAIN', 'erp.maccpro.com');
            $candidateUrl = ! empty($centralDomain)
                ? 'https://'.rtrim((string) $centralDomain, '/')
                : (string) ($baseUrl ?: (config('central.api_url') ?: config('app.url', '')));
        }

        $rawUrl = preg_replace('#/api(/v1)?/?$#', '', $candidateUrl);
        $this->baseUrl = rtrim($rawUrl, '/');

        $this->tenantId = (string) ($tenantId ?: config('central.tenant_id', env('TENANCY_STANDALONE_TENANT_ID', '')));
        $this->apiToken = (string) ($apiToken ?: config('central.api_token', env('CENTRAL_API_TOKEN', '')));
        $this->timeout = (int) ($timeout ?: config('central.timeout', 15));
        $this->connectTimeout = (int) ($connectTimeout ?: config('central.connect_timeout', 5));
        $this->cacheTtl = (int) ($cacheTtl ?: config('central.cache_ttl', 300));
        $this->verifySsl = $verifySsl ?? (bool) config('central.verify_ssl', true);
    }

    /**
     * Build authenticated HTTP client for Central API Gateway.
     */
    protected function client(?string $overrideTenantId = null): PendingRequest
    {
        $tenantId = $overrideTenantId ?: $this->tenantId;
        if (empty($tenantId) && function_exists('tenant') && tenant()) {
            $tenantId = (string) tenant('id');
        }

        $token = $this->apiToken;
        if (empty($token) && function_exists('tenant') && tenant() && ! empty(tenant('central_api_token'))) {
            $token = (string) tenant('central_api_token');
        }
        if (empty($token)) {
            $token = (string) (config('central.api_token') ?: env('CENTRAL_API_TOKEN', ''));
        }

        $request = Http::baseUrl($this->baseUrl)
            ->timeout($this->timeout)
            ->connectTimeout($this->connectTimeout)
            ->retry(2, 100, throw: false);

        $host = (string) parse_url($this->baseUrl, PHP_URL_HOST);
        $isLocalHost = (bool) preg_match('/(\.test|\.local|localhost|127\.0\.0\.1)$/i', $host);

        if (! $this->verifySsl || $isLocalHost) {
            $request = $request->withoutVerifying();
        }

        return $request->withHeaders([
            'X-Tenant-ID' => $tenantId,
            'X-Central-Token' => $token,
            'X-Timestamp' => (string) time(),
            'Accept' => 'application/json',
        ]);
    }

    public function getImageWalletDetails(?string $tenantId = null, int $perPage = 15): array
    {
        $resolvedId = $tenantId ?: $this->tenantId;
        $cacheKey = "central_gateway_image_wallet_{$resolvedId}";

        try {
            $response = $this->client($resolvedId)->get('/api/v1/central/image-wallet', [
                'per_page' => $perPage,
            ]);

            if ($response->successful()) {
                $data = (array) ($response->json('data') ?? []);
                Cache::put($cacheKey, $data, $this->cacheTtl);

                return $this->hydrateImageWalletData($data);
            }

            Log::warning("HttpCentralPlatformDriver: getImageWalletDetails returned {$response->status()}", [
                'body' => $response->body(),
            ]);
        } catch (\Throwable $e) {
            Log::error('HttpCentralPlatformDriver: Connection failure on getImageWalletDetails: '.$e->getMessage());
        }

        $cached = Cache::get($cacheKey);
        if ($cached) {
            return $this->hydrateImageWalletData($cached);
        }

        return $this->buildFallbackImageWalletData();
    }

    public function rechargeImageWallet(int $packageId, string $paymentMethod = 'bkash', ?string $tenantId = null): array
    {
        $resolvedId = $tenantId ?: $this->tenantId;

        try {
            $response = $this->client($resolvedId)->post('/api/v1/central/image-wallet/recharge', [
                'package_id' => $packageId,
                'payment_method' => $paymentMethod,
            ]);

            return (array) $response->json();
        } catch (\Throwable $e) {
            Log::error('HttpCentralPlatformDriver: rechargeImageWallet failure: '.$e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to connect to Central Platform: '.$e->getMessage(),
            ];
        }
    }

    public function deductImageCredit(int $credits = 1, ?string $description = null, ?string $referenceId = null, ?string $tenantId = null): bool
    {
        $resolvedId = $tenantId ?: $this->tenantId;

        try {
            $response = $this->client($resolvedId)->post('/api/v1/central/image-wallet/deduct', [
                'credits' => $credits,
                'description' => $description,
                'reference_id' => $referenceId,
            ]);

            return (bool) ($response->successful() && $response->json('success') === true);
        } catch (\Throwable $e) {
            Log::error('HttpCentralPlatformDriver: deductImageCredit failure: '.$e->getMessage());

            return false;
        }
    }

    public function removeImageBackground(string $imageBinaryRaw, string $format = 'png', ?string $tenantId = null): array
    {
        $resolvedId = $tenantId ?: $this->tenantId;

        if (empty($imageBinaryRaw)) {
            return [
                'success' => false,
                'message' => 'Empty image binary provided.',
            ];
        }

        if (empty($this->baseUrl)) {
            return [
                'success' => false,
                'message' => 'Central Platform API URL is not configured. Please set CENTRAL_API_URL in .env.',
            ];
        }

        try {
            $base64Image = base64_encode($imageBinaryRaw);

            $response = $this->client($resolvedId)
                ->timeout(max($this->timeout, 35))
                ->post('/api/v1/central/image-wallet/remove-background', [
                    'image_base64' => $base64Image,
                    'format' => $format,
                ]);

            if ($response->successful() && $response->json('success') === true) {
                $cutoutBase64 = (string) $response->json('image_data');
                $remainingCredits = (int) $response->json('remaining_credits', 0);

                // Invalidate local wallet cache so subsequent views reflect deducted balance immediately
                Cache::forget("central_gateway_image_wallet_{$resolvedId}");

                return [
                    'success' => true,
                    'cutout_binary' => (string) base64_decode($cutoutBase64),
                    'remaining_credits' => $remainingCredits,
                    'message' => (string) ($response->json('message') ?? 'Background removed successfully.'),
                ];
            }

            $errorMessage = $response->json('message') ?? "Central API returned HTTP {$response->status()}";
            Log::warning("HttpCentralPlatformDriver: removeImageBackground returned {$response->status()}: {$errorMessage}");

            return [
                'success' => false,
                'remaining_credits' => (int) $response->json('remaining_credits', 0),
                'message' => (string) $errorMessage,
            ];
        } catch (\Throwable $e) {
            Log::error('HttpCentralPlatformDriver: removeImageBackground failure: '.$e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to connect to Central Image AI Gateway: '.$e->getMessage(),
            ];
        }
    }

    public function getSmsWalletDetails(?string $tenantId = null, int $perPage = 15): array
    {
        $resolvedId = $tenantId ?: $this->tenantId;
        $cacheKey = "central_gateway_sms_wallet_{$resolvedId}";

        try {
            $response = $this->client($resolvedId)->get('/api/v1/central/sms-wallet', [
                'per_page' => $perPage,
            ]);

            if ($response->successful()) {
                $data = (array) ($response->json('data') ?? []);
                Cache::put($cacheKey, $data, $this->cacheTtl);

                return $this->hydrateSmsWalletData($data);
            }

            Log::warning("HttpCentralPlatformDriver: getSmsWalletDetails returned {$response->status()}", [
                'body' => $response->body(),
            ]);
        } catch (\Throwable $e) {
            Log::error('HttpCentralPlatformDriver: Connection failure on getSmsWalletDetails: '.$e->getMessage());
        }

        $cached = Cache::get($cacheKey);
        if ($cached) {
            return $this->hydrateSmsWalletData($cached);
        }

        return $this->buildFallbackSmsWalletData();
    }

    public function rechargeSmsWallet(?int $packageId = null, ?float $customAmount = null, ?string $paymentMethod = null, ?string $tenantId = null): array
    {
        $resolvedId = $tenantId ?: $this->tenantId;

        try {
            $payload = array_filter([
                'package_id' => $packageId,
                'custom_amount' => $customAmount,
                'payment_method' => $paymentMethod,
            ], fn ($v) => $v !== null);

            $response = $this->client($resolvedId)->post('/api/v1/central/sms-wallet/recharge', $payload);

            return (array) $response->json();
        } catch (\Throwable $e) {
            Log::error('HttpCentralPlatformDriver: rechargeSmsWallet failure: '.$e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to connect to Central Platform: '.$e->getMessage(),
            ];
        }
    }

    public function sendSms(array $numbers, string $message, ?string $tenantId = null): array
    {
        $resolvedId = $tenantId ?: $this->tenantId;

        try {
            $response = $this->client($resolvedId)->post('/api/v1/central/sms-wallet/send', [
                'numbers' => $numbers,
                'message' => $message,
            ]);

            return (array) $response->json();
        } catch (\Throwable $e) {
            Log::error('HttpCentralPlatformDriver: sendSms failure: '.$e->getMessage());

            return [
                'success' => false,
                'sent' => 0,
                'failed' => count($numbers),
                'message' => 'Failed to connect to Central SMS Gateway: '.$e->getMessage(),
            ];
        }
    }

    public function getSubscriptionDetails(?string $tenantId = null): array
    {
        $resolvedId = $tenantId ?: $this->tenantId;
        $cacheKey = "central_gateway_subscription_{$resolvedId}";

        try {
            $response = $this->client($resolvedId)->get('/api/v1/central/subscription');

            if ($response->successful()) {
                $data = (array) ($response->json('data') ?? []);
                Cache::put($cacheKey, $data, $this->cacheTtl);

                return $this->hydrateSubscriptionData($data);
            }

            Log::warning("HttpCentralPlatformDriver: getSubscriptionDetails returned {$response->status()}");
        } catch (\Throwable $e) {
            Log::error('HttpCentralPlatformDriver: Connection failure on getSubscriptionDetails: '.$e->getMessage());
        }

        $cached = Cache::get($cacheKey);
        if ($cached) {
            return $this->hydrateSubscriptionData($cached);
        }

        return $this->hydrateSubscriptionData($this->buildOfflineSubscriptionDetails($resolvedId));
    }

    public function hydrateSubscriptionData(array $data): array
    {
        $currentPlanSlug = $data['tenant']['plan'] ?? ($data['current_plan']['slug'] ?? null);

        $data['tenant'] = $this->wrapTenant($data['tenant'] ?? null);
        $data['current_plan'] = ! empty($data['current_plan'])
            ? $this->wrapPlan($data['current_plan'], $currentPlanSlug)
            : null;

        $data['available_plans'] = collect($data['available_plans'] ?? [])->map(
            fn ($plan) => $this->wrapPlan($plan, $currentPlanSlug)
        );

        $data['invoices'] = collect($data['invoices'] ?? [])->map(fn ($inv) => $this->wrapInvoice($inv));
        $data['sms_wallet'] = ! empty($data['sms_wallet']) ? $this->wrapSmsWallet($data['sms_wallet']) : null;
        $data['image_wallet'] = ! empty($data['image_wallet']) ? $this->wrapItem($data['image_wallet']) : null;
        $data['activeGateways'] = (array) ($data['activeGateways'] ?? []);

        return $data;
    }

    public function hydrateSmsWalletData(array $data): array
    {
        $data['wallet'] = ! empty($data['wallet']) ? $this->wrapSmsWallet($data['wallet']) : null;
        $data['balance_credits'] = (int) ($data['balance_credits'] ?? ($data['wallet']?->balance_credits ?? 0));
        $data['packages'] = collect($data['packages'] ?? [])->map(fn ($pkg) => $this->wrapItem($pkg));

        if (isset($data['transactions']) && is_array($data['transactions']) && isset($data['transactions']['data']) && is_array($data['transactions']['data'])) {
            $items = collect($data['transactions']['data'])->map(fn ($tx) => $this->wrapTransaction($tx));
            $data['transactions'] = new LengthAwarePaginator(
                $items,
                (int) ($data['transactions']['total'] ?? $items->count()),
                (int) ($data['transactions']['per_page'] ?? 15),
                (int) ($data['transactions']['current_page'] ?? 1),
                ['path' => LengthAwarePaginator::resolveCurrentPath()]
            );
        } else {
            $data['transactions'] = collect($data['transactions'] ?? [])->map(fn ($tx) => $this->wrapTransaction($tx));
        }

        $data['activeGateways'] = (array) ($data['activeGateways'] ?? []);
        $data['tenant_plan'] = ! empty($data['tenant_plan']) ? $this->wrapPlan($data['tenant_plan']) : null;

        return $data;
    }

    public function hydrateImageWalletData(array $data): array
    {
        $data['packages'] = collect($data['packages'] ?? [])->map(fn ($pkg) => $this->wrapItem($pkg));

        if (isset($data['transactions']) && is_array($data['transactions']) && isset($data['transactions']['data']) && is_array($data['transactions']['data'])) {
            $items = collect($data['transactions']['data'])->map(fn ($tx) => $this->wrapTransaction($tx));
            $data['transactions'] = new LengthAwarePaginator(
                $items,
                (int) ($data['transactions']['total'] ?? $items->count()),
                (int) ($data['transactions']['per_page'] ?? 15),
                (int) ($data['transactions']['current_page'] ?? 1),
                ['path' => LengthAwarePaginator::resolveCurrentPath()]
            );
        } else {
            $data['transactions'] = collect($data['transactions'] ?? [])->map(fn ($tx) => $this->wrapTransaction($tx));
        }

        $data['activeGateways'] = (array) ($data['activeGateways'] ?? []);
        $data['wallet'] = ! empty($data['wallet']) ? $this->wrapItem($data['wallet']) : null;
        $data['balance_credits'] = (int) ($data['balance_credits'] ?? ($data['wallet']?->balance_credits ?? 0));
        $data['cost_per_image'] = (float) ($data['cost_per_image'] ?? ($data['wallet']?->cost_per_image ?? 5.00));
        $data['currency_symbol'] = (string) ($data['currency_symbol'] ?? (env('CURRENCY_SYMBOL') ?: '৳'));

        return $data;
    }

    public function wrapPlan(array|object $plan, ?string $currentPlanSlug = null): CentralPlanDto
    {
        if ($plan instanceof CentralPlanDto) {
            return $plan;
        }

        $attributes = is_array($plan) ? $plan : (array) $plan;
        if ($currentPlanSlug && ! isset($attributes['current_plan_slug'])) {
            $attributes['current_plan_slug'] = $currentPlanSlug;
        }

        return new CentralPlanDto($attributes);
    }

    public function wrapTenant(array|object|null $tenant): ?CentralTenantDto
    {
        if (! $tenant) {
            return null;
        }
        if ($tenant instanceof CentralTenantDto) {
            return $tenant;
        }

        $attributes = is_array($tenant) ? $tenant : (array) $tenant;

        return new CentralTenantDto($attributes);
    }

    public function wrapSmsWallet(array|object|null $wallet): ?CentralSmsWalletDto
    {
        if (! $wallet) {
            return null;
        }
        if ($wallet instanceof CentralSmsWalletDto) {
            return $wallet;
        }

        $attributes = is_array($wallet) ? $wallet : (array) $wallet;

        return new CentralSmsWalletDto($attributes);
    }

    public function wrapTransaction(array|object $tx): Fluent
    {
        $attributes = is_array($tx) ? $tx : (array) $tx;
        if (isset($attributes['created_at']) && is_string($attributes['created_at'])) {
            try {
                $attributes['created_at'] = Carbon::parse($attributes['created_at']);
            } catch (\Throwable) {
            }
        }

        return new Fluent($attributes);
    }

    public function wrapInvoice(array|object $inv): Fluent
    {
        $attributes = is_array($inv) ? $inv : (array) $inv;
        if (isset($attributes['created_at']) && is_string($attributes['created_at'])) {
            try {
                $attributes['created_at'] = Carbon::parse($attributes['created_at']);
            } catch (\Throwable) {
            }
        }
        if (isset($attributes['invoice_date']) && is_string($attributes['invoice_date'])) {
            try {
                $attributes['invoice_date'] = Carbon::parse($attributes['invoice_date']);
            } catch (\Throwable) {
            }
        }
        if (isset($attributes['due_date']) && is_string($attributes['due_date'])) {
            try {
                $attributes['due_date'] = Carbon::parse($attributes['due_date']);
            } catch (\Throwable) {
            }
        }

        return new Fluent($attributes);
    }

    public function wrapItem(array|object $item): Fluent
    {
        if ($item instanceof Fluent) {
            return $item;
        }

        $attributes = is_array($item) ? $item : (array) $item;

        if (! isset($attributes['effective_rate']) && isset($attributes['price'], $attributes['credits']) && (int) $attributes['credits'] > 0) {
            $attributes['effective_rate'] = round((float) $attributes['price'] / (int) $attributes['credits'], 4);
        }

        if (isset($attributes['created_at']) && is_string($attributes['created_at'])) {
            try {
                $attributes['created_at'] = Carbon::parse($attributes['created_at']);
            } catch (\Throwable) {
            }
        }

        return new Fluent($attributes);
    }

    protected function buildFallbackImageWalletData(): array
    {
        return [
            'wallet' => null,
            'balance_credits' => 0,
            'cost_per_image' => 5.00,
            'currency_symbol' => (string) (env('CURRENCY_SYMBOL') ?: '৳'),
            'packages' => collect(),
            'transactions' => collect(),
            'activeGateways' => [],
            'is_stale_cache' => true,
            'gateway_error' => true,
            'gateway_error_message' => 'Central Platform Gateway is temporarily offline. Showing cached state.',
        ];
    }

    protected function buildFallbackSmsWalletData(): array
    {
        return [
            'wallet' => null,
            'balance_credits' => 0,
            'packages' => collect(),
            'transactions' => collect(),
            'activeGateways' => [],
            'is_stale_cache' => true,
        ];
    }

    /**
     * Build self-sufficient local fallback data when Central API is unreachable.
     *
     * @return array<string, mixed>
     */
    protected function buildOfflineSubscriptionDetails(?string $tenantId = null): array
    {
        $tenant = function_exists('tenant') ? tenant() : null;
        $planSlug = (string) ($tenant?->plan ?? config('tenancy.standalone_plan', 'pro'));

        $limits = is_array($tenant?->resource_limits) && ! empty($tenant->resource_limits)
            ? $tenant->resource_limits
            : Tenant::getDefaultLimitsForPlan($planSlug);

        $userCount = class_exists(User::class) && Schema::hasTable('users')
            ? User::count()
            : 1;

        $productCount = class_exists(Product::class) && Schema::hasTable('products')
            ? Product::count()
            : 0;

        $warehouseCount = class_exists(Warehouse::class) && Schema::hasTable('warehouses')
            ? (Schema::hasColumn('warehouses', 'is_active') ? Warehouse::where('is_active', true)->count() : Warehouse::count())
            : 1;

        $orderCount = 0;
        if (class_exists(SalesOrder::class) && Schema::hasTable('sales_orders')) {
            $orderCount = SalesOrder::where('status', '!=', 'cancelled')
                ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->count();
        }

        $maxUsers = ! empty($limits['user_limit']) && (int) $limits['user_limit'] > 0 ? (int) $limits['user_limit'] : null;
        $maxProducts = ! empty($limits['product_limit']) && (int) $limits['product_limit'] > 0 ? (int) $limits['product_limit'] : null;
        $rawWh = $limits['warehouse_limit'] ?? ($limits['outlet_limit'] ?? null);
        $maxWarehouses = ! empty($rawWh) && (int) $rawWh > 0 ? (int) $rawWh : null;
        $maxOrders = ! empty($limits['order_limit']) && (int) $limits['order_limit'] > 0 ? (int) $limits['order_limit'] : null;

        $userPct = $maxUsers ? min(100, (int) round(($userCount / $maxUsers) * 100)) : 0;
        $prodPct = $maxProducts ? min(100, (int) round(($productCount / $maxProducts) * 100)) : 0;
        $whPct = $maxWarehouses ? min(100, (int) round(($warehouseCount / $maxWarehouses) * 100)) : 0;
        $orderPct = $maxOrders ? min(100, (int) round(($orderCount / $maxOrders) * 100)) : 0;

        return [
            'tenant' => $tenant,
            'current_plan' => [
                'name' => ucfirst($planSlug),
                'slug' => $planSlug,
                'price' => 0,
                'billing_period' => 'monthly',
                'max_users' => $maxUsers,
                'max_products' => $maxProducts,
                'max_warehouses' => $maxWarehouses,
                'max_orders_per_month' => $maxOrders,
            ],
            'available_plans' => collect([
                [
                    'name' => 'Standard',
                    'slug' => 'standard',
                    'price' => 999,
                    'price_monthly' => 999,
                    'price_yearly' => 9990,
                    'billing_period' => 'monthly',
                    'max_users' => 3,
                    'max_products' => 500,
                    'max_warehouses' => 1,
                    'max_orders_per_month' => 500,
                ],
                [
                    'name' => 'Pro',
                    'slug' => 'pro',
                    'price' => 1999,
                    'price_monthly' => 1999,
                    'price_yearly' => 19990,
                    'billing_period' => 'monthly',
                    'max_users' => 10,
                    'max_products' => 5000,
                    'max_warehouses' => 5,
                    'max_orders_per_month' => 5000,
                ],
                [
                    'name' => 'Enterprise',
                    'slug' => 'enterprise',
                    'price' => 4999,
                    'price_monthly' => 4999,
                    'price_yearly' => 49990,
                    'billing_period' => 'monthly',
                    'max_users' => 50,
                    'max_products' => 50000,
                    'max_warehouses' => 20,
                    'max_orders_per_month' => 50000,
                ],
            ]),
            'invoices' => collect(),
            'sms_wallet' => null,
            'image_wallet' => null,
            'plan_sms_credits' => 0,
            'activeGateways' => [],
            'metrics' => [
                'users' => [
                    'count' => $userCount,
                    'limit' => $maxUsers,
                    'percent' => $userPct,
                ],
                'products' => [
                    'count' => $productCount,
                    'limit' => $maxProducts,
                    'percent' => $prodPct,
                ],
                'warehouses' => [
                    'count' => $warehouseCount,
                    'limit' => $maxWarehouses,
                    'percent' => $whPct,
                ],
                'orders' => [
                    'count' => $orderCount,
                    'limit' => $maxOrders,
                    'percent' => $orderPct,
                ],
            ],
            'is_stale_cache' => true,
        ];
    }

    public function changePlan(string $planSlug, string $billingPeriod = 'monthly', ?string $tenantId = null): array
    {
        $resolvedId = $tenantId ?: $this->tenantId;

        try {
            $response = $this->client($resolvedId)->post('/api/v1/central/subscription/change-plan', [
                'plan' => $planSlug,
                'billing_period' => $billingPeriod,
            ]);

            return (array) $response->json();
        } catch (\Throwable $e) {
            Log::error('HttpCentralPlatformDriver: changePlan failure: '.$e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to connect to Central Platform: '.$e->getMessage(),
            ];
        }
    }

    public function getInvoicePaymentUrl(int $invoiceId, ?string $tenantId = null): string
    {
        return "{$this->baseUrl}/invoices/{$invoiceId}/payment";
    }

    public function getInvoice(int $invoiceId, ?string $tenantId = null): ?array
    {
        $resolvedId = $tenantId ?: $this->tenantId;

        try {
            $response = $this->client($resolvedId)->get("/api/v1/central/invoices/{$invoiceId}");

            if ($response->successful()) {
                return (array) $response->json('data');
            }
        } catch (\Throwable $e) {
            Log::error("HttpCentralPlatformDriver: getInvoice({$invoiceId}) failure: ".$e->getMessage());
        }

        return null;
    }

    public function purchaseResourceAddon(string $addonType, int $quantity, ?string $tenantId = null): array
    {
        $resolvedId = $tenantId ?: $this->tenantId;

        try {
            $response = $this->client($resolvedId)->post('/api/v1/central/subscription/addons/purchase', [
                'addon_type' => $addonType,
                'quantity' => $quantity,
            ]);

            return (array) $response->json();
        } catch (\Throwable $e) {
            Log::error('HttpCentralPlatformDriver: purchaseResourceAddon failure: '.$e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to connect to Central Platform: '.$e->getMessage(),
            ];
        }
    }

    public function submitSupportRequest(array $payload, ?string $tenantId = null): array
    {
        $resolvedId = $tenantId ?: $this->tenantId;

        try {
            $response = $this->client($resolvedId)->post('/api/v1/central/support/request', $payload);

            return (array) $response->json();
        } catch (\Throwable $e) {
            Log::error('HttpCentralPlatformDriver: submitSupportRequest failure: '.$e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to submit support request: '.$e->getMessage(),
            ];
        }
    }

    public function syncHeartbeat(array $metrics, ?string $tenantId = null): array
    {
        $resolvedId = $tenantId ?: $this->tenantId;

        try {
            $response = $this->client($resolvedId)->post('/api/v1/central/heartbeat', [
                'metrics' => $metrics,
            ]);

            return (array) $response->json();
        } catch (\Throwable $e) {
            Log::error('HttpCentralPlatformDriver: syncHeartbeat failure: '.$e->getMessage());

            return [
                'success' => false,
                'message' => 'Heartbeat sync error: '.$e->getMessage(),
            ];
        }
    }

    public function verifySuperAdminAccess(int $superAdminId, string $tenantId): array
    {
        try {
            $response = $this->client($tenantId)->post('/api/v1/central/auth/verify-super-admin', [
                'super_admin_id' => $superAdminId,
            ]);

            return (array) $response->json();
        } catch (\Throwable $e) {
            Log::error('HttpCentralPlatformDriver: verifySuperAdminAccess failure: '.$e->getMessage());

            return [
                'valid' => false,
                'message' => 'Central authentication gateway error: '.$e->getMessage(),
            ];
        }
    }

    public function verifyPartnerSupportAccess(string $sessionId, int $partnerId, string $tenantId): array
    {
        try {
            $response = $this->client($tenantId)->post('/api/v1/central/auth/verify-partner-support', [
                'session_id' => $sessionId,
                'partner_id' => $partnerId,
            ]);

            return (array) $response->json();
        } catch (\Throwable $e) {
            Log::error('HttpCentralPlatformDriver: verifyPartnerSupportAccess failure: '.$e->getMessage());

            return [
                'valid' => false,
                'message' => 'Central authentication gateway error: '.$e->getMessage(),
            ];
        }
    }
}
