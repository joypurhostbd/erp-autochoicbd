<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\SuperAdmin\Models\BackupDestination;
use App\Modules\SuperAdmin\Models\Plan;
use App\Modules\SuperAdmin\Models\SystemBackup;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Services\TenantUsageService;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class GetTenantAction extends Action
{
    protected TenantUsageService $usageService;

    public function __construct(TenantUsageService $usageService)
    {
        $this->usageService = $usageService;
    }

    public function run(Tenant $tenant, Request $request): array
    {
        $tenant->loadMissing(['domains']);

        $refresh = $request->has('refresh');
        if ($refresh || ! $tenant->usage_stats) {
            $usageStats = $this->usageService->getUsageStats($tenant);
            $tenant->usage_stats = $usageStats;
            $tenant->save();
        } else {
            $usageStats = $tenant->usage_stats ?? $this->usageService->getUsageStats($tenant);
        }

        if (! isset($usageStats) || empty($usageStats)) {
            $usageStats = $this->usageService->getUsageStats($tenant);
        }

        $resourceLimits = $tenant->resource_limits ?? [];
        if (is_string($resourceLimits)) {
            $resourceLimits = json_decode($resourceLimits, true) ?? [];
        }
        if (! is_array($resourceLimits) || empty($resourceLimits)) {
            $resourceLimits = Tenant::getDefaultLimitsForPlan((string) ($tenant->plan ?? Tenant::PLAN_BASIC));
        }
        if (! array_key_exists('outlet_limit', $resourceLimits) && array_key_exists('warehouse_limit', $resourceLimits)) {
            $resourceLimits['outlet_limit'] = $resourceLimits['warehouse_limit'];
        }
        if (! array_key_exists('warehouse_limit', $resourceLimits) && array_key_exists('outlet_limit', $resourceLimits)) {
            $resourceLimits['warehouse_limit'] = $resourceLimits['outlet_limit'];
        }

        $limitViolations = $this->usageService->checkResourceLimits($tenant);
        if (! is_array($limitViolations)) {
            $limitViolations = [];
        }

        // Prepare 6-month revenue trend structure
        $monthsMap = [];
        for ($i = 5; $i >= 0; $i--) {
            $dt = now()->subMonths($i);
            $key = $dt->format('Y-m');
            $monthsMap[$key] = [
                'month' => $dt->format('M Y'),
                'revenue' => 0.0,
                'orders' => 0,
            ];
        }

        $recentOrders = [];

        // Consolidated single tenant database run for revenue trend + recent orders
        try {
            $tenant->run(function () use (&$monthsMap, &$recentOrders) {
                if (! Schema::hasTable('sales_orders')) {
                    return;
                }

                // 1. Optimized Revenue Trend (Single Grouped Query)
                $startDate = now()->subMonths(5)->startOfMonth()->toDateString();
                $driver = app('db')->connection()->getDriverName();
                $periodExpr = match ($driver) {
                    'pgsql' => "to_char(order_date, 'YYYY-MM')",
                    'sqlite' => "strftime('%Y-%m', order_date)",
                    default => "date_format(order_date, '%Y-%m')",
                };

                $monthlyRows = app('db')->table('sales_orders')
                    ->whereNull('deleted_at')
                    ->where('status', '!=', 'cancelled')
                    ->where('order_date', '>=', $startDate)
                    ->selectRaw("{$periodExpr} as ym, coalesce(sum(total_amount), 0) as total_rev, count(*) as total_cnt")
                    ->groupByRaw($periodExpr)
                    ->get();

                foreach ($monthlyRows as $row) {
                    if (isset($monthsMap[$row->ym])) {
                        $monthsMap[$row->ym]['revenue'] = (float) $row->total_rev;
                        $monthsMap[$row->ym]['orders'] = (int) $row->total_cnt;
                    }
                }

                // 2. Optimized Recent Orders (Single Query + Eager Customer Map)
                $orders = app('db')->table('sales_orders')
                    ->whereNull('deleted_at')
                    ->orderBy('created_at', 'desc')
                    ->limit(10)
                    ->select('id', 'order_number', 'total_amount', 'status', 'order_date', 'created_at', 'customer_id')
                    ->get();

                $customerIds = $orders->pluck('customer_id')->filter()->unique()->values();
                $customersMap = collect();

                if ($customerIds->isNotEmpty() && Schema::hasTable('customers')) {
                    $customersMap = app('db')->table('customers')
                        ->whereIn('id', $customerIds)
                        ->whereNull('deleted_at')
                        ->get()
                        ->keyBy('id');
                }

                $recentOrders = $orders->map(function ($order) use ($customersMap) {
                    $customer = $order->customer_id ? $customersMap->get($order->customer_id) : null;
                    $customerName = $customer ? ($customer->name ?? $customer->business_name ?? null) : null;

                    return [
                        'id' => $order->id,
                        'order_number' => $order->order_number ?? 'ORD-'.str_pad((string) $order->id, 6, '0', STR_PAD_LEFT),
                        'total_amount' => (float) ($order->total_amount ?? 0),
                        'status' => $order->status ?? 'pending',
                        'order_date' => $order->order_date ?? $order->created_at ?? null,
                        'created_at' => $order->created_at ?? null,
                        'customer_name' => $customerName,
                    ];
                })->toArray();
            });
        } catch (\Throwable $e) {
            \Log::warning('Failed to fetch tenant analytics for '.$tenant->id.': '.$e->getMessage());
        }

        $revenueTrend = array_values($monthsMap);

        // Load all active plans for plan upgrade/downgrade selector
        $allPlans = Plan::active()->orderBy('sort_order')->get();

        // Load other tenants owned by the same central user
        $otherTenants = $tenant->user_id
            ? Tenant::where('user_id', $tenant->user_id)->where('id', '!=', $tenant->id)->with('domains')->get()
            : collect([]);

        // Load recent isolated system backups for this tenant
        $recentTenantBackups = SystemBackup::where('tenant_id', $tenant->id)
            ->orderBy('id', 'desc')
            ->take(4)
            ->get();

        // Load active centralized storage destinations & current destination
        $activeStorageDestinations = BackupDestination::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();

        $currentDestination = $tenant->getActiveStorageDestination();

        return [
            'tenant' => $tenant,
            'usageStats' => $usageStats,
            'resourceLimits' => $resourceLimits,
            'limitViolations' => $limitViolations,
            'revenueTrend' => $revenueTrend,
            'recentOrders' => $recentOrders,
            'allPlans' => $allPlans,
            'otherTenants' => $otherTenants,
            'recentTenantBackups' => $recentTenantBackups,
            'activeStorageDestinations' => $activeStorageDestinations,
            'currentDestination' => $currentDestination,
        ];
    }

    public function htmlResponse($data = null)
    {
        return view('super-admin.tenant-details', $data ?? []);
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json(['data' => $data], $status);
    }
}
