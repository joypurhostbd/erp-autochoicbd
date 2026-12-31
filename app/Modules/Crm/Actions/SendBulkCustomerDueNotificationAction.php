<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actions;

use App\Modules\Crm\Models\Customer;
use App\Modules\Integrations\Services\CustomerNotificationService;
use App\Modules\Sales\Models\SalesOrder;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;

class SendBulkCustomerDueNotificationAction extends Action
{
    public function __construct(
        protected CustomerNotificationService $notificationService,
    ) {}

    public function run(array $data): array
    {
        $channels = ! empty($data['channels']) ? (array) $data['channels'] : ['sms', 'email', 'whatsapp'];
        $customMessage = $data['custom_message'] ?? null;
        $target = $data['target'] ?? 'all'; // 'all', 'sales_due', 'direct_due'

        $query = Customer::query();

        if ($target === 'direct_due') {
            $query->where('due_balance', '>', 0);
        } elseif ($target === 'sales_due') {
            $query->whereHas('salesOrders', function ($sq) {
                $sq->where('due_amount', '>', 0)
                    ->whereNotIn('status', [SalesOrder::STATUS_VOIDED, SalesOrder::STATUS_CANCELLED, SalesOrder::STATUS_REFUNDED]);
            });
        } else {
            // 'all'
            $query->where(function ($q) {
                $q->where('due_balance', '>', 0)
                    ->orWhereHas('salesOrders', function ($sq) {
                        $sq->where('due_amount', '>', 0)
                            ->whereNotIn('status', [SalesOrder::STATUS_VOIDED, SalesOrder::STATUS_CANCELLED, SalesOrder::STATUS_REFUNDED]);
                    });
            });
        }

        $customers = $query->get();

        $processedCount = 0;
        $successCount = 0;
        $failedCount = 0;
        $channelStats = [
            'sms' => 0,
            'email' => 0,
            'whatsapp' => 0,
        ];

        foreach ($customers as $customer) {
            $processedCount++;
            try {
                $res = $this->notificationService->sendDueReminderNotification($customer, $channels, $customMessage);

                $anySuccess = false;
                if (! empty($res['sms'])) {
                    $channelStats['sms']++;
                    $anySuccess = true;
                }
                if (! empty($res['email'])) {
                    $channelStats['email']++;
                    $anySuccess = true;
                }
                if (! empty($res['whatsapp'])) {
                    $channelStats['whatsapp']++;
                    $anySuccess = true;
                }

                if ($anySuccess) {
                    $successCount++;
                } else {
                    $failedCount++;
                }
            } catch (\Throwable $e) {
                $failedCount++;
                Log::error('Bulk due notification failed for customer', [
                    'customer_id' => $customer->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return [
            'total_targeted' => $customers->count(),
            'processed_count' => $processedCount,
            'success_count' => $successCount,
            'failed_count' => $failedCount,
            'channels' => $channels,
            'channel_stats' => $channelStats,
            'target' => $target,
        ];
    }

    public function rules(): array
    {
        return [
            'channels' => ['required', 'array', 'min:1'],
            'channels.*' => ['string', 'in:sms,email,whatsapp'],
            'target' => ['nullable', 'string', 'in:all,sales_due,direct_due'],
            'custom_message' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function htmlResponse($result = null): RedirectResponse
    {
        $processed = $result['processed_count'] ?? 0;
        $success = $result['success_count'] ?? 0;
        $failed = $result['failed_count'] ?? 0;

        $msg = "Bulk Due Notice Processed: {$processed} customer(s) targeted ({$success} sent, {$failed} skipped/failed).";

        return back()->with('success', $msg);
    }

    public function jsonResponse($result = null, $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Bulk Due Notice Processed: '.($result['success_count'] ?? 0).' sent successfully.',
            'data' => $result,
        ], $status);
    }
}
