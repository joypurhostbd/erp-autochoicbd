<?php

namespace App\Modules\Reports\Commands;

use App\Modules\Reports\Models\ScheduledReport;
use App\Modules\Reports\Services\ScheduledReportMailService;
use App\Modules\Settings\Models\Setting;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendScheduledReports extends Command
{
    protected $signature = 'reports:send-scheduled';

    protected $description = 'Send scheduled reports via email for all tenants';

    public function handle(): int
    {
        $tenants = Tenant::all();
        $totalSent = 0;

        foreach ($tenants as $tenant) {
            try {
                $count = $tenant->run(function () {
                    return $this->sendDueReportsForTenant();
                });
                $totalSent += $count;
            } catch (\Throwable $e) {
                Log::error('SendScheduledReports: tenant failed', [
                    'tenant_id' => $tenant->id,
                    'error' => $e->getMessage(),
                ]);
                $this->warn("Tenant {$tenant->id}: ".$e->getMessage());
            }
        }

        $this->info("Scheduled reports sent: {$totalSent}");

        return Command::SUCCESS;
    }

    private function sendDueReportsForTenant(): int
    {
        if (! (bool) Setting::getValue('email_enabled', false)) {
            return 0;
        }

        $schedules = ScheduledReport::where('is_active', true)->get();
        $sent = 0;
        $service = app(ScheduledReportMailService::class);

        foreach ($schedules as $schedule) {
            if (! $schedule->isDue() || $schedule->wasAlreadySentToday()) {
                continue;
            }

            try {
                $this->applyTenantMailConfig();
                $html = $service->buildReportHtml($schedule);
                $text = $service->buildReportText($schedule);
                $title = ScheduledReport::reportTypes()[$schedule->report_type] ?? $schedule->report_type;
                $subject = $title.' – '.now()->format('Y-m-d');

                Mail::send([], [], function ($message) use ($schedule, $html, $text, $subject) {
                    $message->to($schedule->recipients)
                        ->subject($subject)
                        ->html($html)
                        ->text($text);
                });

                $schedule->update(['last_sent_at' => now()]);
                $sent++;
                Log::info('Scheduled report sent', ['schedule_id' => $schedule->id, 'tenant_id' => tenant('id')]);
            } catch (\Throwable $e) {
                Log::error('Scheduled report send failed', [
                    'schedule_id' => $schedule->id,
                    'tenant_id' => tenant('id'),
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $sent;
    }

    private function applyTenantMailConfig(): void
    {
        $mailer = Setting::getValue('mail_mailer', 'smtp');
        Config::set('mail.default', $mailer);

        if ($mailer === 'smtp') {
            Config::set('mail.mailers.smtp.host', Setting::getValue('smtp_host', ''));
            Config::set('mail.mailers.smtp.port', (int) Setting::getValue('smtp_port', 587));
            Config::set('mail.mailers.smtp.username', Setting::getValue('smtp_username', ''));
            Config::set('mail.mailers.smtp.encryption', Setting::getValue('smtp_encryption', 'tls'));

            $passwordSetting = Setting::where('key', 'smtp_password')->first();
            if ($passwordSetting && $passwordSetting->value) {
                try {
                    Config::set('mail.mailers.smtp.password', Crypt::decryptString($passwordSetting->value));
                } catch (\Throwable $e) {
                    // leave password unset if decrypt fails
                }
            }
        }

        Config::set('mail.from.address', Setting::getValue('mail_from_address', config('mail.from.address')));
        Config::set('mail.from.name', Setting::getValue('mail_from_name', config('mail.from.name')));
    }
}
