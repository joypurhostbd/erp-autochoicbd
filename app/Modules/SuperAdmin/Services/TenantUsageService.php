<?php

namespace App\Modules\SuperAdmin\Services;

use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Support\Facades\DB;

class TenantUsageService
{
    /**
     * Get usage statistics for a tenant.
     */
    public function getUsageStats(Tenant $tenant): array
    {
        try {
            $stats = [];

            // Use tenant->run() to properly access tenant database
            $defaultStats = $this->getDefaultStats();
            $tenant->run(function () use (&$stats, $defaultStats) {
                // Optimized single-query table registry check
                $driver = DB::connection()->getDriverName();
                if ($driver === 'pgsql') {
                    $tableRows = DB::select("SELECT relname as tname FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace WHERE n.nspname = current_schema() AND c.relkind IN ('r', 'p')");
                } elseif ($driver === 'sqlite') {
                    $tableRows = DB::select("SELECT name as tname FROM sqlite_master WHERE type='table'");
                } else {
                    $tableRows = DB::select('SHOW TABLES');
                }
                $existingTables = [];
                foreach ($tableRows as $row) {
                    $vals = array_values((array) $row);
                    if (! empty($vals[0])) {
                        $existingTables[$vals[0]] = true;
                    }
                }
                $hasTable = fn (string $name) => isset($existingTables[$name]);

                // Check if database exists and has users table
                if (! $hasTable('users')) {
                    $stats = $defaultStats;

                    return;
                }

                // Basic counts
                $stats['users'] = DB::table('users')->count();

                // Products count (if table exists)
                $stats['products'] = $hasTable('products')
                    ? DB::table('products')->whereNull('deleted_at')->count()
                    : 0;

                // Customers count (if table exists)
                $stats['customers'] = $hasTable('customers')
                    ? DB::table('customers')->whereNull('deleted_at')->count()
                    : 0;

                // Warehouses count (if table exists)
                $stats['warehouses'] = $hasTable('warehouses')
                    ? DB::table('warehouses')->where('is_active', true)->count()
                    : 0;

                // Employees count (if table exists)
                $stats['employees'] = $hasTable('employees')
                    ? DB::table('employees')->whereNull('deleted_at')->count()
                    : 0;

                // Categories count (if table exists)
                $stats['categories'] = $hasTable('categories')
                    ? DB::table('categories')->whereNull('deleted_at')->count()
                    : 0;

                // Suppliers count (if table exists)
                $stats['suppliers'] = $hasTable('suppliers')
                    ? DB::table('suppliers')->whereNull('deleted_at')->count()
                    : 0;

                // Coupons count (if table exists)
                $stats['coupons'] = $hasTable('coupons')
                    ? DB::table('coupons')->whereNull('deleted_at')->where('is_active', true)->count()
                    : 0;

                // Sales orders count (if table exists)
                $stats['sales_orders'] = $hasTable('sales_orders')
                    ? DB::table('sales_orders')->whereNull('deleted_at')->count()
                    : 0;

                // Purchase orders count (if table exists)
                $stats['purchase_orders'] = $hasTable('purchase_orders')
                    ? DB::table('purchase_orders')->whereNull('deleted_at')->count()
                    : 0;

                // Revenue and order statistics (if sales_orders table exists)
                if ($hasTable('sales_orders')) {
                    $validStatuses = ['completed', 'pending', 'processing', 'refunded'];

                    // Single query for total revenue & count
                    $totals = DB::table('sales_orders')
                        ->whereNull('deleted_at')
                        ->whereIn('status', $validStatuses)
                        ->selectRaw('coalesce(sum(total_amount), 0) as rev, count(*) as cnt')
                        ->first();

                    $stats['total_revenue'] = (float) ($totals->rev ?? 0);
                    $stats['total_orders'] = (int) ($totals->cnt ?? 0);

                    // Single query for monthly revenue & count
                    $monthlyTotals = DB::table('sales_orders')
                        ->whereNull('deleted_at')
                        ->whereIn('status', $validStatuses)
                        ->where(function ($q) {
                            $q->where(function ($q2) {
                                $q2->whereNotNull('order_date')
                                    ->whereMonth('order_date', now()->month)
                                    ->whereYear('order_date', now()->year);
                            })->orWhere(function ($q2) {
                                $q2->whereNull('order_date')
                                    ->whereMonth('created_at', now()->month)
                                    ->whereYear('created_at', now()->year);
                            });
                        })
                        ->selectRaw('coalesce(sum(total_amount), 0) as rev, count(*) as cnt')
                        ->first();

                    $stats['monthly_revenue'] = (float) ($monthlyTotals->rev ?? 0);
                    $stats['monthly_orders'] = (int) ($monthlyTotals->cnt ?? 0);

                    // Last activity from any table
                    $lastOrder = DB::table('sales_orders')
                        ->whereNull('deleted_at')
                        ->latest('created_at')
                        ->value('created_at');

                    $lastUser = DB::table('users')
                        ->latest('created_at')
                        ->value('created_at');

                    $stats['last_activity'] = $lastOrder && $lastUser
                        ? max($lastOrder, $lastUser)
                        : ($lastOrder ?? $lastUser ?? null);
                } else {
                    $stats['total_revenue'] = 0;
                    $stats['total_orders'] = 0;
                    $stats['monthly_revenue'] = 0;
                    $stats['monthly_orders'] = 0;
                    $stats['last_activity'] = null;
                }
            });

            // If stats is still empty, return default stats
            if (empty($stats)) {
                return $this->getDefaultStats();
            }

            return $stats;
        } catch (\Exception $e) {
            \Log::warning('Failed to get usage stats for tenant '.$tenant->id, [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // If database doesn't exist or error occurs, return default stats
            return $this->getDefaultStats();
        }
    }

    /**
     * Get default stats when database is not accessible.
     */
    public function getDefaultStats(): array
    {
        return [
            'users' => 0,
            'products' => 0,
            'customers' => 0,
            'warehouses' => 0,
            'employees' => 0,
            'categories' => 0,
            'suppliers' => 0,
            'coupons' => 0,
            'sales_orders' => 0,
            'purchase_orders' => 0,
            'total_revenue' => 0,
            'total_orders' => 0,
            'monthly_revenue' => 0,
            'monthly_orders' => 0,
            'last_activity' => null,
        ];
    }

    /**
     * Update cached usage stats for a tenant.
     */
    public function updateCachedStats(Tenant $tenant): void
    {
        $stats = $this->getUsageStats($tenant);
        Tenant::on('central')->where('id', $tenant->id)->update([
            'usage_stats' => is_array($stats) ? json_encode($stats) : $stats,
            'updated_at' => now(),
        ]);
        $tenant->usage_stats = $stats;
    }

    /**
     * Check if tenant is within resource limits.
     */
    public function checkResourceLimits(Tenant $tenant): array
    {
        $limits = $this->normalizeResourceLimits($tenant->resource_limits ?? []);
        if (empty($limits)) {
            $limits = Tenant::getDefaultLimitsForPlan((string) ($tenant->plan ?? Tenant::PLAN_BASIC));
        }
        if (! array_key_exists('outlet_limit', $limits) && array_key_exists('warehouse_limit', $limits)) {
            $limits['outlet_limit'] = $limits['warehouse_limit'];
        }
        if (! array_key_exists('warehouse_limit', $limits) && array_key_exists('outlet_limit', $limits)) {
            $limits['warehouse_limit'] = $limits['outlet_limit'];
        }
        // Use fresh stats for enforcement to avoid stale cached usage.
        $stats = $this->getUsageStats($tenant);

        $violations = [];

        if (isset($limits['user_limit']) && $stats['users'] > $limits['user_limit']) {
            $violations[] = "Users limit exceeded: {$stats['users']} / {$limits['user_limit']}";
        }

        if (isset($limits['product_limit']) && $stats['products'] > $limits['product_limit']) {
            $violations[] = "Products limit exceeded: {$stats['products']} / {$limits['product_limit']}";
        }

        // Check both warehouse_limit and outlet_limit (for backward compatibility)
        $warehouseLimit = $limits['warehouse_limit'] ?? $limits['outlet_limit'] ?? null;
        if ($warehouseLimit !== null && $stats['warehouses'] > $warehouseLimit) {
            $violations[] = "Warehouses limit exceeded: {$stats['warehouses']} / {$warehouseLimit}";
        }

        if (isset($limits['order_limit']) && $stats['monthly_orders'] > $limits['order_limit']) {
            $violations[] = "Monthly orders limit exceeded: {$stats['monthly_orders']} / {$limits['order_limit']}";
        }

        return $violations;
    }

    protected function normalizeResourceLimits($value): array
    {
        if (is_array($value)) {
            $nonEmpty = array_filter($value, static fn ($v) => $v !== null && $v !== '');

            return empty($nonEmpty) ? [] : $value;
        }

        if ($value === null || $value === '') {
            return [];
        }

        $decoded = $value;
        for ($i = 0; $i < 6; $i++) {
            if (is_array($decoded)) {
                break;
            }
            if (! is_string($decoded)) {
                break;
            }

            $candidate = json_decode($decoded, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $decoded = $candidate;

                continue;
            }

            $stripped = stripcslashes($decoded);
            if ($stripped === $decoded) {
                break;
            }
            $decoded = $stripped;
        }

        if (! is_array($decoded)) {
            return [];
        }

        $nonEmpty = array_filter($decoded, static fn ($v) => $v !== null && $v !== '');

        return empty($nonEmpty) ? [] : $decoded;
    }
}
