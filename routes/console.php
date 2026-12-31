<?php

use App\Modules\SuperAdmin\Services\Backup\BackupSchedulerService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule PO Reminders - Run daily at 9 AM
Schedule::command('pos:send-po-reminders --days=3')
    ->dailyAt('09:00')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/po-reminders.log'));

// Mark EMI installments overdue (due_date < today)
Schedule::command('emi:mark-overdue')
    ->dailyAt('00:05')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/emi-overdue.log'));

// Scheduled reports via email – run every hour so different send_time/frequencies are covered
Schedule::command('reports:send-scheduled')
    ->hourly()
    ->withoutOverlapping(55)
    ->appendOutputTo(storage_path('logs/scheduled-reports.log'));

// WooCommerce scheduled sync (for tenants using scheduled mode)
Schedule::command('woocommerce:sync-scheduled')
    ->everyFiveMinutes()
    ->withoutOverlapping(4)
    ->appendOutputTo(storage_path('logs/woocommerce-sync.log'));

// Retry failed WooCommerce webhook events
Schedule::command('woocommerce:webhooks-retry --limit=100')
    ->everyTenMinutes()
    ->withoutOverlapping(9)
    ->appendOutputTo(storage_path('logs/woocommerce-webhooks.log'));

// Auto smart alerts (subscription end-date + resource limit), daily and dynamic.
Schedule::command('notifications:auto-smart-alerts')
    ->dailyAt('09:10')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/auto-smart-alerts.log'));

// Daily business closing summary SMS alerts to tenant admins
Schedule::command('notifications:send-daily-summary')
    ->everyFifteenMinutes()
    ->withoutOverlapping(10)
    ->appendOutputTo(storage_path('logs/daily-summary-sms.log'));

// Outbox event publisher — polls pending events and dispatches OutboxConsumer jobs
Schedule::command('outbox:process')
    ->everyMinute()
    ->withoutOverlapping(4)
    ->appendOutputTo(storage_path('logs/outbox-process.log'));

// Outbox cleanup — removes old published/failed events (older than 30 days)
Schedule::command('outbox:cleanup --days=30')
    ->dailyAt('02:00')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/outbox-cleanup.log'));

// Audit logs rotation — 6 months log retention policy (runs daily at 02:30 AM)
Schedule::command('audit-logs:rotate --months=6')
    ->dailyAt('02:30')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/audit-logs-rotate.log'));

// Application logs rotation & pruning — 30 days retention policy (runs daily at 03:00 AM)
Schedule::command('logs:rotate --days=30')
    ->dailyAt('03:00')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/logs-rotate.log'));

// Synchronize dedicated tenant metrics and receive central licensing/wallet status
Schedule::command('tenant:sync-central-status')
    ->everyTenMinutes()
    ->withoutOverlapping(5)
    ->appendOutputTo(storage_path('logs/tenant-central-sync.log'));

// Dynamic Enterprise Backup & Retention Scheduler
BackupSchedulerService::scheduleTasks();

// Queue Watchdog: Ensure Redis daemon is alive when redis queue driver is used
Schedule::call(function () {
    try {
        if (config('queue.default') === 'redis') {
            Redis::ping();
        }
    } catch (Throwable $e) {
        $redisConf = base_path('../redis.conf');
        if (file_exists($redisConf)) {
            @exec("/usr/bin/redis-server {$redisConf} --daemonize yes");
        }
    }
})->everyMinute()->name('watchdog:redis-keepalive');

// Multi-Queue Worker: Continuously drains all queues (default, documents, webhooks, outbox, integrations)
Schedule::command('queue:work', [
    '--queue' => 'default,documents,webhooks,outbox,integrations',
    '--stop-when-empty' => true,
    '--max-time' => 50,
    '--sleep' => 2,
    '--tries' => 3,
])
    ->everyMinute()
    ->withoutOverlapping(2)
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/cron.log'));
