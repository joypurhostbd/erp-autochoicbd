<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Commands;

use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Product\Models\Product;
use App\Modules\Sales\Models\SalesOrder;
use App\Ship\Services\CentralPlatform\Contracts\CentralPlatformClientInterface;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class SyncTenantCentralStatusCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'tenant:sync-central-status {--tenant= : Optional tenant ID override}';

    /**
     * The console command description.
     */
    protected $description = 'Synchronize dedicated tenant metrics and receive latest licensing, quota, and wallet status from Central Platform';

    /**
     * Execute the console command.
     */
    public function handle(CentralPlatformClientInterface $client): int
    {
        $tenantId = $this->option('tenant') ?: (function_exists('tenant') && tenant() ? (string) tenant('id') : config('central.tenant_id'));

        $this->info("Collecting local metrics for tenant [{$tenantId}]...");

        $userCount = Schema::hasTable('users') ? User::count() : 1;
        $productCount = (class_exists(Product::class) && Schema::hasTable('products')) ? Product::count() : 0;
        $warehouseCount = (class_exists(Warehouse::class) && Schema::hasTable('warehouses'))
            ? Warehouse::where('is_active', true)->count()
            : 1;

        $monthlyOrders = 0;
        if (class_exists(SalesOrder::class) && Schema::hasTable('sales_orders')) {
            $monthlyOrders = SalesOrder::where('status', '!=', 'cancelled')
                ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->count();
        }

        $metrics = [
            'users_count' => $userCount,
            'products_count' => $productCount,
            'warehouses_count' => $warehouseCount,
            'monthly_orders_count' => $monthlyOrders,
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
        ];

        $this->line("Metrics: Users={$userCount}, Products={$productCount}, Warehouses={$warehouseCount}, Orders={$monthlyOrders}");

        $response = $client->syncHeartbeat($metrics, $tenantId ?: null);

        if (! ($response['success'] ?? false)) {
            $this->error('Failed to sync with Central: '.($response['message'] ?? 'Unknown error'));

            return Command::FAILURE;
        }

        $status = $response['status'] ?? [];
        $this->info('Successfully synchronized with Central Platform!');
        $this->table(
            ['Key', 'Value'],
            [
                ['Tenant ID', $status['tenant_id'] ?? $tenantId],
                ['Active', ($status['is_active'] ?? false) ? 'Yes' : 'No'],
                ['Suspended', ($status['is_suspended'] ?? false) ? 'Yes' : 'No'],
                ['Plan', $status['plan'] ?? 'N/A'],
                ['Image Credits', $status['wallets']['image_credits'] ?? 0],
                ['SMS Credits', $status['wallets']['sms_credits'] ?? 0],
            ]
        );

        return Command::SUCCESS;
    }
}
