<?php

declare(strict_types=1);

namespace App\Modules\Settings\Actions;

use App\Modules\Integrations\Services\SmsService;
use App\Modules\Reports\Actions\GetDailyBusinessSummaryAction;
use App\Modules\Settings\Models\Setting;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Log;

class SendDailyBusinessSummarySmsAction extends Action
{
    public function __construct(
        protected GetDailyBusinessSummaryAction $getSummaryAction,
        protected SmsService $smsService,
    ) {}

    /**
     * Build and send daily business closing summary SMS to the specified or configured admin phone.
     *
     * @param  string|null  $phone  Recipient phone number (defaults to admin_alert_phone setting)
     * @param  string|null  $date  Date of report (defaults to today)
     * @param  string|null  $customTemplate  Custom template override
     * @return array{
     *     success: bool,
     *     message: string,
     *     sms_text: string,
     *     phone: string,
     *     summary: array
     * }
     */
    public function run(?string $phone = null, ?string $date = null, ?string $customTemplate = null): array
    {
        $recipientPhone = $phone ?: (string) Setting::getValue('admin_alert_phone', Setting::getValue('store_phone', ''));

        if (empty(trim($recipientPhone))) {
            return [
                'success' => false,
                'message' => 'Admin alert mobile number is not configured. Please enter a valid phone number.',
                'sms_text' => '',
                'phone' => '',
                'summary' => [],
            ];
        }

        $summary = $this->getSummaryAction->run($date);
        $messageText = $this->renderMessageText($summary, $customTemplate);

        try {
            $result = $this->smsService->send($recipientPhone, $messageText);

            if ($result['success']) {
                if (function_exists('tenant') && tenant('id')) {
                    try {
                        Setting::setValue('daily_summary_last_sent_date', $summary['date'], 'string', 'notifications');
                        Setting::setValue('daily_summary_last_sent_at', now()->toIso8601String(), 'string', 'notifications');
                    } catch (\Throwable $e) {
                        // ignore setting update failure if tenant context isn't fully booted
                    }
                }

                Log::info('Daily business summary SMS sent successfully', [
                    'tenant_id' => function_exists('tenant') ? tenant('id') : null,
                    'phone' => $recipientPhone,
                    'date' => $summary['date'],
                ]);

                return [
                    'success' => true,
                    'message' => 'Daily closing summary SMS sent successfully to '.$recipientPhone,
                    'sms_text' => $messageText,
                    'phone' => $recipientPhone,
                    'summary' => $summary,
                ];
            }

            return [
                'success' => false,
                'message' => $result['message'] ?? 'Failed to dispatch SMS through gateway.',
                'sms_text' => $messageText,
                'phone' => $recipientPhone,
                'summary' => $summary,
            ];
        } catch (\Throwable $e) {
            Log::error('SendDailyBusinessSummarySmsAction failed', [
                'tenant_id' => tenant('id'),
                'phone' => $recipientPhone,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'SMS gateway error: '.$e->getMessage(),
                'sms_text' => $messageText,
                'phone' => $recipientPhone,
                'summary' => $summary,
            ];
        }
    }

    /**
     * Render the SMS body by substituting dynamic placeholders with real values.
     */
    public function renderMessageText(array $summary, ?string $customTemplate = null): string
    {
        $storeName = (string) Setting::getValue('store_name', config('app.name', 'MaccPro'));
        $template = $customTemplate ?: (string) Setting::getValue('daily_summary_sms_template', '');

        if (empty(trim($template))) {
            return $this->buildDefaultMessage($summary, $storeName);
        }

        $replacements = [
            '{store_name}' => $storeName,
            '{company_name}' => $storeName,
            '{date}' => $summary['formatted_date'],
            '{purchase_amount}' => number_format((float) $summary['purchase_amount'], 2),
            '{sales_amount}' => number_format((float) $summary['sales_amount'], 2),
            '{paid_sales_amount}' => number_format((float) $summary['paid_sales_amount'], 2),
            '{due_sales_amount}' => number_format((float) $summary['due_sales_amount'], 2),
            '{returns_amount}' => number_format((float) $summary['returns_amount'], 2),
            '{expenses_amount}' => number_format((float) $summary['expenses_amount'], 2),
            '{due_collection_amount}' => number_format((float) $summary['due_collection_amount'], 2),
            '{orders_count}' => (string) ($summary['orders_count'] ?? 0),
            '{net_sales}' => number_format((float) ($summary['net_sales'] ?? 0), 2),
            '{total_customer_inflow}' => number_format((float) ($summary['total_customer_inflow'] ?? 0), 2),
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $template);
    }

    /**
     * Construct dynamic default template conforming to tenant inclusion checkbox preferences.
     */
    protected function buildDefaultMessage(array $summary, string $storeName): string
    {
        $includePurchase = (bool) Setting::getValue('daily_summary_include_purchase', true);
        $includeSales = (bool) Setting::getValue('daily_summary_include_sales', true);
        $includePaidSales = (bool) Setting::getValue('daily_summary_include_paid_sales', true);
        $includeDueSales = (bool) Setting::getValue('daily_summary_include_due_sales', true);
        $includeReturns = (bool) Setting::getValue('daily_summary_include_returns', true);
        $includeExpenses = (bool) Setting::getValue('daily_summary_include_expenses', true);
        $includeDueCollection = (bool) Setting::getValue('daily_summary_include_due_collection', true);

        $lines = [];
        $lines[] = "Daily Closing ({$summary['formatted_date']}) - {$storeName}:";

        if ($includeSales) {
            $breakdown = [];
            if ($includePaidSales) {
                $breakdown[] = 'Paid: '.number_format((float) $summary['paid_sales_amount'], 2);
            }
            if ($includeDueSales) {
                $breakdown[] = 'Due: '.number_format((float) $summary['due_sales_amount'], 2);
            }
            $salesLine = 'Sales: Tk '.number_format((float) $summary['sales_amount'], 2);
            if (! empty($breakdown)) {
                $salesLine .= ' ('.implode(', ', $breakdown).')';
            }
            $lines[] = $salesLine;
        }

        if ($includePurchase) {
            $lines[] = 'Purchase: Tk '.number_format((float) $summary['purchase_amount'], 2);
        }

        if ($includeReturns) {
            $lines[] = 'Return: Tk '.number_format((float) $summary['returns_amount'], 2);
        }

        if ($includeExpenses) {
            $lines[] = 'Expense: Tk '.number_format((float) $summary['expenses_amount'], 2);
        }

        if ($includeDueCollection) {
            $lines[] = 'Due Collected: Tk '.number_format((float) $summary['due_collection_amount'], 2);
        }

        return implode("\n", $lines);
    }
}
