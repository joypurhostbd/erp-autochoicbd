<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Commands;

use App\Modules\Inventory\Actions\ReconcileProductInventoryAction;
use App\Modules\Product\Models\Product;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Console\Command;

class ReconcileInventoryCommand extends Command
{
    protected $signature = 'inventory:reconcile 
                            {--product= : Specific product ID to reconcile}
                            {--tenant= : Specific tenant ID to switch to}
                            {--fix : Automatically fix and synchronize mismatched stock, batches, and serials}';

    /**
     * @var array<int, string>
     */
    protected $aliases = [
        'tenants:inventory:reconcile',
    ];

    protected $description = 'Audit and reconcile stock, batch, and serial number synchronization across products.';

    public function handle(ReconcileProductInventoryAction $reconcileAction): int
    {
        $tenantId = $this->option('tenant');
        $productId = $this->option('product') ? (int) $this->option('product') : null;
        $fix = (bool) $this->option('fix');

        // Case 1: Specific tenant requested
        if ($tenantId) {
            $tenant = Tenant::find($tenantId);
            if (! $tenant) {
                $this->error("Tenant '{$tenantId}' not found.");

                return self::FAILURE;
            }

            $this->reconcileTenant($tenant, $reconcileAction, $productId, $fix);

            return self::SUCCESS;
        }

        // Case 2: Already inside tenant context (e.g. executed via tenants:run)
        if (function_exists('tenancy') && tenancy()->initialized) {
            /** @var Tenant $currentTenant */
            $currentTenant = tenant();
            $this->reconcileTenant($currentTenant, $reconcileAction, $productId, $fix);

            return self::SUCCESS;
        }

        // Case 3: Executed from central CLI without --tenant -> process all tenants
        $tenants = Tenant::all();
        if ($tenants->isEmpty()) {
            $this->warn('No tenants found in the system.');

            return self::SUCCESS;
        }

        $this->info("Discovered {$tenants->count()} tenant(s). Starting multi-tenant inventory reconciliation...");

        $totalMismatches = 0;
        foreach ($tenants as $tenant) {
            $this->newLine();
            $this->line(str_repeat('=', 80));
            $this->info("Tenant: <fg=cyan>{$tenant->id}</>".($tenant->name ? " ({$tenant->name})" : ''));
            $this->line(str_repeat('=', 80));

            $totalMismatches += $this->reconcileTenant($tenant, $reconcileAction, $productId, $fix);

            if (function_exists('tenancy') && tenancy()->initialized) {
                tenancy()->end();
            }
        }

        $this->newLine();
        $this->info("All tenants processed. Total mismatched/fixed product(s) across all tenants: {$totalMismatches}.");

        return self::SUCCESS;
    }

    protected function reconcileTenant(
        Tenant $tenant,
        ReconcileProductInventoryAction $reconcileAction,
        ?int $productId,
        bool $fix
    ): int {
        if (function_exists('tenancy')) {
            tenancy()->initialize($tenant);
        }

        $query = Product::query()->where('track_inventory', true);
        if ($productId) {
            $query->where('id', $productId);
        }

        $products = $query->orderBy('id')->get();
        if ($products->isEmpty()) {
            $this->line("  No tracked products found matching criteria for tenant '{$tenant->id}'.");

            return 0;
        }

        $this->info("  Auditing {$products->count()} tracked product(s)... (Fix Mode: ".($fix ? '<fg=green>ENABLED</>' : '<fg=yellow>OFF (Audit Only)</>').')');

        $rows = [];
        $mismatchCount = 0;

        foreach ($products as $product) {
            $result = $reconcileAction->run($product, $fix);

            if (! $result['is_in_sync'] || $result['fixed']) {
                $mismatchCount++;
            }

            $rows[] = [
                $result['product_id'],
                $result['product_name'],
                $result['product_stock'],
                $result['ledger_stock'],
                $result['batch_stock'],
                $result['available_serials'],
                $result['is_in_sync'] ? '<info>SYNCED</info>' : '<error>MISMATCH</error>',
                $result['fixed'] ? '<comment>FIXED</comment>' : '—',
            ];
        }

        $this->table(
            ['ID', 'Product Name', 'Prod Stock', 'Ledger Stock', 'Batch Stock', 'Avail Serials', 'Status', 'Fixed'],
            $rows
        );

        if ($mismatchCount > 0 && ! $fix) {
            $this->warn("  Found {$mismatchCount} mismatched product(s) for tenant '{$tenant->id}'. Run with --fix to automatically synchronize.");
        } else {
            $this->info("  Reconciliation complete for tenant '{$tenant->id}'. {$mismatchCount} product(s) reviewed/fixed.");
        }

        return $mismatchCount;
    }
}
