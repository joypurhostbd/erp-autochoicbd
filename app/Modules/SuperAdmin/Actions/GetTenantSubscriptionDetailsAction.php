<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\Accounting\Models\Invoice;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Product\Models\Product;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\SuperAdmin\Models\Plan;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Models\TenantImageWallet;
use App\Modules\SuperAdmin\Models\TenantSmsWallet;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Schema;

class GetTenantSubscriptionDetailsAction extends Action
{
    /**
     * Get complete subscription details, usage metrics, and central invoices for a tenant.
     *
     * @return array<string, mixed>
     */
    public function run(?string $tenantId = null): array
    {
        $resolvedTenantId = $tenantId ?: (function_exists('tenant') && tenant() ? (string) tenant('id') : null);

        $tenant = null;
        if ($resolvedTenantId) {
            $tenant = Tenant::on('central')->with(['domains', 'subscriptions.plan'])->find($resolvedTenantId);
        }

        // Fetch Current Plan
        $currentPlan = null;
        if ($tenant && ! empty($tenant->plan)) {
            $currentPlan = Plan::on('central')->where('slug', $tenant->plan)->first();
        }

        // Fetch Available Plans
        $availablePlans = Plan::on('central')->where('is_active', true)->orderBy('price')->get();

        // Fetch Invoices for this tenant
        $invoices = collect();
        if ($tenant) {
            $invoices = Invoice::on('central')
                ->where('tenant_id', $tenant->id)
                ->orderByDesc('created_at')
                ->limit(10)
                ->get();
        }

        // Calculate Live Tenant DB Resource Usages
        $userCount = Schema::hasTable('users') ? User::count() : 1;
        $productCount = (class_exists(Product::class) && Schema::hasTable('products')) ? Product::count() : 0;
        $warehouseCount = (class_exists(Warehouse::class) && Schema::hasTable('warehouses'))
            ? (Schema::hasColumn('warehouses', 'is_active') ? Warehouse::where('is_active', true)->count() : Warehouse::count())
            : 1;

        $monthlyOrdersCount = 0;
        if (class_exists(SalesOrder::class) && Schema::hasTable('sales_orders')) {
            $monthlyOrdersCount = SalesOrder::where('status', '!=', 'cancelled')
                ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->count();
        }

        // Resolve Resource Limits (normalize non-positive values to null representing Unlimited)
        $customLimits = is_array($tenant?->resource_limits) ? $tenant->resource_limits : [];
        $rawUsers = $customLimits['user_limit'] ?? ($currentPlan->max_users ?? null);
        $rawProducts = $customLimits['product_limit'] ?? ($currentPlan->max_products ?? null);
        $rawWarehouses = $customLimits['warehouse_limit'] ?? ($customLimits['outlet_limit'] ?? ($currentPlan->max_warehouses ?? 1));
        $rawOrders = $customLimits['order_limit'] ?? ($currentPlan->max_orders_per_month ?? null);

        $maxUsers = ($rawUsers !== null && (int) $rawUsers > 0) ? (int) $rawUsers : null;
        $maxProducts = ($rawProducts !== null && (int) $rawProducts > 0) ? (int) $rawProducts : null;
        $maxWarehouses = ($rawWarehouses !== null && (int) $rawWarehouses > 0) ? (int) $rawWarehouses : null;
        $maxOrders = ($rawOrders !== null && (int) $rawOrders > 0) ? (int) $rawOrders : null;

        // Calculate percentages
        $userPercent = $maxUsers ? min(100, round(($userCount / $maxUsers) * 100)) : 0;
        $productPercent = $maxProducts ? min(100, round(($productCount / $maxProducts) * 100)) : 0;
        $warehousePercent = $maxWarehouses ? min(100, round(($warehouseCount / $maxWarehouses) * 100)) : 0;
        $orderPercent = $maxOrders ? min(100, round(($monthlyOrdersCount / $maxOrders) * 100)) : 0;

        // Fetch central SMS wallet for this tenant
        $smsWallet = null;
        if ($tenant && Schema::connection('central')->hasTable('tenant_sms_wallets')) {
            $smsWallet = TenantSmsWallet::on('central')
                ->where('tenant_id', $tenant->id)
                ->first();
        }

        // Fetch central Image & AI Studio wallet for this tenant
        $imageWallet = null;
        if ($tenant && Schema::connection('central')->hasTable('tenant_image_wallets')) {
            $imageWallet = TenantImageWallet::on('central')
                ->where('tenant_id', $tenant->id)
                ->first();
        }

        return [
            'tenant' => $tenant,
            'current_plan' => $currentPlan,
            'available_plans' => $availablePlans,
            'invoices' => $invoices,
            'sms_wallet' => $smsWallet,
            'image_wallet' => $imageWallet,
            'plan_sms_credits' => (int) ($currentPlan->default_sms_credits ?? 0),
            'metrics' => [
                'users' => [
                    'count' => $userCount,
                    'limit' => $maxUsers,
                    'percent' => $userPercent,
                ],
                'products' => [
                    'count' => $productCount,
                    'limit' => $maxProducts,
                    'percent' => $productPercent,
                ],
                'warehouses' => [
                    'count' => $warehouseCount,
                    'limit' => $maxWarehouses,
                    'percent' => $warehousePercent,
                ],
                'orders' => [
                    'count' => $monthlyOrdersCount,
                    'limit' => $maxOrders,
                    'percent' => $orderPercent,
                ],
            ],
        ];
    }
}
