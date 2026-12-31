<?php

declare(strict_types=1);

namespace App\Modules\Reports\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Reports\Models\ScheduledReport;
use App\Modules\Reports\Services\ScheduledReportMailService;
use App\Modules\Settings\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ScheduledReportController extends Controller
{
    public function index()
    {
        $schedules = ScheduledReport::orderBy('name')->get();

        return view('reports.scheduled-reports.index', compact('schedules') + ['hideLayoutAlerts' => true]);
    }

    public function create()
    {
        return view('reports.scheduled-reports.create', ['hideLayoutAlerts' => true]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'report_type' => 'required|string|in:'.implode(',', array_keys(ScheduledReport::reportTypes())),
            'frequency' => 'required|string|in:'.implode(',', array_keys(ScheduledReport::frequencies())),
            'send_time' => 'required|date_format:H:i',
            'day_of_week' => 'nullable|integer|min:0|max:6',
            'day_of_month' => 'nullable|integer|min:1|max:28',
            'recipients' => 'required|string',
            'is_active' => 'nullable|boolean',
        ], [], [
            'send_time' => 'send time',
            'day_of_week' => 'day of week',
            'day_of_month' => 'day of month',
        ]);

        $recipients = array_filter(array_map('trim', preg_split('/[\s,;]+/', $validated['recipients'])));
        $recipients = array_values(array_filter($recipients, fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL)));

        if (empty($recipients)) {
            return redirect()->back()->withInput()->withErrors(['recipients' => 'At least one valid email address is required.']);
        }

        ScheduledReport::create([
            'tenant_id' => tenant('id'),
            'name' => $validated['name'],
            'report_type' => $validated['report_type'],
            'frequency' => $validated['frequency'],
            'send_time' => $validated['send_time'],
            'day_of_week' => $validated['frequency'] === ScheduledReport::FREQUENCY_WEEKLY ? (int) $validated['day_of_week'] : null,
            'day_of_month' => $validated['frequency'] === ScheduledReport::FREQUENCY_MONTHLY ? (int) $validated['day_of_month'] : null,
            'recipients' => $recipients,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('reports.scheduled-reports.index')
            ->with('success', 'Scheduled report created.');
    }

    public function edit(ScheduledReport $scheduledReport)
    {
        return view('reports.scheduled-reports.edit', compact('scheduledReport') + ['hideLayoutAlerts' => true]);
    }

    public function update(Request $request, ScheduledReport $scheduledReport)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'report_type' => 'required|string|in:'.implode(',', array_keys(ScheduledReport::reportTypes())),
            'frequency' => 'required|string|in:'.implode(',', array_keys(ScheduledReport::frequencies())),
            'send_time' => 'required|date_format:H:i',
            'day_of_week' => 'nullable|integer|min:0|max:6',
            'day_of_month' => 'nullable|integer|min:1|max:28',
            'recipients' => 'required|string',
            'is_active' => 'nullable|boolean',
        ]);

        $recipients = array_filter(array_map('trim', preg_split('/[\s,;]+/', $validated['recipients'])));
        $recipients = array_values(array_filter($recipients, fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL)));

        if (empty($recipients)) {
            return redirect()->back()->withInput()->withErrors(['recipients' => 'At least one valid email address is required.']);
        }

        $scheduledReport->update([
            'name' => $validated['name'],
            'report_type' => $validated['report_type'],
            'frequency' => $validated['frequency'],
            'send_time' => $validated['send_time'],
            'day_of_week' => $validated['frequency'] === ScheduledReport::FREQUENCY_WEEKLY ? (int) $validated['day_of_week'] : null,
            'day_of_month' => $validated['frequency'] === ScheduledReport::FREQUENCY_MONTHLY ? (int) $validated['day_of_month'] : null,
            'recipients' => $recipients,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('reports.scheduled-reports.index')
            ->with('success', 'Scheduled report updated.');
    }

    public function destroy(ScheduledReport $scheduledReport)
    {
        $scheduledReport->delete();

        return redirect()->route('reports.scheduled-reports.index')
            ->with('success', 'Scheduled report deleted.');
    }

    /**
     * Send the scheduled report immediately (for testing/verification).
     */
    public function sendNow(ScheduledReport $scheduledReport)
    {
        if (! (bool) Setting::getValue('email_enabled', false)) {
            return redirect()->route('reports.scheduled-reports.index')
                ->with('error', 'Email is not enabled. Configure SMTP in Settings → Notifications first.');
        }

        try {
            $this->applyTenantMailConfig();

            $service = app(ScheduledReportMailService::class);
            $html = $service->buildReportHtml($scheduledReport);
            $text = $service->buildReportText($scheduledReport);
            $title = ScheduledReport::reportTypes()[$scheduledReport->report_type] ?? $scheduledReport->report_type;
            $subject = $title.' – '.now()->format('Y-m-d').' (sent manually)';

            Mail::send([], [], function ($message) use ($scheduledReport, $html, $text, $subject) {
                $message->to($scheduledReport->recipients)
                    ->subject($subject)
                    ->html($html)
                    ->text($text);
            });

            $scheduledReport->update(['last_sent_at' => now()]);

            Log::info('Scheduled report sent manually', ['schedule_id' => $scheduledReport->id, 'tenant_id' => tenant('id')]);

            $recipients = implode(', ', $scheduledReport->recipients);

            return redirect()->route('reports.scheduled-reports.index')
                ->with('success', "Report sent to {$recipients}. Check your inbox.");
        } catch (\Throwable $e) {
            Log::error('Scheduled report send-now failed', [
                'schedule_id' => $scheduledReport->id,
                'tenant_id' => tenant('id'),
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('reports.scheduled-reports.index')
                ->with('error', 'Failed to send: '.$e->getMessage());
        }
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
                }
            }
        }

        Config::set('mail.from.address', Setting::getValue('mail_from_address', config('mail.from.address')));
        Config::set('mail.from.name', Setting::getValue('mail_from_name', config('mail.from.name')));
    }
}
