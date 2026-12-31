<?php

declare(strict_types=1);

namespace App\Modules\Banking\Commands;

use App\Models\Tenant;
use App\Modules\Accounting\Services\BankingAccountingService;
use Illuminate\Console\Command;
use Stancl\Tenancy\Facades\Tenancy;

class SyncBankingToGlCommand extends Command
{
    protected $signature = 'banking:sync-gl {--tenant= : Tenant ID to sync}';

    protected $description = 'Synchronize unvouched banking transfers and cash movements to General Ledger';

    public function handle(BankingAccountingService $service): int
    {
        $tenantId = $this->option('tenant');

        if ($tenantId) {
            $tenant = Tenant::find($tenantId);
            if (! $tenant) {
                $this->error("Tenant '{$tenantId}' not found.");

                return Command::FAILURE;
            }

            $this->syncTenant($tenant, $service);
        } else {
            $tenants = Tenant::all();
            if ($tenants->isEmpty()) {
                $this->info('No tenants found. Running for default context.');
                $res = $service->syncHistoricalMovements(null);
                $this->info("Synced {$res['vouched_transfers']} transfers, {$res['vouched_movements']} movements.");

                return Command::SUCCESS;
            }

            foreach ($tenants as $t) {
                $this->syncTenant($t, $service);
            }
        }

        return Command::SUCCESS;
    }

    protected function syncTenant(Tenant $tenant, BankingAccountingService $service): void
    {
        $this->info("Syncing banking to GL for tenant: {$tenant->id}");

        Tenancy::initialize($tenant);

        try {
            $result = $service->syncHistoricalMovements((string) $tenant->id);
            $this->info("  -> Vouched Transfers: {$result['vouched_transfers']}");
            $this->info("  -> Vouched Cash Movements: {$result['vouched_movements']}");
            $this->info('  -> Done.');
        } catch (\Throwable $e) {
            $this->error('  -> Failed: '.$e->getMessage());
        } finally {
            Tenancy::end();
        }
    }
}
