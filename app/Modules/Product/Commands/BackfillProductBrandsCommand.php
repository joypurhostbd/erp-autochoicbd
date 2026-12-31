<?php

declare(strict_types=1);

namespace App\Modules\Product\Commands;

use App\Modules\Product\Actions\BackfillProductBrandsAction;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Console\Command;
use Throwable;

class BackfillProductBrandsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'products:backfill-brands
                            {--tenant= : Specific tenant ID to process}
                            {--match-names : Attempt heuristic matching against existing brand names in product title}
                            {--dry-run : Simulate matching without persisting changes to the database}
                            {--force : Force execution without confirmation in production}';

    /**
     * The console command aliases.
     *
     * @var array<int, string>
     */
    protected $aliases = [
        'tenants:products:backfill-brands',
    ];

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Audit and backfill missing brand_id references on products across tenant databases.';

    public function handle(BackfillProductBrandsAction $action): int
    {
        $tenantId = $this->option('tenant');
        $matchNames = (bool) $this->option('match-names');
        $dryRun = (bool) $this->option('dry-run');
        $force = (bool) $this->option('force');

        if (! $dryRun && ! $force && app()->environment('production')) {
            if (! $this->confirm('You are running in PRODUCTION mode without --dry-run. Do you wish to continue?', false)) {
                $this->warn('Operation cancelled.');

                return self::FAILURE;
            }
        }

        $modeLabel = $dryRun ? '<fg=yellow>DRY RUN (Simulated)</>' : '<fg=green>LIVE UPDATE</>';
        $this->info("Execution Mode: {$modeLabel} | Name Matching: ".($matchNames ? '<fg=cyan>ENABLED</>' : 'DISABLED'));

        // Case 1: Specific tenant requested
        if ($tenantId) {
            $tenant = Tenant::find($tenantId);
            if (! $tenant) {
                $this->error("Tenant '{$tenantId}' not found.");

                return self::FAILURE;
            }

            $this->processTenant($tenant, $action, $dryRun, $matchNames);

            return self::SUCCESS;
        }

        // Case 2: Already inside tenant context (e.g., executed via tenants:run)
        if (function_exists('tenancy') && tenancy()->initialized) {
            /** @var Tenant $currentTenant */
            $currentTenant = tenant();
            $this->processTenant($currentTenant, $action, $dryRun, $matchNames);

            return self::SUCCESS;
        }

        // Case 3: Central CLI without --tenant -> loop all tenants with fail-safe isolation
        $tenants = Tenant::all();
        if ($tenants->isEmpty()) {
            $this->warn('No tenants found in the system.');

            return self::SUCCESS;
        }

        $this->info("Discovered {$tenants->count()} tenant(s). Starting multi-tenant brand backfill audit...");

        $totalScanned = 0;
        $totalUpdated = 0;
        $totalUnresolved = 0;

        foreach ($tenants as $tenant) {
            $this->newLine();
            $this->line(str_repeat('=', 80));
            $this->info("Tenant: <fg=cyan>{$tenant->id}</>".($tenant->name ? " ({$tenant->name})" : ''));
            $this->line(str_repeat('=', 80));

            $stats = $this->processTenant($tenant, $action, $dryRun, $matchNames);
            $totalScanned += $stats['scanned'];
            $totalUpdated += ($dryRun ? ($stats['matched_attribute'] + $stats['matched_name']) : $stats['updated']);
            $totalUnresolved += $stats['unresolved'];
        }

        $this->newLine();
        $this->line(str_repeat('=', 80));
        $this->info('All tenants completed.');
        $this->line("Total Products Scanned (Null Brand): {$totalScanned}");
        $this->line("Total Resolved / Updated:             {$totalUpdated}");
        $this->line("Total Unresolved:                     {$totalUnresolved}");
        $this->line(str_repeat('=', 80));

        return self::SUCCESS;
    }

    /**
     * @return array{scanned: int, matched_attribute: int, matched_name: int, unresolved: int, updated: int}
     */
    protected function processTenant(
        Tenant $tenant,
        BackfillProductBrandsAction $action,
        bool $dryRun,
        bool $matchNames
    ): array {
        $emptyResult = [
            'scanned' => 0,
            'matched_attribute' => 0,
            'matched_name' => 0,
            'unresolved' => 0,
            'updated' => 0,
        ];

        try {
            return $tenant->run(function () use ($tenant, $action, $dryRun, $matchNames): array {
                $result = $action->run($dryRun, $matchNames);

                if ($result['scanned'] === 0) {
                    $this->line("  <info>✓</info> No products with missing brand_id found for tenant '{$tenant->id}'.");

                    return $result;
                }

                $this->table(
                    ['ID', 'Product Name', 'SKU', 'Detected Brand', 'Method', 'Status'],
                    $result['rows']
                );

                $this->line("  Scanned: {$result['scanned']} | Matched (Attr): {$result['matched_attribute']} | Matched (Name): {$result['matched_name']} | Unresolved: {$result['unresolved']} | Updated: {$result['updated']}");

                return $result;
            });
        } catch (Throwable $e) {
            // Prevent tenant database disconnection/failure from breaking the entire central loop
            $this->warn("  [SKIPPED] Tenant '{$tenant->id}' could not be processed: {$e->getMessage()}");

            return $emptyResult;
        }
    }
}
