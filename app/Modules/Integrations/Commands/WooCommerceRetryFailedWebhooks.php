<?php

namespace App\Modules\Integrations\Commands;

use App\Modules\Integrations\Services\WooCommerceSyncService;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Console\Command;

class WooCommerceRetryFailedWebhooks extends Command
{
    protected $signature = 'woocommerce:webhooks-retry {--limit=100 : Max failed webhook events to retry per tenant}';

    protected $description = 'Retry failed WooCommerce webhook events';

    public function handle(): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $tenants = Tenant::all();
        $processed = 0;
        $failed = 0;

        foreach ($tenants as $tenant) {
            try {
                $tenant->run(function () use (&$processed, &$failed, $limit) {
                    $result = app(WooCommerceSyncService::class)->retryFailedWebhookEvents($limit);
                    $processed += (int) ($result['processed'] ?? 0);
                    $failed += (int) ($result['failed'] ?? 0);
                });
            } catch (\Throwable $e) {
                $this->warn("Tenant {$tenant->id} webhook retry error: {$e->getMessage()}");
            }
        }

        $this->info("WooCommerce webhook retry complete. Reprocessed: {$processed}, Still failed: {$failed}");

        return self::SUCCESS;
    }
}
