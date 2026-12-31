<?php

namespace App\Providers;

use App\Modules\Crm\Services\CustomerService;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Product\Models\Product;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Reports\Contracts\ProfitRepositoryInterface;
use App\Modules\Reports\Repositories\ProfitRepository;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Services\SalesRevenueService;
use App\Modules\Settings\Models\Setting;
use App\Modules\SuperAdmin\Models\SupportRequest;
use App\Modules\SuperAdmin\Models\SystemNotification;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Services\DocumentationAccessService;
use App\Modules\SuperAdmin\Services\TenantDocumentationRegistry;
use App\Modules\SuperAdmin\Services\TenantUsageService;
use App\Ship\Services\CentralPlatform\CentralPlatformManager;
use App\Ship\Services\CentralPlatform\Contracts\CentralPlatformClientInterface;
use App\Ship\Tenancy\Resolvers\StandaloneDomainTenantResolver;
use App\Tenancy\Resolvers\NormalizedDomainTenantResolver;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Stancl\Tenancy\Resolvers\DomainTenantResolver;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        if (file_exists(app_path('Support/helpers.php'))) {
            require_once app_path('Support/helpers.php');
        }

        if (config('tenancy.standalone_mode')) {
            $this->app->singleton(
                DomainTenantResolver::class,
                StandaloneDomainTenantResolver::class
            );
        } else {
            $this->app->singleton(
                DomainTenantResolver::class,
                NormalizedDomainTenantResolver::class
            );
        }

        $this->app->bind(
            ProfitRepositoryInterface::class,
            ProfitRepository::class
        );

        $this->app->singleton(
            CentralPlatformClientInterface::class,
            CentralPlatformManager::class
        );

        // Backward-compatible bindings for legacy namespaces
        $this->app->bind('App\Services\CustomerService', CustomerService::class);
        $this->app->bind('App\Services\SalesRevenueService', SalesRevenueService::class);
        $this->app->bind('App\Services\DocumentationAccessService', DocumentationAccessService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Set default timezone to Bangladesh (Asia/Dhaka)
        date_default_timezone_set(config('app.timezone', 'Asia/Dhaka'));
        Carbon::setLocale(config('app.locale', 'en'));

        // Use Tailwind CSS for pagination across the application
        Paginator::useTailwind();

        // Polymorphic relation mapping for standard ERP modular entities
        Relation::morphMap([
            'opening_stock' => Product::class,
            'sales_order' => SalesOrder::class,
            'purchase_order' => PurchaseOrder::class,
            'App\Models\SalesOrder' => SalesOrder::class,
            'App\Models\PurchaseOrder' => PurchaseOrder::class,
            'App\Models\Product' => Product::class,
            'App\Models\StockLedger' => StockLedger::class,
        ]);
        // Register Blade directives for permission checks
        \Blade::if('hasPermission', function ($permission) {
            return auth()->check() && auth()->user()->hasPermission($permission);
        });

        \Blade::if('hasAnyPermission', function ($permissions) {
            if (! auth()->check()) {
                return false;
            }
            $permissionsArray = is_array($permissions) ? $permissions : [$permissions];

            return auth()->user()->hasAnyPermission($permissionsArray);
        });

        \Blade::if('hasRole', function ($role) {
            return auth()->check() && auth()->user()->hasRole($role);
        });

        \Blade::if('hasAnyRole', function ($roles) {
            if (! auth()->check()) {
                return false;
            }
            $rolesArray = is_array($roles) ? $roles : [$roles];

            return auth()->user()->hasAnyRole($rolesArray);
        });

        // Check if tenant has access to a module
        \Blade::if('canModule', function ($moduleSlug) {
            $tenant = tenant();
            if (! $tenant) {
                return false;
            }

            // If tenant has no plan, return false
            if (! $tenant->plan) {
                return false;
            }

            // Enterprise plan has all modules
            if ($tenant->plan === 'enterprise') {
                return true;
            }

            try {
                return $tenant->hasModule($moduleSlug);
            } catch (\Exception $e) {
                // Log error but don't break the page
                \Log::error('Error checking module access: '.$e->getMessage());

                return false;
            }
        });

        // Check if tenant has Enterprise plan
        \Blade::if('hasEnterprisePlan', function () {
            $tenant = tenant();

            return $tenant && $tenant->plan === 'enterprise';
        });

        // Share store currency and default tax with all views in tenant context (full extent of tenant)
        View::composer('*', function ($view) {
            $tenant = tenant();
            if ($tenant) {
                $isCaptiveRenewal = method_exists($tenant, 'isCaptiveRenewal') && $tenant->isCaptiveRenewal();
                $isGracePeriod = method_exists($tenant, 'isInGracePeriod') && $tenant->isInGracePeriod();
                $isComplianceReadOnly = (bool) Setting::getValue('read_only_compliance_mode', false);
                $isReadOnly = (bool) config('app.demo_mode', false) || $isComplianceReadOnly || $isGracePeriod || $isCaptiveRenewal;

                $view->with([
                    'readOnlyComplianceMode' => $isReadOnly,
                    'isSubscriptionGracePeriod' => $isGracePeriod,
                    'isCaptiveRenewal' => $isCaptiveRenewal,
                    'graceDaysRemaining' => $isGracePeriod && method_exists($tenant, 'getGraceDaysRemaining') ? $tenant->getGraceDaysRemaining() : 0,
                    'subscriptionEndsAt' => $tenant->subscription_ends_at,
                    'storeCurrency' => Setting::getValue('currency', 'BDT'),
                    'storeDefaultTaxRate' => (float) Setting::getValue('default_tax_rate', 0),
                    // Loyalty defaults: disabled (0) until explicitly configured
                    'loyaltyPointsEarnRate' => (float) Setting::getValue('loyalty_points_earn_rate', 0.0),
                    'loyaltyPointsRedeemRate' => (float) Setting::getValue('loyalty_points_redeem_rate', 0.0),
                    'storeName' => Setting::getValue('store_name', ''),
                    'storeLogoPath' => Setting::getValue('store_logo_path', ''),
                    'storeFaviconPath' => Setting::getValue('store_favicon_path', ''),
                    'storeWatermarkPath' => Setting::getValue('store_watermark_path', ''),
                    'storeAddress' => Setting::getValue('store_address', ''),
                    'storePhone' => Setting::getValue('store_phone', ''),
                    'storeEmail' => Setting::getValue('store_email', ''),
                    'storeWebsite' => Setting::getValue('store_website', ''),
                    'managerPinLockTimeoutSeconds' => (int) Setting::getValue('manager_pin_lock_timeout', 15),
                ]);
            } else {
                $view->with([
                    'readOnlyComplianceMode' => false,
                    'isSubscriptionGracePeriod' => false,
                    'isCaptiveRenewal' => false,
                    'graceDaysRemaining' => 0,
                    'subscriptionEndsAt' => null,
                    'storeCurrency' => 'BDT',
                    // Default loyalty config when no tenant: 0 (off)
                    'loyaltyPointsEarnRate' => 0.0,
                    'loyaltyPointsRedeemRate' => 0.0,
                    'managerPinLockTimeoutSeconds' => 15,
                    'storeDefaultTaxRate' => 0.0,
                    'storeName' => '',
                    'storeLogoPath' => '',
                    'storeFaviconPath' => '',
                    'storeAddress' => '',
                    'storePhone' => '',
                    'storeEmail' => '',
                    'storeWebsite' => '',
                ]);
            }
        });

        // Share notification data for topbar (only in tenant context)
        View::composer('layouts.app', function ($view) {
            $notificationCount = 0;
            $lowStockProducts = collect();
            $pendingPOs = collect();
            $systemNotifications = collect();
            $lowStockCount = 0;
            $pendingPOCount = 0;
            $systemUnreadCount = 0;
            if (tenant()) {
                $lowStockProducts = Product::where('track_inventory', true)
                    ->whereNotNull('min_stock_level')
                    ->whereColumn('stock_quantity', '<=', 'min_stock_level')
                    ->orderByRaw('stock_quantity - min_stock_level ASC')
                    ->take(5)
                    ->get(['id', 'name', 'sku', 'stock_quantity', 'min_stock_level', 'unit']);
                $pendingPOs = PurchaseOrder::whereIn('status', [
                    PurchaseOrder::STATUS_PENDING,
                    PurchaseOrder::STATUS_APPROVED,
                    PurchaseOrder::STATUS_PARTIALLY_RECEIVED,
                ])->orderBy('expected_delivery_date')->take(5)->get(['id', 'po_number', 'status', 'expected_delivery_date', 'payment_due_date', 'total_amount', 'due_amount']);
                $lowStockCount = Product::where('track_inventory', true)
                    ->whereNotNull('min_stock_level')
                    ->whereColumn('stock_quantity', '<=', 'min_stock_level')
                    ->count();
                $pendingPOCount = PurchaseOrder::whereIn('status', [
                    PurchaseOrder::STATUS_PENDING,
                    PurchaseOrder::STATUS_APPROVED,
                    PurchaseOrder::STATUS_PARTIALLY_RECEIVED,
                ])->count();
                if (Schema::hasTable('system_notifications')) {
                    $systemNotifications = SystemNotification::query()
                        ->where(function ($query) {
                            $query->whereNull('expires_at')
                                ->orWhere('expires_at', '>=', now());
                        })
                        ->latest('id')
                        ->take(5)
                        ->get(['id', 'type', 'title', 'message', 'action_url', 'is_read', 'created_at']);

                    $systemUnreadCount = SystemNotification::query()
                        ->where('is_read', false)
                        ->where(function ($query) {
                            $query->whereNull('expires_at')
                                ->orWhere('expires_at', '>=', now());
                        })
                        ->count();
                }

                $notificationCount = $lowStockCount + min($pendingPOCount, 99) + min($systemUnreadCount, 99);
            }
            $clockTimezone = config('app.timezone', 'Asia/Dhaka');
            $clock24Hour = true;
            $dateFormat = 'd M Y';
            $headerClockVisible = true;
            $headerDateVisible = true;
            if (tenant()) {
                $clockTimezone = Setting::getValue('timezone', $clockTimezone);
                $clock24Hour = (bool) Setting::getValue('clock_24_hour', true);
                $dateFormat = Setting::getValue('date_format', 'd M Y');
                $headerClockVisible = (bool) Setting::getValue('header_clock_visible', true);
                $headerDateVisible = (bool) Setting::getValue('header_date_visible', true);
            }
            $showTenantDocumentation = app(TenantDocumentationRegistry::class)->shouldShowInSidebar();

            $view->with([
                'topbarNotificationCount' => $notificationCount,
                'topbarLowStockProducts' => $lowStockProducts,
                'topbarPendingPOs' => $pendingPOs,
                'topbarSystemNotifications' => $systemNotifications,
                'topbarLowStockCount' => $lowStockCount,
                'topbarPendingPOCount' => $pendingPOCount,
                'topbarSystemUnreadCount' => $systemUnreadCount,
                'clockTimezone' => $clockTimezone,
                'clock24Hour' => $clock24Hour,
                'dateFormat' => $dateFormat,
                'headerClockVisible' => $headerClockVisible,
                'headerDateVisible' => $headerDateVisible,
                'showTenantDocumentation' => $showTenantDocumentation,
            ]);
        });

        View::composer('layouts.super-admin', function ($view) {
            $renewalDays = 7;
            $threshold = 90;
            $renewalCount = 0;
            $newSubscriptionDays = 7;
            $newSubscriptionCount = 0;
            $resourceCount = 0;
            $supportOpenCount = 0;
            $renewalPreview = collect();
            $newSubscriptionPreview = collect();
            $resourcePreview = collect();
            $supportPreview = collect();

            try {
                if (Schema::connection('central')->hasTable('tenants')) {
                    $today = now()->startOfDay();
                    $target = now()->copy()->addDays($renewalDays)->endOfDay();

                    $renewalTenants = Tenant::query()
                        ->where('is_active', true)
                        ->where('is_suspended', false)
                        ->whereNotNull('contact_email')
                        ->where('contact_email', '!=', '')
                        ->whereNotNull('subscription_ends_at')
                        ->whereBetween('subscription_ends_at', [$today, $target])
                        ->orderBy('subscription_ends_at')
                        ->get(['id', 'subscription_ends_at', 'contact_email']);

                    $renewalCount = $renewalTenants->count();
                    $renewalPreview = $renewalTenants
                        ->take(5)
                        ->map(function ($tenant) use ($today) {
                            $daysLeft = max(0, $today->diffInDays($tenant->subscription_ends_at, false));

                            return [
                                'id' => (string) $tenant->id,
                                'contact_email' => (string) ($tenant->contact_email ?? ''),
                                'subscription_ends_at' => optional($tenant->subscription_ends_at)->format('Y-m-d'),
                                'days_left' => $daysLeft,
                            ];
                        });

                    $newSubscriptionTenants = Tenant::query()
                        ->where('is_active', true)
                        ->where('is_suspended', false)
                        ->where('created_at', '>=', now()->subDays($newSubscriptionDays))
                        ->orderByDesc('created_at')
                        ->get(['id', 'plan', 'contact_email', 'created_at']);

                    $newSubscriptionCount = $newSubscriptionTenants->count();
                    $newSubscriptionPreview = $newSubscriptionTenants
                        ->take(5)
                        ->map(function ($tenant) {
                            return [
                                'id' => (string) $tenant->id,
                                'plan' => (string) ($tenant->plan ?? '-'),
                                'contact_email' => (string) ($tenant->contact_email ?? ''),
                                'created_at_human' => optional($tenant->created_at)->diffForHumans(),
                            ];
                        });

                    $tenants = Tenant::query()
                        ->where('is_active', true)
                        ->where('is_suspended', false)
                        ->whereNotNull('contact_email')
                        ->where('contact_email', '!=', '')
                        ->get(['id', 'plan', 'resource_limits', 'usage_stats']);

                    $usageService = app(TenantUsageService::class);

                    foreach ($tenants as $tenant) {
                        $limits = is_array($tenant->resource_limits) && ! empty($tenant->resource_limits)
                            ? $tenant->resource_limits
                            : Tenant::getDefaultLimitsForPlan((string) ($tenant->plan ?? Tenant::PLAN_BASIC));

                        $stats = is_array($tenant->usage_stats) && ! empty($tenant->usage_stats)
                            ? $tenant->usage_stats
                            : $usageService->getUsageStats($tenant);

                        $pairs = [
                            ['users', 'user_limit', 'Users'],
                            ['products', 'product_limit', 'Products'],
                            ['warehouses', 'warehouse_limit', 'Warehouses'],
                            ['monthly_orders', 'order_limit', 'Monthly Orders'],
                        ];

                        $hit = false;
                        $topMetric = '';
                        $maxPercent = 0;
                        foreach ($pairs as [$statKey, $limitKey, $label]) {
                            $limit = (int) ($limits[$limitKey] ?? 0);
                            if ($limit <= 0) {
                                continue;
                            }

                            $used = (int) ($stats[$statKey] ?? 0);
                            $percent = (int) floor(($used / max($limit, 1)) * 100);
                            if ($percent > $maxPercent) {
                                $maxPercent = $percent;
                                $topMetric = "{$label}: {$used}/{$limit} ({$percent}%)";
                            }
                            if ($percent >= $threshold) {
                                $hit = true;
                            }
                        }

                        if ($hit) {
                            $resourceCount++;
                            if ($resourcePreview->count() < 5) {
                                $resourcePreview->push([
                                    'id' => (string) $tenant->id,
                                    'contact_email' => (string) ($tenant->contact_email ?? ''),
                                    'top_metric' => $topMetric,
                                    'max_percent' => $maxPercent,
                                ]);
                            }
                        }
                    }
                }

                if (Schema::connection('central')->hasTable('support_requests')) {
                    $supportOpenCount = SupportRequest::query()
                        ->where('status', 'open')
                        ->count();

                    $supportPreview = SupportRequest::query()
                        ->where('status', 'open')
                        ->latest('id')
                        ->take(5)
                        ->get(['id', 'tenant_id', 'subject', 'requester_email', 'created_at'])
                        ->map(function ($item) {
                            return [
                                'id' => (int) $item->id,
                                'tenant_id' => (string) $item->tenant_id,
                                'subject' => (string) $item->subject,
                                'requester_email' => (string) ($item->requester_email ?? ''),
                                'created_at_human' => optional($item->created_at)->diffForHumans(),
                            ];
                        });
                }
            } catch (\Throwable $e) {
                $renewalCount = 0;
                $newSubscriptionCount = 0;
                $resourceCount = 0;
                $supportOpenCount = 0;
                $renewalPreview = collect();
                $newSubscriptionPreview = collect();
                $resourcePreview = collect();
                $supportPreview = collect();
            }

            $view->with([
                'superAdminNotificationBadgeCount' => $renewalCount + $newSubscriptionCount + $resourceCount + $supportOpenCount,
                'superAdminRenewalAlertCount' => $renewalCount,
                'superAdminNewSubscriptionAlertCount' => $newSubscriptionCount,
                'superAdminResourceAlertCount' => $resourceCount,
                'superAdminSupportOpenCount' => $supportOpenCount,
                'superAdminRenewalPreview' => $renewalPreview,
                'superAdminNewSubscriptionPreview' => $newSubscriptionPreview,
                'superAdminResourcePreview' => $resourcePreview,
                'superAdminSupportPreview' => $supportPreview,
            ]);
        });
    }
}
