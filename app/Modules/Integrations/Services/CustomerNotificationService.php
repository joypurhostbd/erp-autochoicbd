<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Services;

use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Models\CustomerCommunicationLog;
use App\Modules\Identity\Models\User;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Settings\Models\Setting;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class CustomerNotificationService
{
    public function __construct(
        protected SmsService $smsService,
        protected WhatsAppService $whatsAppService,
    ) {}

    /**
     * Send Sale Completed notification across enabled channels.
     */
    public function sendSaleCompletedNotification(SalesOrder $order): void
    {
        try {
            $order->loadMissing(['customer', 'items']);
            $customer = $order->customer;

            if (! $customer) {
                return;
            }

            // Check if POS/Sale notification is enabled
            $isSaleNotifyEnabled = (bool) Setting::getValue('notify_sale_enabled', true);
            if (! $isSaleNotifyEnabled) {
                return;
            }

            $emailEnabled = (bool) Setting::getValue('notify_sale_email', true);
            $smsEnabled = (bool) Setting::getValue('notify_sale_sms', true);
            $whatsappEnabled = (bool) Setting::getValue('notify_sale_whatsapp', true);

            $currency = (string) Setting::getValue('currency', 'BDT');
            $storeName = (string) Setting::getValue('store_name', config('app.name', 'MaccPro'));

            $vars = [
                '{customer_name}' => $customer->name ?? 'Valued Customer',
                '{customer_phone}' => $customer->phone ?? '',
                '{order_number}' => $order->order_number,
                '{total_amount}' => number_format((float) $order->total_amount, 2)." {$currency}",
                '{paid_amount}' => number_format((float) $order->paid_amount, 2)." {$currency}",
                '{due_amount}' => number_format((float) $order->due_amount, 2)." {$currency}",
                '{company_name}' => $storeName,
                '{store_name}' => $storeName,
                '{date}' => $order->order_date ? $order->order_date->format('d M Y, h:i A') : now()->format('d M Y, h:i A'),
            ];

            // Default templates
            $defaultSubject = 'Order Confirmation: {order_number} - {company_name}';
            $defaultBody = "Dear {customer_name},\nThank you for your purchase!\nOrder: {order_number}\nTotal: {total_amount}\nPaid: {paid_amount}\nDue: {due_amount}\nDate: {date}\n\nThank you,\n{company_name}";

            $subjectTemplate = (string) Setting::getValue('notify_sale_email_subject', $defaultSubject);
            $bodyTemplate = (string) Setting::getValue('notify_sale_template', $defaultBody);

            $subject = strtr($subjectTemplate, $vars);
            $body = strtr($bodyTemplate, $vars);

            // 1. Send SMS
            if ($smsEnabled && ! empty($customer->phone)) {
                $this->sendSmsAndLog($customer, $body, "Order {$order->order_number} confirmation");
            }

            // 2. Send WhatsApp
            if ($whatsappEnabled && ! empty($customer->phone)) {
                $this->sendWhatsAppAndLog($customer, $body, "Order {$order->order_number} confirmation");
            }

            // 3. Send Email
            if ($emailEnabled && ! empty($customer->email)) {
                $this->sendEmailAndLog($customer, $subject, $body);
            }
        } catch (\Throwable $e) {
            Log::error('Error in sendSaleCompletedNotification', [
                'order_id' => $order->id ?? null,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Send Payment Received notification (for sales orders with remaining due).
     */
    public function sendPaymentReceivedNotification(Payment $payment, ?SalesOrder $order = null): void
    {
        try {
            $order = $order ?? $payment->salesOrder;
            if (! $order) {
                return;
            }

            $order->refresh();
            $order->loadMissing('customer');
            $customer = $order->customer;
            if (! $customer) {
                return;
            }

            $isDueCollectNotifyEnabled = (bool) Setting::getValue('notify_due_collect_enabled', true);
            if (! $isDueCollectNotifyEnabled) {
                return;
            }

            $emailEnabled = (bool) Setting::getValue('notify_due_collect_email', true);
            $smsEnabled = (bool) Setting::getValue('notify_due_collect_sms', true);
            $whatsappEnabled = (bool) Setting::getValue('notify_due_collect_whatsapp', true);

            $currency = (string) Setting::getValue('currency', 'BDT');
            $storeName = (string) Setting::getValue('store_name', config('app.name', 'MaccPro'));

            $vars = [
                '{customer_name}' => $customer->name ?? 'Valued Customer',
                '{order_number}' => $order->order_number,
                '{collected_amount}' => number_format((float) $payment->amount, 2)." {$currency}",
                '{remaining_due}' => number_format((float) $order->due_amount, 2)." {$currency}",
                '{payment_method}' => ucfirst((string) $payment->payment_method),
                '{company_name}' => $storeName,
                '{store_name}' => $storeName,
                '{date}' => now()->format('d M Y, h:i A'),
            ];

            $defaultSubject = 'Payment Received: {order_number} - {company_name}';
            $defaultBody = "Dear {customer_name},\nWe have received payment of {collected_amount} for Order #{order_number} via {payment_method}.\nRemaining Due: {remaining_due}\nDate: {date}\n\nThank you,\n{company_name}";

            $subjectTemplate = (string) Setting::getValue('notify_due_collect_email_subject', $defaultSubject);
            $bodyTemplate = (string) Setting::getValue('notify_due_collect_template', $defaultBody);

            $subject = strtr($subjectTemplate, $vars);
            $body = strtr($bodyTemplate, $vars);

            // 1. Send SMS
            if ($smsEnabled && ! empty($customer->phone)) {
                $this->sendSmsAndLog($customer, $body, "Payment received for {$order->order_number}");
            }

            // 2. Send WhatsApp
            if ($whatsappEnabled && ! empty($customer->phone)) {
                $this->sendWhatsAppAndLog($customer, $body, "Payment received for {$order->order_number}");
            }

            // 3. Send Email
            if ($emailEnabled && ! empty($customer->email)) {
                $this->sendEmailAndLog($customer, $subject, $body);
            }
        } catch (\Throwable $e) {
            Log::error('Error in sendPaymentReceivedNotification', [
                'payment_id' => $payment->id ?? null,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Send Due Payment Received notification (for customer direct due payments).
     */
    public function sendCustomerDuePaymentNotification(Customer $customer, float $amount, float $newDueBalance, ?string $note = null): void
    {
        try {
            $isDueCollectNotifyEnabled = (bool) Setting::getValue('notify_due_collect_enabled', true);
            if (! $isDueCollectNotifyEnabled) {
                return;
            }

            $emailEnabled = (bool) Setting::getValue('notify_due_collect_email', true);
            $smsEnabled = (bool) Setting::getValue('notify_due_collect_sms', true);
            $whatsappEnabled = (bool) Setting::getValue('notify_due_collect_whatsapp', true);

            $currency = (string) Setting::getValue('currency', 'BDT');
            $storeName = (string) Setting::getValue('store_name', config('app.name', 'MaccPro'));

            $vars = [
                '{customer_name}' => $customer->name ?? 'Valued Customer',
                '{order_number}' => 'Account Due Payment',
                '{collected_amount}' => number_format($amount, 2)." {$currency}",
                '{remaining_due}' => number_format($newDueBalance, 2)." {$currency}",
                '{company_name}' => $storeName,
                '{store_name}' => $storeName,
                '{date}' => now()->format('d M Y, h:i A'),
            ];

            $defaultSubject = 'Due Payment Received - {company_name}';
            $defaultBody = "Dear {customer_name},\nWe have successfully received your due payment of {collected_amount}.\nYour current remaining due balance is: {remaining_due}.\nDate: {date}\n\nThank you,\n{company_name}";

            $subjectTemplate = (string) Setting::getValue('notify_due_collect_email_subject', $defaultSubject);
            $bodyTemplate = (string) Setting::getValue('notify_due_collect_template', $defaultBody);

            $subject = strtr($subjectTemplate, $vars);
            $body = strtr($bodyTemplate, $vars);

            // 1. Send SMS
            if ($smsEnabled && ! empty($customer->phone)) {
                $this->sendSmsAndLog($customer, $body, 'Customer Due Payment Receipt');
            }

            // 2. Send WhatsApp
            if ($whatsappEnabled && ! empty($customer->phone)) {
                $this->sendWhatsAppAndLog($customer, $body, 'Customer Due Payment Receipt');
            }

            // 3. Send Email
            if ($emailEnabled && ! empty($customer->email)) {
                $this->sendEmailAndLog($customer, $subject, $body);
            }
        } catch (\Throwable $e) {
            Log::error('Error in sendCustomerDuePaymentNotification', [
                'customer_id' => $customer->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Send Due Reminder notification across requested / enabled channels.
     */
    public function sendDueReminderNotification(Customer $customer, array $channels = ['sms', 'email', 'whatsapp'], ?string $customMessage = null): array
    {
        $results = ['sms' => false, 'email' => false, 'whatsapp' => false, 'messages' => []];

        try {
            $totalDue = (float) ($customer->due_balance ?? 0) + (float) $customer->getTotalDueAmount();
            $currency = (string) Setting::getValue('currency', 'BDT');
            $storeName = (string) Setting::getValue('store_name', config('app.name', 'MaccPro'));

            $vars = [
                '{customer_name}' => $customer->name ?? 'Valued Customer',
                '{due_amount}' => number_format($totalDue, 2)." {$currency}",
                '{company_name}' => $storeName,
                '{store_name}' => $storeName,
                '{date}' => now()->format('d M Y'),
            ];

            $defaultSubject = 'Due Payment Reminder - {company_name}';
            $defaultBody = "Dear {customer_name},\nThis is a friendly reminder that you have an outstanding due balance of {due_amount} with {company_name}. Please settle the due amount at your earliest convenience.\n\nThank you,\n{company_name}";

            $subjectTemplate = (string) Setting::getValue('notify_due_reminder_email_subject', $defaultSubject);
            $bodyTemplate = ! empty($customMessage) ? $customMessage : (string) Setting::getValue('notify_due_reminder_template', $defaultBody);

            $subject = strtr($subjectTemplate, $vars);
            $body = strtr($bodyTemplate, $vars);

            // 1. Send SMS if requested
            if (in_array('sms', $channels, true) && ! empty($customer->phone)) {
                $res = $this->sendSmsAndLog($customer, $body, 'Due Payment Reminder');
                $results['sms'] = $res['success'];
                $results['messages'][] = 'SMS: '.($res['message'] ?? ($res['success'] ? 'Sent' : 'Failed'));
            }

            // 2. Send WhatsApp if requested
            if (in_array('whatsapp', $channels, true) && ! empty($customer->phone)) {
                $res = $this->sendWhatsAppAndLog($customer, $body, 'Due Payment Reminder');
                $results['whatsapp'] = $res['success'];
                $results['messages'][] = 'WhatsApp: '.($res['message'] ?? ($res['success'] ? 'Sent' : 'Failed'));
            }

            // 3. Send Email if requested
            if (in_array('email', $channels, true) && ! empty($customer->email)) {
                $res = $this->sendEmailAndLog($customer, $subject, $body);
                $results['email'] = $res['success'];
                $results['messages'][] = 'Email: '.($res['message'] ?? ($res['success'] ? 'Sent' : 'Failed'));
            }
        } catch (\Throwable $e) {
            Log::error('Error in sendDueReminderNotification', [
                'customer_id' => $customer->id,
                'error' => $e->getMessage(),
            ]);
            $results['messages'][] = 'Error: '.$e->getMessage();
        }

        return $results;
    }

    /**
     * Send Admin Auth Activity SMS alert (on staff/admin login or logout).
     */
    public function sendAuthActivitySms(User $user, string $eventType = 'login', ?string $ipAddress = null): void
    {
        try {
            $isLogin = $eventType === 'login';
            $settingKey = $isLogin ? 'login_notify_sms_admin' : 'logout_notify_sms_admin';
            $isEnabled = (bool) Setting::getValue($settingKey, false);

            if (! $isEnabled) {
                return;
            }

            // Admin alert phone number from settings
            $adminPhone = (string) Setting::getValue('admin_alert_phone', '');
            if (empty($adminPhone)) {
                $adminPhone = (string) Setting::getValue('store_phone', '');
            }

            if (empty($adminPhone)) {
                Log::info('Auth activity SMS alert skipped: admin_alert_phone is not set.', [
                    'user_id' => $user->id,
                    'event' => $eventType,
                ]);

                return;
            }

            $storeName = (string) Setting::getValue('store_name', config('app.name', 'MaccPro'));
            $vars = [
                '{user_name}' => $user->name,
                '{user_email}' => $user->email,
                '{event}' => ucfirst($eventType),
                '{time}' => now()->format('d M Y, h:i A'),
                '{ip_address}' => $ipAddress ?? request()->ip() ?? 'N/A',
                '{company_name}' => $storeName,
                '{store_name}' => $storeName,
            ];

            if ($isLogin) {
                $defaultTemplate = 'Security Alert: {user_name} ({user_email}) has logged in at {time} from IP {ip_address}. - {company_name}';
                $template = (string) Setting::getValue('login_sms_template', $defaultTemplate);
            } else {
                $defaultTemplate = 'Security Alert: {user_name} ({user_email}) has logged out at {time} from IP {ip_address}. - {company_name}';
                $template = (string) Setting::getValue('logout_sms_template', $defaultTemplate);
            }

            $message = strtr($template, $vars);

            $this->smsService->send($adminPhone, $message);
        } catch (\Throwable $e) {
            Log::error('Auth activity SMS notification failed', [
                'user_id' => $user->id,
                'event' => $eventType,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Send SMS and log to CustomerCommunicationLog.
     */
    protected function sendSmsAndLog(Customer $customer, string $message, string $subject = 'SMS Notification'): array
    {
        $response = $this->smsService->send($customer->phone, $message);
        $status = $response['success'] ? CustomerCommunicationLog::STATUS_SENT : CustomerCommunicationLog::STATUS_FAILED;

        $this->logCommunication($customer, CustomerCommunicationLog::CHANNEL_SMS, $subject, $message, $customer->phone, $status);

        return $response;
    }

    /**
     * Send WhatsApp and log to CustomerCommunicationLog.
     */
    protected function sendWhatsAppAndLog(Customer $customer, string $message, string $subject = 'WhatsApp Notification'): array
    {
        $response = $this->whatsAppService->send($customer->phone, $message);
        $status = $response['success'] ? CustomerCommunicationLog::STATUS_SENT : CustomerCommunicationLog::STATUS_FAILED;

        $this->logCommunication($customer, CustomerCommunicationLog::CHANNEL_WHATSAPP, $subject, $message, $customer->phone, $status);

        return $response;
    }

    /**
     * Send Email and log to CustomerCommunicationLog.
     */
    protected function sendEmailAndLog(Customer $customer, string $subject, string $message): array
    {
        $status = CustomerCommunicationLog::STATUS_SENT;
        $errorMsg = null;

        if (! (bool) Setting::getValue('email_enabled', false)) {
            $status = CustomerCommunicationLog::STATUS_FAILED;
            $errorMsg = 'Email notifications are disabled in settings.';
        } else {
            try {
                $this->applyTenantMailConfig();
                $recipient = $customer->email;

                Mail::raw($message, function ($mail) use ($recipient, $subject) {
                    $mail->to($recipient)->subject($subject);
                });
            } catch (\Throwable $e) {
                $status = CustomerCommunicationLog::STATUS_FAILED;
                $errorMsg = $e->getMessage();
                Log::error('Customer notification email failed', [
                    'customer_id' => $customer->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $logBody = $message;
        if ($errorMsg) {
            $logBody .= "\n\n[Delivery Error] ".$errorMsg;
        }

        $this->logCommunication($customer, CustomerCommunicationLog::CHANNEL_EMAIL, $subject, $logBody, $customer->email, $status);

        return [
            'success' => $status === CustomerCommunicationLog::STATUS_SENT,
            'message' => $errorMsg ?: 'Email sent successfully.',
        ];
    }

    protected function logCommunication(Customer $customer, string $channel, ?string $subject, string $body, ?string $recipient, string $status): void
    {
        try {
            CustomerCommunicationLog::query()->create([
                'tenant_id' => function_exists('tenant') ? tenant('id') : null,
                'customer_id' => $customer->id,
                'channel' => $channel,
                'subject' => $subject,
                'body' => $body,
                'recipient' => $recipient,
                'status' => $status,
                'sent_at' => now(),
                'created_by' => auth()->id(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Failed to write CustomerCommunicationLog', [
                'customer_id' => $customer->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    protected function applyTenantMailConfig(): void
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
                    // leave unset if decrypt fails
                }
            }
        }

        Config::set('mail.from.address', Setting::getValue('mail_from_address', config('mail.from.address')));
        Config::set('mail.from.name', Setting::getValue('mail_from_name', config('mail.from.name')));
    }
}
