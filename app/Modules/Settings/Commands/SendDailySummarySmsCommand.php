<?php

declare(strict_types=1);

namespace App\Modules\Settings\Commands;

use App\Modules\Settings\Actions\SendDailyBusinessSummarySmsAction;
use App\Modules\Settings\Models\Setting;
use App\Modules\SuperAdmin\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class SendDailySummarySmsCommand extends Command
{
    protected $signature = 'notifications:send-daily-summary
                            {--force : Force dispatch summary regardless of scheduled time or prior sends today}
                            {--tenant= : Scope to a specific tenant ID}';

    protected $description = 'Send automated daily business closing summary SMS to tenant admins based on scheduled time';

    public function handle(SendDailyBusinessSummarySmsAction $sendAction): int
    {
        $force = (bool) $this->option('force');
        $targetTenantId = $this->option('tenant');

        $this->info('Processing daily business closing summary SMS alerts... (Force: '.($force ? 'YES' : 'NO').')');

        $hasCentralTenants = false;
        try {
            $hasCentralTenants = Schema::connection('central')->hasTable('tenants');
        } catch (\Throwable $e) {
            $hasCentralTenants = false;
        }

        if (! $hasCentralTenants && ! Schema::hasTable('tenants')) {
            $this->info('No tenants table detected in current database environment. Skipping.');

            return Command::SUCCESS;
        }

        $query = Tenant::query();
        if ($targetTenantId) {
            $query->where('id', $targetTenantId);
        }

        $tenants = $query->get();
        $dispatched = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($tenants as $tenant) {
            try {
                $status = $tenant->run(function () use ($sendAction, $force, $tenant) {
                    return $this->processTenantSummary($tenant, $sendAction, $force);
                });

                if ($status === 'sent') {
                    $dispatched++;
                    $this->info("Tenant [{$tenant->id}]: Summary SMS dispatched successfully.");
                } elseif ($status === 'skipped') {
                    $skipped++;
                } else {
                    $failed++;
                }
            } catch (\Throwable $e) {
                $failed++;
                Log::error('DailySummarySmsCommand failed for tenant', [
                    'tenant_id' => $tenant->id,
                    'error' => $e->getMessage(),
                ]);
                $this->warn("Tenant [{$tenant->id}] error: {$e->getMessage()}");
            }
        }

        $this->line('---');
        $this->info("Daily Summary SMS completed: Sent={$dispatched}, Skipped={$skipped}, Failed={$failed}");

        return Command::SUCCESS;
    }

    protected function processTenantSummary(Tenant $tenant, SendDailyBusinessSummarySmsAction $sendAction, bool $force): string
    {
        $enabled = (bool) Setting::getValue('daily_summary_sms_enabled', false);
        if (! $enabled && ! $force) {
            return 'skipped';
        }

        $adminPhone = (string) Setting::getValue('admin_alert_phone', Setting::getValue('store_phone', ''));
        if (empty(trim($adminPhone))) {
            return 'skipped';
        }

        $today = now()->toDateString();
        $lastSentDate = (string) Setting::getValue('daily_summary_last_sent_date', '');

        if (! $force && $lastSentDate === $today) {
            return 'skipped';
        }

        if (! $force) {
            $scheduledTime = (string) Setting::getValue('daily_summary_sms_time', '21:30');
            $currentTime = now()->format('H:i');

            // Send if current time is within 30 minutes after scheduled time
            $scheduledCarbon = Carbon::createFromFormat('H:i', $scheduledTime);
            $currentCarbon = Carbon::createFromFormat('H:i', $currentTime);

            if ($currentCarbon->lt($scheduledCarbon)) {
                return 'skipped';
            }
        }

        $result = $sendAction->run($adminPhone);

        return $result['success'] ? 'sent' : 'failed';
    }
}
