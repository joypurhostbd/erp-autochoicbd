<?php

namespace App\Modules\Reports\Commands;

use App\Modules\SuperAdmin\Actions\SendTestEmailAction;
use App\Modules\SuperAdmin\Models\SystemNotification;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Services\TenantUsageService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class SendAutoSmartAlerts extends Command
{
    protected $signature = 'notifications:auto-smart-alerts
                            {--renewal-days=7 : Days before subscription end date}
                            {--resource-threshold=90 : Resource threshold percent (70-100)}
                            {--force : Send again even if already sent today}';

    protected $description = 'Automatically send daily smart alerts (renewal/resource) to tenants';

    public function handle(): int
    {
        $renewalDays = max(1, min(30, (int) $this->option('renewal-days')));
        $threshold = max(70, min(100, (int) $this->option('resource-threshold')));
        $force = (bool) $this->option('force');
        $today = now()->toDateString();

        $this->info("Auto smart alerts started for {$today} (renewal_days={$renewalDays}, threshold={$threshold}, force=".($force ? 'yes' : 'no').').');

        try {
            $this->applyCentralMailConfigFromEnv();
        } catch (\Throwable $e) {
            $this->warn('Mail config could not be fully applied: '.$e->getMessage());
        }

        $renewalSummary = $this->dispatchRenewalAlerts($renewalDays, $force);
        $resourceSummary = $this->dispatchResourceAlerts($threshold, $force);

        $this->line('---');
        $this->info('Renewal: in-app sent='.$renewalSummary['in_app_sent']
            .', in-app skipped='.$renewalSummary['in_app_skipped']
            .', in-app failed='.$renewalSummary['in_app_failed']
            .', email sent='.$renewalSummary['email_sent']
            .', email failed='.$renewalSummary['email_failed']
            .', email skipped='.$renewalSummary['email_skipped']);
        $this->info('Resource: in-app sent='.$resourceSummary['in_app_sent']
            .', in-app skipped='.$resourceSummary['in_app_skipped']
            .', in-app failed='.$resourceSummary['in_app_failed']
            .', email sent='.$resourceSummary['email_sent']
            .', email failed='.$resourceSummary['email_failed']
            .', email skipped='.$resourceSummary['email_skipped']);

        return Command::SUCCESS;
    }

    private function dispatchRenewalAlerts(int $renewalDays, bool $force): array
    {
        $summary = [
            'in_app_sent' => 0,
            'in_app_skipped' => 0,
            'in_app_failed' => 0,
            'email_sent' => 0,
            'email_failed' => 0,
            'email_skipped' => 0,
        ];

        $candidates = Tenant::query()
            ->where('is_active', true)
            ->where('is_suspended', false)
            ->whereNotNull('subscription_ends_at')
            ->whereBetween('subscription_ends_at', [now()->startOfDay(), now()->copy()->addDays($renewalDays)->endOfDay()])
            ->orderBy('subscription_ends_at')
            ->get(['id', 'contact_email', 'subscription_ends_at']);

        foreach ($candidates as $tenant) {
            $daysLeft = max(0, (int) now()->startOfDay()->diffInDays($tenant->subscription_ends_at, false));

            $inApp = $this->createDailySystemNotification(
                $tenant,
                'renewal-reminder',
                'Subscription renewal reminder',
                'Your subscription will expire on '.optional($tenant->subscription_ends_at)->format('Y-m-d').'. Please renew to avoid interruption.',
                '/dashboard',
                [
                    'source' => 'auto-renewal-reminder',
                    'auto_cycle' => 'daily',
                    'notification_date' => now()->toDateString(),
                    'subscription_ends_at' => optional($tenant->subscription_ends_at)->toDateString(),
                    'days_left' => $daysLeft,
                ],
                $force
            );
            $summary[$inApp]++;

            $email = trim((string) ($tenant->contact_email ?? ''));
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $summary['email_skipped']++;

                continue;
            }

            try {
                $subject = 'Subscription Renewal Reminder - '.config('app.name');
                $message = "Dear Tenant,\n\n"
                    .'Your subscription is set to expire on '.optional($tenant->subscription_ends_at)->format('Y-m-d').".\n"
                    ."Days remaining: {$daysLeft}\n\n"
                    ."Please renew your subscription to avoid service interruption.\n\n"
                    ."Regards,\nSuper Admin Team";

                Mail::raw($message, function ($mail) use ($email, $subject) {
                    $mail->to($email)->subject($subject);
                });
                $summary['email_sent']++;
            } catch (\Throwable $e) {
                $summary['email_failed']++;
                \Log::warning('Auto renewal email failed', [
                    'tenant_id' => (string) $tenant->id,
                    'email' => $email,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $summary;
    }

    private function dispatchResourceAlerts(int $thresholdPercent, bool $force): array
    {
        $summary = [
            'in_app_sent' => 0,
            'in_app_skipped' => 0,
            'in_app_failed' => 0,
            'email_sent' => 0,
            'email_failed' => 0,
            'email_skipped' => 0,
        ];

        $usageService = app(TenantUsageService::class);
        $tenants = Tenant::query()
            ->where('is_active', true)
            ->where('is_suspended', false)
            ->get(['id', 'plan', 'contact_email', 'resource_limits', 'usage_stats']);

        foreach ($tenants as $tenant) {
            $limits = is_array($tenant->resource_limits) && ! empty($tenant->resource_limits)
                ? $tenant->resource_limits
                : Tenant::getDefaultLimitsForPlan((string) ($tenant->plan ?? Tenant::PLAN_BASIC));

            $stats = is_array($tenant->usage_stats) && ! empty($tenant->usage_stats)
                ? $tenant->usage_stats
                : $usageService->getUsageStats($tenant);

            $metrics = [
                ['stat' => 'users', 'limit' => 'user_limit', 'label' => 'Users'],
                ['stat' => 'products', 'limit' => 'product_limit', 'label' => 'Products'],
                ['stat' => 'warehouses', 'limit' => 'warehouse_limit', 'label' => 'Warehouses'],
                ['stat' => 'monthly_orders', 'limit' => 'order_limit', 'label' => 'Monthly Orders'],
            ];

            $lines = [];
            $maxPercent = 0;
            foreach ($metrics as $metric) {
                $limitValue = $limits[$metric['limit']] ?? null;
                if ($limitValue === null || $limitValue === '' || (int) $limitValue <= 0) {
                    continue;
                }

                $used = (int) ($stats[$metric['stat']] ?? 0);
                $limit = (int) $limitValue;
                $percent = (int) floor(($used / max($limit, 1)) * 100);
                $maxPercent = max($maxPercent, $percent);

                if ($percent >= $thresholdPercent) {
                    $lines[] = "{$metric['label']}: {$used}/{$limit} ({$percent}%)";
                }
            }

            if (empty($lines)) {
                continue;
            }

            $inApp = $this->createDailySystemNotification(
                $tenant,
                'resource-limit',
                'Resource usage alert',
                "Your account reached high usage levels:\n".implode("\n", $lines),
                '/dashboard',
                [
                    'source' => 'auto-resource-alert',
                    'auto_cycle' => 'daily',
                    'notification_date' => now()->toDateString(),
                    'threshold' => $thresholdPercent,
                    'max_percent' => $maxPercent,
                    'lines' => $lines,
                ],
                $force
            );
            $summary[$inApp]++;

            $email = trim((string) ($tenant->contact_email ?? ''));
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $summary['email_skipped']++;

                continue;
            }

            try {
                $subject = 'Resource Limit Alert - '.config('app.name');
                $message = "Dear Tenant,\n\n"
                    ."Your account has reached high resource usage.\n\n"
                    ."Current usage details:\n"
                    .implode("\n", $lines)
                    ."\n\nPlease review your plan/resources to avoid operational disruption.\n\nRegards,\nSuper Admin Team";

                Mail::raw($message, function ($mail) use ($email, $subject) {
                    $mail->to($email)->subject($subject);
                });
                $summary['email_sent']++;
            } catch (\Throwable $e) {
                $summary['email_failed']++;
                \Log::warning('Auto resource email failed', [
                    'tenant_id' => (string) $tenant->id,
                    'email' => $email,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $summary;
    }

    private function createDailySystemNotification(
        Tenant $tenant,
        string $type,
        string $title,
        string $message,
        ?string $actionUrl,
        array $payload,
        bool $force
    ): string {
        try {
            return (string) $tenant->run(function () use ($type, $title, $message, $actionUrl, $payload, $force) {
                if (! Schema::hasTable('system_notifications')) {
                    return 'in_app_failed';
                }

                if (! $force) {
                    $existsToday = SystemNotification::query()
                        ->where('type', $type)
                        ->whereDate('created_at', now()->toDateString())
                        ->where('payload->source', (string) ($payload['source'] ?? ''))
                        ->exists();

                    if ($existsToday) {
                        return 'in_app_skipped';
                    }
                }

                SystemNotification::query()->create([
                    'type' => $type,
                    'title' => $title,
                    'message' => $message,
                    'action_url' => $actionUrl,
                    'payload' => $payload,
                    'is_read' => false,
                    'expires_at' => now()->copy()->addDays(2)->endOfDay(),
                ]);

                return 'in_app_sent';
            });
        } catch (\Throwable $e) {
            \Log::warning('Auto in-app notification failed', [
                'tenant_id' => (string) $tenant->id,
                'type' => $type,
                'error' => $e->getMessage(),
            ]);

            return 'in_app_failed';
        }
    }

    private function readEnvFile(): array
    {
        $envPath = base_path('.env');
        if (! file_exists($envPath)) {
            return [];
        }

        $env = [];
        $lines = explode("\n", (string) file_get_contents($envPath));
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || ! str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            $env[trim($key)] = trim($value, " \t\n\r\0\x0B\"");
        }

        return $env;
    }

    private function applyCentralMailConfigFromEnv(): void
    {
        $env = $this->readEnvFile();
        $mailer = $env['MAIL_MAILER'] ?? config('mail.default', 'log');

        Config::set('mail.default', $mailer);
        Config::set('mail.from.address', $env['MAIL_FROM_ADDRESS'] ?? config('mail.from.address'));
        Config::set('mail.from.name', $env['MAIL_FROM_NAME'] ?? config('mail.from.name'));

        if ($mailer === 'smtp') {
            Config::set('mail.mailers.smtp.host', $env['MAIL_HOST'] ?? '');
            Config::set('mail.mailers.smtp.port', (int) ($env['MAIL_PORT'] ?? 587));
            Config::set('mail.mailers.smtp.username', $env['MAIL_USERNAME'] ?? '');
            Config::set('mail.mailers.smtp.password', $env['MAIL_PASSWORD'] ?? '');
            Config::set('mail.mailers.smtp.scheme', $this->normalizeMailScheme($env['MAIL_SCHEME'] ?? null));
        }
    }

    private function normalizeMailScheme(?string $rawScheme): ?string
    {
        return SendTestEmailAction::normalizeScheme($rawScheme);
    }
}
