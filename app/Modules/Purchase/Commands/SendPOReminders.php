<?php

namespace App\Modules\Purchase\Commands;

use App\Modules\Purchase\Models\POReminder;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Sales\Models\Payment;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SendPOReminders extends Command
{
    protected $signature = 'pos:send-po-reminders
                            {--days=3 : Number of days before sending reminder}
                            {--force : Force send reminders even if already sent}';

    protected $description = 'Send scheduled reminders for purchase orders (delivery, due, renewal)';

    public function handle()
    {
        $daysThreshold = (int) $this->option('days');
        $force = $this->option('force');

        $this->info("Checking for POs needing reminders (threshold: {$daysThreshold} days)...");

        $deliveryCount = $this->sendDeliveryReminders($daysThreshold, $force);
        $dueCount = $this->sendDueReminders($daysThreshold, $force);
        $renewalCount = $this->sendRenewalReminders($daysThreshold, $force);

        $this->info("\nReminders sent: Delivery={$deliveryCount}, Due={$dueCount}, Renewal={$renewalCount}");

        return Command::SUCCESS;
    }

    /**
     * Send PO delivery reminders (expected_delivery_date approaching or overdue).
     */
    protected function sendDeliveryReminders(int $daysThreshold, bool $force): int
    {
        $query = PurchaseOrder::whereIn('status', [
            PurchaseOrder::STATUS_PENDING,
            PurchaseOrder::STATUS_APPROVED,
            PurchaseOrder::STATUS_PARTIALLY_RECEIVED,
        ])
            ->whereNotNull('expected_delivery_date')
            ->where(function ($q) use ($daysThreshold) {
                // Delivery date is today, within X days, or past
                $q->whereDate('expected_delivery_date', '<=', Carbon::now()->addDays($daysThreshold))
                    ->orWhereDate('expected_delivery_date', '<=', Carbon::now());
            });

        $purchaseOrders = $query->with('supplier')->get();
        $sentCount = 0;

        foreach ($purchaseOrders as $po) {
            if (! $force && $this->recentReminderExists($po->id, POReminder::REASON_DELIVERY)) {
                continue;
            }
            $daysPending = (int) Carbon::parse($po->created_at)->diffInDays(now());
            $isOverdue = Carbon::parse($po->expected_delivery_date)->isPast();
            $message = $this->generateDeliveryMessage($po, $daysPending, $isOverdue);
            if ($this->createAndSendReminder($po, POReminder::REASON_DELIVERY, $message, $daysPending, $isOverdue ? 'Overdue delivery' : 'Delivery approaching', $force)) {
                $sentCount++;
                $this->info("Sent delivery reminder for PO #{$po->po_number}");
            }
        }

        return $sentCount;
    }

    /**
     * Send payment due reminders (payment_due_date approaching or overdue, due_amount > 0).
     */
    protected function sendDueReminders(int $daysThreshold, bool $force): int
    {
        $query = PurchaseOrder::whereIn('status', [
            PurchaseOrder::STATUS_PENDING,
            PurchaseOrder::STATUS_APPROVED,
            PurchaseOrder::STATUS_PARTIALLY_RECEIVED,
            PurchaseOrder::STATUS_RECEIVED,
        ])
            ->whereNotNull('payment_due_date')
            ->where('due_amount', '>', 0)
            ->where(function ($q) use ($daysThreshold) {
                $q->whereDate('payment_due_date', '<=', Carbon::now()->addDays($daysThreshold))
                    ->orWhereDate('payment_due_date', '<=', Carbon::now());
            });

        $purchaseOrders = $query->with('supplier')->get();
        $sentCount = 0;

        foreach ($purchaseOrders as $po) {
            if (! $force && $this->recentReminderExists($po->id, POReminder::REASON_DUE)) {
                continue;
            }
            $isOverdue = Carbon::parse($po->payment_due_date)->isPast();
            $message = $this->generateDueMessage($po, $isOverdue);
            $daysPending = Carbon::parse($po->payment_due_date)->diffInDays(now(), false);
            if ($this->createAndSendReminder($po, POReminder::REASON_DUE, $message, (int) abs($daysPending), $isOverdue ? 'Payment overdue' : 'Payment due soon', $force)) {
                $sentCount++;
                $this->info("Sent due reminder for PO #{$po->po_number}");
            }
        }

        return $sentCount;
    }

    /**
     * Send renewal reminders (next_renewal_date approaching or overdue, is_recurring).
     */
    protected function sendRenewalReminders(int $daysThreshold, bool $force): int
    {
        $query = PurchaseOrder::where('is_recurring', true)
            ->whereNotNull('next_renewal_date')
            ->whereIn('status', [
                PurchaseOrder::STATUS_PENDING,
                PurchaseOrder::STATUS_APPROVED,
                PurchaseOrder::STATUS_PARTIALLY_RECEIVED,
                PurchaseOrder::STATUS_RECEIVED,
            ])
            ->where(function ($q) use ($daysThreshold) {
                $q->whereDate('next_renewal_date', '<=', Carbon::now()->addDays($daysThreshold))
                    ->orWhereDate('next_renewal_date', '<=', Carbon::now());
            });

        $purchaseOrders = $query->with('supplier')->get();
        $sentCount = 0;

        foreach ($purchaseOrders as $po) {
            if (! $force && $this->recentReminderExists($po->id, POReminder::REASON_RENEWAL)) {
                continue;
            }
            $isOverdue = Carbon::parse($po->next_renewal_date)->isPast();
            $message = $this->generateRenewalMessage($po, $isOverdue);
            $daysPending = Carbon::parse($po->next_renewal_date)->diffInDays(now(), false);
            if ($this->createAndSendReminder($po, POReminder::REASON_RENEWAL, $message, (int) abs($daysPending), $isOverdue ? 'Renewal overdue' : 'Renewal approaching', $force)) {
                $sentCount++;
                $this->info("Sent renewal reminder for PO #{$po->po_number}");
            }
        }

        return $sentCount;
    }

    protected function recentReminderExists(int $poId, string $reason): bool
    {
        return POReminder::where('purchase_order_id', $poId)
            ->where('reminder_reason', $reason)
            ->where('is_sent', true)
            ->where('sent_at', '>=', Carbon::now()->subDay())
            ->exists();
    }

    protected function createAndSendReminder(PurchaseOrder $po, string $reason, string $message, int $daysPending, string $notes, bool $force): bool
    {
        try {
            $reminder = POReminder::create([
                'tenant_id' => tenant('id'),
                'purchase_order_id' => $po->id,
                'reminder_type' => 'in_app',
                'reminder_reason' => $reason,
                'message' => $message,
                'days_pending' => (int) $daysPending,
                'is_sent' => false,
                'notes' => $notes,
            ]);

            $this->sendReminder($reminder, $po);
            $reminder->update([
                'is_sent' => true,
                'sent_at' => now(),
                'sent_to' => 'system',
            ]);

            Log::info('PO Reminder sent', [
                'po_id' => $po->id,
                'po_number' => $po->po_number,
                'reason' => $reason,
                'tenant_id' => tenant('id'),
            ]);

            return true;
        } catch (\Exception $e) {
            $this->error("Failed to send {$reason} reminder for PO #{$po->po_number}: {$e->getMessage()}");
            Log::error('PO Reminder failed', [
                'po_id' => $po->id,
                'reason' => $reason,
                'error' => $e->getMessage(),
                'tenant_id' => tenant('id'),
            ]);

            return false;
        }
    }

    protected function generateDeliveryMessage(PurchaseOrder $po, int $daysPending, bool $isOverdue): string
    {
        $supplier = $po->supplier->name ?? 'Supplier';
        $status = ucfirst(str_replace('_', ' ', $po->status));
        $ed = $po->expected_delivery_date ? Carbon::parse($po->expected_delivery_date)->format('Y-m-d') : 'N/A';
        if ($isOverdue) {
            $overdueDays = Carbon::parse($po->expected_delivery_date)->diffInDays(now());

            return "⚠️ DELIVERY OVERDUE: PO #{$po->po_number} from {$supplier} is {$overdueDays} days overdue. Expected: {$ed}. Status: {$status}";
        }

        return "📋 DELIVERY REMINDER: PO #{$po->po_number} from {$supplier} has been pending {$daysPending} days. Expected delivery: {$ed}. Status: {$status}";
    }

    protected function generateDueMessage(PurchaseOrder $po, bool $isOverdue): string
    {
        $supplier = $po->supplier->name ?? 'Supplier';
        $dueDate = Carbon::parse($po->payment_due_date)->format('Y-m-d');
        $amount = number_format($po->due_amount ?? 0, 2);
        if ($isOverdue) {
            $days = Carbon::parse($po->payment_due_date)->diffInDays(now());

            return "⚠️ PAYMENT DUE: PO #{$po->po_number} from {$supplier} is {$days} days overdue. Due: {$dueDate}. Amount: {$amount} BDT";
        }

        return "📋 PAYMENT DUE: PO #{$po->po_number} from {$supplier} – payment due {$dueDate}. Amount: {$amount} BDT";
    }

    protected function generateRenewalMessage(PurchaseOrder $po, bool $isOverdue): string
    {
        $supplier = $po->supplier->name ?? 'Supplier';
        $renewalDate = Carbon::parse($po->next_renewal_date)->format('Y-m-d');
        if ($isOverdue) {
            $days = Carbon::parse($po->next_renewal_date)->diffInDays(now());

            return "⚠️ RENEWAL OVERDUE: Recurring PO #{$po->po_number} from {$supplier} – renewal was {$days} days ago ({$renewalDate})";
        }

        return "📋 RENEWAL REMINDER: Recurring PO #{$po->po_number} from {$supplier} – renewal date: {$renewalDate}";
    }

    protected function sendReminder(POReminder $reminder, PurchaseOrder $po): void
    {
        // Placeholder: extend to email/SMS/in-app notifications
    }
}
