<?php

declare(strict_types=1);

namespace App\Modules\Settings\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Integrations\Services\SmsService;
use App\Modules\Integrations\Services\WhatsAppService;
use App\Modules\Reports\Actions\GetDailyBusinessSummaryAction;
use App\Modules\Settings\Actions\SendDailyBusinessSummarySmsAction;
use App\Modules\Settings\Models\Setting;
use App\Modules\SuperAdmin\Actions\GetTenantSmsWalletAction;
use App\Modules\SuperAdmin\Models\Plan;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class NotificationSettingsController extends Controller
{
    public function __construct(
        protected SmsService $smsService,
        protected WhatsAppService $whatsAppService,
    ) {}

    protected function getEmailSettings(): array
    {
        return [
            'email_enabled' => (bool) Setting::getValue('email_enabled', false),
            'mail_mailer' => Setting::getValue('mail_mailer', 'smtp'),
            'smtp_host' => Setting::getValue('smtp_host', ''),
            'smtp_port' => Setting::getValue('smtp_port', '587'),
            'smtp_username' => Setting::getValue('smtp_username', ''),
            'smtp_encryption' => Setting::getValue('smtp_encryption', 'tls'),
            'mail_from_address' => Setting::getValue('mail_from_address', ''),
            'mail_from_name' => Setting::getValue('mail_from_name', config('app.name', 'POS System')),
        ];
    }

    protected function getSmsSettings(): array
    {
        return [
            'sms_enabled' => (bool) Setting::getValue('sms_enabled', true),
            'sms_provider' => 'platform',
        ];
    }

    protected function getWhatsAppSettings(): array
    {
        return [
            'whatsapp_enabled' => (bool) Setting::getValue('whatsapp_enabled', false),
            'whatsapp_provider' => Setting::getValue('whatsapp_provider', 'joypur'),
            'whatsapp_api_url' => Setting::getValue('whatsapp_api_url', 'http://sms.joypurhost.com/api/whatsapp'),
            'whatsapp_api_key' => Setting::getValue('whatsapp_api_key', ''),
            'whatsapp_instance_id' => Setting::getValue('whatsapp_instance_id', ''),
            'whatsapp_ultramsg_instance_id' => Setting::getValue('whatsapp_ultramsg_instance_id', ''),
            'whatsapp_ultramsg_token' => Setting::getValue('whatsapp_ultramsg_token', ''),
            'whatsapp_twilio_from' => Setting::getValue('whatsapp_twilio_from', ''),
        ];
    }

    protected function getNotificationRules(): array
    {
        $storeName = (string) Setting::getValue('store_name', config('app.name', 'MaccPro'));

        return [
            // Event 1: POS / Sales Order Created
            'notify_sale_enabled' => (bool) Setting::getValue('notify_sale_enabled', true),
            'notify_sale_email' => (bool) Setting::getValue('notify_sale_email', true),
            'notify_sale_sms' => (bool) Setting::getValue('notify_sale_sms', true),
            'notify_sale_whatsapp' => (bool) Setting::getValue('notify_sale_whatsapp', true),
            'notify_sale_email_subject' => (string) Setting::getValue('notify_sale_email_subject', "Order Confirmation: {order_number} - {$storeName}"),
            'notify_sale_template' => (string) Setting::getValue('notify_sale_template', "Dear {customer_name},\nThank you for your purchase!\nOrder: {order_number}\nTotal: {total_amount}\nPaid: {paid_amount}\nDue: {due_amount}\nDate: {date}\n\nThank you,\n{$storeName}"),

            // Event 2: Due Collected / Payment Received
            'notify_due_collect_enabled' => (bool) Setting::getValue('notify_due_collect_enabled', true),
            'notify_due_collect_email' => (bool) Setting::getValue('notify_due_collect_email', true),
            'notify_due_collect_sms' => (bool) Setting::getValue('notify_due_collect_sms', true),
            'notify_due_collect_whatsapp' => (bool) Setting::getValue('notify_due_collect_whatsapp', true),
            'notify_due_collect_email_subject' => (string) Setting::getValue('notify_due_collect_email_subject', "Payment Received: {order_number} - {$storeName}"),
            'notify_due_collect_template' => (string) Setting::getValue('notify_due_collect_template', "Dear {customer_name},\nWe have received payment of {collected_amount} for Order #{order_number} via {payment_method}.\nRemaining Due: {remaining_due}\nDate: {date}\n\nThank you,\n{$storeName}"),

            // Event 3: Due Reminder
            'notify_due_reminder_enabled' => (bool) Setting::getValue('notify_due_reminder_enabled', true),
            'notify_due_reminder_email' => (bool) Setting::getValue('notify_due_reminder_email', true),
            'notify_due_reminder_sms' => (bool) Setting::getValue('notify_due_reminder_sms', true),
            'notify_due_reminder_whatsapp' => (bool) Setting::getValue('notify_due_reminder_whatsapp', true),
            'notify_due_reminder_email_subject' => (string) Setting::getValue('notify_due_reminder_email_subject', "Due Payment Reminder - {$storeName}"),
            'notify_due_reminder_template' => (string) Setting::getValue('notify_due_reminder_template', "Dear {customer_name},\nThis is a reminder that you have an outstanding due balance of {due_amount} with {$storeName}. Please settle the due amount at your earliest convenience.\n\nThank you,\n{$storeName}"),

            // Admin Auth Security SMS Alerts
            'login_notify_sms_admin' => (bool) Setting::getValue('login_notify_sms_admin', false),
            'logout_notify_sms_admin' => (bool) Setting::getValue('logout_notify_sms_admin', false),
            'admin_alert_phone' => (string) Setting::getValue('admin_alert_phone', Setting::getValue('store_phone', '')),
            'login_sms_template' => (string) Setting::getValue('login_sms_template', "Security Alert: {user_name} ({user_email}) has logged in at {time} from IP {ip_address}. - {$storeName}"),
            'logout_sms_template' => (string) Setting::getValue('logout_sms_template', "Security Alert: {user_name} ({user_email}) has logged out at {time} from IP {ip_address}. - {$storeName}"),

            // Daily Business Closing Summary SMS Alerts (Security Tab)
            'daily_summary_sms_enabled' => (bool) Setting::getValue('daily_summary_sms_enabled', false),
            'daily_summary_sms_time' => (string) Setting::getValue('daily_summary_sms_time', '21:30'),
            'daily_summary_include_purchase' => (bool) Setting::getValue('daily_summary_include_purchase', true),
            'daily_summary_include_sales' => (bool) Setting::getValue('daily_summary_include_sales', true),
            'daily_summary_include_paid_sales' => (bool) Setting::getValue('daily_summary_include_paid_sales', true),
            'daily_summary_include_due_sales' => (bool) Setting::getValue('daily_summary_include_due_sales', true),
            'daily_summary_include_returns' => (bool) Setting::getValue('daily_summary_include_returns', true),
            'daily_summary_include_expenses' => (bool) Setting::getValue('daily_summary_include_expenses', true),
            'daily_summary_include_due_collection' => (bool) Setting::getValue('daily_summary_include_due_collection', true),
            'daily_summary_sms_template' => (string) Setting::getValue('daily_summary_sms_template', "Daily Closing ({date}) - {store_name}:\nSales: Tk {sales_amount} (Paid: {paid_sales_amount}, Due: {due_sales_amount})\nPurchase: Tk {purchase_amount}\nReturn: Tk {returns_amount}\nExpense: Tk {expenses_amount}\nDue Collected: Tk {due_collection_amount}"),
        ];
    }

    public function index()
    {
        $emailSettings = $this->getEmailSettings();
        $smsSettings = $this->getSmsSettings();
        $whatsAppSettings = $this->getWhatsAppSettings();
        $notificationRules = $this->getNotificationRules();

        $tenantId = function_exists('tenant') && tenant() ? (string) tenant('id') : null;
        $smsWallet = null;
        $tenantPlan = null;

        if ($tenantId && ! config('tenancy.standalone_mode', false)) {
            try {
                $walletData = app(GetTenantSmsWalletAction::class)->run($tenantId);
                $smsWallet = $walletData['wallet'] ?? null;
            } catch (\Throwable $e) {
                Log::warning('Unable to fetch tenant SMS wallet on central DB: '.$e->getMessage());
            }

            try {
                $tenantModel = Tenant::on('central')->find($tenantId);
                $tenantPlan = $tenantModel && $tenantModel->plan ? Plan::on('central')->where('slug', $tenantModel->plan)->first() : null;
            } catch (\Throwable $e) {
                Log::warning('Unable to fetch tenant plan on central DB: '.$e->getMessage());
            }
        }

        $todaySummary = app(GetDailyBusinessSummaryAction::class)->run();

        return view('settings.notifications', compact(
            'emailSettings',
            'smsSettings',
            'whatsAppSettings',
            'notificationRules',
            'smsWallet',
            'tenantPlan',
            'todaySummary'
        ) + ['hideLayoutAlerts' => true]);
    }

    public function updateEmail(Request $request)
    {
        $validated = $request->validate([
            'email_enabled' => 'nullable|in:0,1',
            'mail_mailer' => 'required|in:smtp,log',
            'smtp_host' => 'nullable|string|max:255',
            'smtp_port' => 'nullable|string|max:10',
            'smtp_username' => 'nullable|string|max:255',
            'smtp_password' => 'nullable|string|max:255',
            'smtp_encryption' => 'nullable|in:tls,ssl,none',
            'mail_from_address' => 'nullable|email|max:255',
            'mail_from_name' => 'nullable|string|max:255',
        ]);

        Setting::setValue('email_enabled', $request->has('email_enabled') ? '1' : '0', 'boolean', 'notifications', 'Email notifications enabled');
        Setting::setValue('mail_mailer', $validated['mail_mailer'], 'string', 'notifications', 'Mail driver');
        Setting::setValue('smtp_host', $validated['smtp_host'] ?? '', 'string', 'notifications', 'SMTP host');
        Setting::setValue('smtp_port', $validated['smtp_port'] ?? '587', 'string', 'notifications', 'SMTP port');
        Setting::setValue('smtp_username', $validated['smtp_username'] ?? '', 'string', 'notifications', 'SMTP username');
        Setting::setValue('smtp_encryption', $validated['smtp_encryption'] ?? 'tls', 'string', 'notifications', 'SMTP encryption');
        Setting::setValue('mail_from_address', $validated['mail_from_address'] ?? '', 'string', 'notifications', 'Mail from address');
        Setting::setValue('mail_from_name', $validated['mail_from_name'] ?? config('app.name'), 'string', 'notifications', 'Mail from name');

        if (! empty($validated['smtp_password'])) {
            Setting::setValue('smtp_password', Crypt::encryptString($validated['smtp_password']), 'string', 'notifications', 'SMTP password (encrypted)');
        }

        return redirect()->route('settings.notifications', ['tab' => 'gateways'])
            ->with('success', 'Email (SMTP) configuration saved.');
    }

    public function updateSms(Request $request)
    {
        $validated = $request->validate([
            'sms_enabled' => 'nullable|in:0,1',
        ]);

        Setting::setValue('sms_enabled', $request->has('sms_enabled') ? '1' : '0', 'boolean', 'notifications', 'SMS enabled');
        Setting::setValue('sms_provider', 'platform', 'string', 'notifications', 'SMS provider');

        return redirect()->route('settings.notifications', ['tab' => 'gateways'])
            ->with('success', 'SMS notification settings saved successfully.');
    }

    public function updateWhatsApp(Request $request)
    {
        $validated = $request->validate([
            'whatsapp_enabled' => 'nullable|in:0,1',
            'whatsapp_provider' => 'required|in:joypur,ultramsg,twilio',
            'whatsapp_api_url' => 'nullable|string|max:255',
            'whatsapp_api_key' => 'nullable|string|max:255',
            'whatsapp_instance_id' => 'nullable|string|max:255',
            'whatsapp_ultramsg_instance_id' => 'nullable|string|max:255',
            'whatsapp_ultramsg_token' => 'nullable|string|max:255',
            'whatsapp_twilio_from' => 'nullable|string|max:50',
        ]);

        Setting::setValue('whatsapp_enabled', $request->has('whatsapp_enabled') ? '1' : '0', 'boolean', 'notifications', 'WhatsApp notifications enabled');
        Setting::setValue('whatsapp_provider', $validated['whatsapp_provider'], 'string', 'notifications', 'WhatsApp provider');
        Setting::setValue('whatsapp_api_url', $validated['whatsapp_api_url'] ?? 'http://sms.joypurhost.com/api/whatsapp', 'string', 'notifications', 'WhatsApp API URL');
        Setting::setValue('whatsapp_api_key', $validated['whatsapp_api_key'] ?? '', 'string', 'notifications', 'WhatsApp API Key');
        Setting::setValue('whatsapp_instance_id', $validated['whatsapp_instance_id'] ?? '', 'string', 'notifications', 'WhatsApp Instance/Sender ID');
        Setting::setValue('whatsapp_ultramsg_instance_id', $validated['whatsapp_ultramsg_instance_id'] ?? '', 'string', 'notifications', 'UltraMsg Instance ID');
        Setting::setValue('whatsapp_ultramsg_token', $validated['whatsapp_ultramsg_token'] ?? '', 'string', 'notifications', 'UltraMsg Token');
        Setting::setValue('whatsapp_twilio_from', $validated['whatsapp_twilio_from'] ?? '', 'string', 'notifications', 'Twilio WhatsApp From Number');

        return redirect()->route('settings.notifications', ['tab' => 'gateways'])
            ->with('success', 'WhatsApp gateway configuration saved.');
    }

    public function updateNotificationRules(Request $request)
    {
        $validated = $request->validate([
            // Event 1: POS/Sales
            'notify_sale_enabled' => 'nullable|in:0,1',
            'notify_sale_email' => 'nullable|in:0,1',
            'notify_sale_sms' => 'nullable|in:0,1',
            'notify_sale_whatsapp' => 'nullable|in:0,1',
            'notify_sale_email_subject' => 'nullable|string|max:255',
            'notify_sale_template' => 'nullable|string|max:2000',

            // Event 2: Due Collect
            'notify_due_collect_enabled' => 'nullable|in:0,1',
            'notify_due_collect_email' => 'nullable|in:0,1',
            'notify_due_collect_sms' => 'nullable|in:0,1',
            'notify_due_collect_whatsapp' => 'nullable|in:0,1',
            'notify_due_collect_email_subject' => 'nullable|string|max:255',
            'notify_due_collect_template' => 'nullable|string|max:2000',

            // Event 3: Due Reminder
            'notify_due_reminder_enabled' => 'nullable|in:0,1',
            'notify_due_reminder_email' => 'nullable|in:0,1',
            'notify_due_reminder_sms' => 'nullable|in:0,1',
            'notify_due_reminder_whatsapp' => 'nullable|in:0,1',
            'notify_due_reminder_email_subject' => 'nullable|string|max:255',
            'notify_due_reminder_template' => 'nullable|string|max:2000',

            // Admin Auth Security Alerts
            'login_notify_sms_admin' => 'nullable|in:0,1',
            'logout_notify_sms_admin' => 'nullable|in:0,1',
            'admin_alert_phone' => 'nullable|string|max:50',
            'login_sms_template' => 'nullable|string|max:1000',
            'logout_sms_template' => 'nullable|string|max:1000',

            // Daily Business Closing Summary SMS Alerts
            'daily_summary_sms_enabled' => 'nullable|in:0,1',
            'daily_summary_sms_time' => 'nullable|string|max:10',
            'daily_summary_include_purchase' => 'nullable|in:0,1',
            'daily_summary_include_sales' => 'nullable|in:0,1',
            'daily_summary_include_paid_sales' => 'nullable|in:0,1',
            'daily_summary_include_due_sales' => 'nullable|in:0,1',
            'daily_summary_include_returns' => 'nullable|in:0,1',
            'daily_summary_include_expenses' => 'nullable|in:0,1',
            'daily_summary_include_due_collection' => 'nullable|in:0,1',
            'daily_summary_sms_template' => 'nullable|string|max:2000',
        ]);

        // Event 1
        Setting::setValue('notify_sale_enabled', $request->has('notify_sale_enabled') ? '1' : '0', 'boolean', 'notifications');
        Setting::setValue('notify_sale_email', $request->has('notify_sale_email') ? '1' : '0', 'boolean', 'notifications');
        Setting::setValue('notify_sale_sms', $request->has('notify_sale_sms') ? '1' : '0', 'boolean', 'notifications');
        Setting::setValue('notify_sale_whatsapp', $request->has('notify_sale_whatsapp') ? '1' : '0', 'boolean', 'notifications');
        if (isset($validated['notify_sale_email_subject'])) {
            Setting::setValue('notify_sale_email_subject', $validated['notify_sale_email_subject'], 'string', 'notifications');
        }
        if (isset($validated['notify_sale_template'])) {
            Setting::setValue('notify_sale_template', $validated['notify_sale_template'], 'string', 'notifications');
        }

        // Event 2
        Setting::setValue('notify_due_collect_enabled', $request->has('notify_due_collect_enabled') ? '1' : '0', 'boolean', 'notifications');
        Setting::setValue('notify_due_collect_email', $request->has('notify_due_collect_email') ? '1' : '0', 'boolean', 'notifications');
        Setting::setValue('notify_due_collect_sms', $request->has('notify_due_collect_sms') ? '1' : '0', 'boolean', 'notifications');
        Setting::setValue('notify_due_collect_whatsapp', $request->has('notify_due_collect_whatsapp') ? '1' : '0', 'boolean', 'notifications');
        if (isset($validated['notify_due_collect_email_subject'])) {
            Setting::setValue('notify_due_collect_email_subject', $validated['notify_due_collect_email_subject'], 'string', 'notifications');
        }
        if (isset($validated['notify_due_collect_template'])) {
            Setting::setValue('notify_due_collect_template', $validated['notify_due_collect_template'], 'string', 'notifications');
        }

        // Event 3
        Setting::setValue('notify_due_reminder_enabled', $request->has('notify_due_reminder_enabled') ? '1' : '0', 'boolean', 'notifications');
        Setting::setValue('notify_due_reminder_email', $request->has('notify_due_reminder_email') ? '1' : '0', 'boolean', 'notifications');
        Setting::setValue('notify_due_reminder_sms', $request->has('notify_due_reminder_sms') ? '1' : '0', 'boolean', 'notifications');
        Setting::setValue('notify_due_reminder_whatsapp', $request->has('notify_due_reminder_whatsapp') ? '1' : '0', 'boolean', 'notifications');
        if (isset($validated['notify_due_reminder_email_subject'])) {
            Setting::setValue('notify_due_reminder_email_subject', $validated['notify_due_reminder_email_subject'], 'string', 'notifications');
        }
        if (isset($validated['notify_due_reminder_template'])) {
            Setting::setValue('notify_due_reminder_template', $validated['notify_due_reminder_template'], 'string', 'notifications');
        }

        // Admin Security SMS Alerts
        Setting::setValue('login_notify_sms_admin', $request->has('login_notify_sms_admin') ? '1' : '0', 'boolean', 'notifications');
        Setting::setValue('logout_notify_sms_admin', $request->has('logout_notify_sms_admin') ? '1' : '0', 'boolean', 'notifications');
        if (isset($validated['admin_alert_phone'])) {
            Setting::setValue('admin_alert_phone', $validated['admin_alert_phone'], 'string', 'notifications');
        }
        if (isset($validated['login_sms_template'])) {
            Setting::setValue('login_sms_template', $validated['login_sms_template'], 'string', 'notifications');
        }
        if (isset($validated['logout_sms_template'])) {
            Setting::setValue('logout_sms_template', $validated['logout_sms_template'], 'string', 'notifications');
        }

        // Daily Business Closing Summary SMS Alerts
        Setting::setValue('daily_summary_sms_enabled', $request->has('daily_summary_sms_enabled') ? '1' : '0', 'boolean', 'notifications');
        Setting::setValue('daily_summary_sms_time', $request->input('daily_summary_sms_time', '21:30'), 'string', 'notifications');
        Setting::setValue('daily_summary_include_purchase', $request->has('daily_summary_include_purchase') ? '1' : '0', 'boolean', 'notifications');
        Setting::setValue('daily_summary_include_sales', $request->has('daily_summary_include_sales') ? '1' : '0', 'boolean', 'notifications');
        Setting::setValue('daily_summary_include_paid_sales', $request->has('daily_summary_include_paid_sales') ? '1' : '0', 'boolean', 'notifications');
        Setting::setValue('daily_summary_include_due_sales', $request->has('daily_summary_include_due_sales') ? '1' : '0', 'boolean', 'notifications');
        Setting::setValue('daily_summary_include_returns', $request->has('daily_summary_include_returns') ? '1' : '0', 'boolean', 'notifications');
        Setting::setValue('daily_summary_include_expenses', $request->has('daily_summary_include_expenses') ? '1' : '0', 'boolean', 'notifications');
        Setting::setValue('daily_summary_include_due_collection', $request->has('daily_summary_include_due_collection') ? '1' : '0', 'boolean', 'notifications');
        if ($request->has('daily_summary_sms_template')) {
            Setting::setValue('daily_summary_sms_template', $request->input('daily_summary_sms_template'), 'string', 'notifications');
        }

        $activeTab = $request->input('active_tab', 'rules');

        return redirect()->route('settings.notifications', ['tab' => $activeTab])
            ->with('success', 'Notification rules and message templates updated successfully.');
    }

    public function sendTestDailySummarySms(Request $request, SendDailyBusinessSummarySmsAction $sendAction)
    {
        $validated = $request->validate([
            'test_phone' => 'nullable|string|max:30',
        ]);

        $phone = $validated['test_phone'] ?? (string) Setting::getValue('admin_alert_phone', '');

        if (empty(trim($phone))) {
            return redirect()->route('settings.notifications', ['tab' => 'security'])
                ->with('error', 'Please enter and save a valid Tenant Admin Mobile Number before sending a test summary SMS.');
        }

        $result = $sendAction->run($phone);

        if ($result['success']) {
            return redirect()->route('settings.notifications', ['tab' => 'security'])
                ->with('success', 'Daily summary test SMS dispatched successfully to '.$phone.'.');
        }

        return redirect()->route('settings.notifications', ['tab' => 'security'])
            ->with('error', 'Failed to send Daily Summary SMS: '.($result['message'] ?? 'Check SMS gateway configuration or wallet balance.'));
    }

    public function sendTestEmail(Request $request)
    {
        $validated = $request->validate([
            'test_email' => 'required|email',
        ], [], ['test_email' => 'test email address']);

        $recipient = $validated['test_email'];

        try {
            $this->applyTenantMailConfig();

            Mail::raw(
                'This is a test email from your '.config('app.name').".\n\nIf you received this, your email configuration is working correctly.\n\nSent at: ".now()->format('Y-m-d H:i:s T'),
                function ($message) use ($recipient) {
                    $message->to($recipient)
                        ->subject('Email test – '.config('app.name'));
                }
            );

            return redirect()->route('settings.notifications', ['tab' => 'gateways'])
                ->with('success', 'Test email sent successfully to '.$recipient.'.');
        } catch (\Throwable $e) {
            Log::error('Test email failed', [
                'recipient' => $recipient,
                'tenant_id' => tenant('id'),
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('settings.notifications', ['tab' => 'gateways'])
                ->with('error', 'Failed to send test email: '.$e->getMessage());
        }
    }

    public function sendTestSms(Request $request)
    {
        $validated = $request->validate([
            'test_phone' => 'required|string|max:30',
        ], [], ['test_phone' => 'test phone number']);

        $recipient = $validated['test_phone'];
        $message = 'Test SMS from '.config('app.name').'. Your SMS gateway is working correctly! Sent at: '.now()->format('h:i A, d M Y');

        $result = $this->smsService->send($recipient, $message);

        if ($result['success']) {
            return redirect()->route('settings.notifications', ['tab' => 'gateways'])
                ->with('success', 'Test SMS sent successfully to '.$recipient.'.');
        }

        return redirect()->route('settings.notifications', ['tab' => 'gateways'])
            ->with('error', 'Failed to send test SMS: '.($result['message'] ?? 'Check SMS gateway configuration.'));
    }

    public function sendTestWhatsApp(Request $request)
    {
        $validated = $request->validate([
            'test_whatsapp_phone' => 'required|string|max:30',
        ], [], ['test_whatsapp_phone' => 'test WhatsApp phone number']);

        $recipient = $validated['test_whatsapp_phone'];
        $message = 'Test WhatsApp message from *'.config('app.name')."*.\n\nYour WhatsApp gateway is working correctly! 🚀\nSent at: ".now()->format('h:i A, d M Y');

        $result = $this->whatsAppService->send($recipient, $message);

        if ($result['success']) {
            return redirect()->route('settings.notifications', ['tab' => 'gateways'])
                ->with('success', 'Test WhatsApp message sent successfully to '.$recipient.'.');
        }

        return redirect()->route('settings.notifications', ['tab' => 'gateways'])
            ->with('error', 'Failed to send test WhatsApp message: '.($result['message'] ?? 'Check WhatsApp gateway configuration.'));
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
