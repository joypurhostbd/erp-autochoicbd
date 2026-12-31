<?php

namespace App\Modules\Integrations\Commands;

use App\Modules\Integrations\Models\WooCommerceSyncConfig;
use App\Modules\Integrations\Services\WooCommerceSyncService;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Console\Command;

class WooCommerceSyncScheduled extends Command
{
    protected $signature = 'woocommerce:sync-scheduled';

    protected $description = 'Run scheduled WooCommerce sync for active tenants';

    public function handle(): int
    {
        $tenants = Tenant::all();
        $ran = 0;
        $failed = 0;

        foreach ($tenants as $tenant) {
            try {
                $tenant->run(function () use (&$ran, &$failed) {
                    $config = WooCommerceSyncConfig::first();
                    if (! $config || ! $config->isConnected() || $config->sync_mode !== WooCommerceSyncConfig::SYNC_MODE_SCHEDULED) {
                        return;
                    }

                    $result = app(WooCommerceSyncService::class)->syncNow($config);
                    if ($result['success'] ?? false) {
                        $ran++;
                    } else {
                        $failed++;
                    }
                });
            } catch (\Throwable $e) {
                $failed++;
                $this->warn("Tenant {$tenant->id} scheduled sync error: {$e->getMessage()}");
            }
        }

        $this->info("WooCommerce scheduled sync complete. Success: {$ran}, Failed: {$failed}");

        return self::SUCCESS;
    }
}
