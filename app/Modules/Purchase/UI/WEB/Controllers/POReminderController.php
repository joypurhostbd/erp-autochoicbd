<?php

namespace App\Modules\Purchase\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Purchase\Models\POReminder;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Models\Supplier;
use Carbon\Carbon;
use Illuminate\Http\Request;

class POReminderController extends Controller
{
    /**
     * Display purchase orders that need delivery, payment, or renewal reminders.
     */
    public function index(Request $request)
    {
        $daysThreshold = max(1, (int) ($request->input('days_pending', 3)));
        $reminderReason = $request->input('reminder_reason');
        $thresholdDate = Carbon::now()->addDays($daysThreshold)->endOfDay();

        $openStatuses = [
            PurchaseOrder::STATUS_PENDING,
            PurchaseOrder::STATUS_APPROVED,
            PurchaseOrder::STATUS_PARTIALLY_RECEIVED,
        ];

        $dueStatuses = array_merge($openStatuses, [PurchaseOrder::STATUS_RECEIVED]);

        $query = PurchaseOrder::query()
            ->with(['supplier', 'warehouse', 'reminders'])
            ->when($request->search, function ($q, $search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('po_number', 'like', "%{$search}%")
                        ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($request->supplier_id, fn ($q, $id) => $q->where('supplier_id', $id))
            ->when($request->status, fn ($q, $status) => $q->where('status', $status));

        if ($reminderReason === 'delivery') {
            $query->whereIn('status', $openStatuses)
                ->where(function ($q) use ($thresholdDate) {
                    $q->whereNull('expected_delivery_date')
                        ->orWhereDate('expected_delivery_date', '<=', $thresholdDate);
                });
        } elseif ($reminderReason === 'due') {
            $query->whereIn('status', $dueStatuses)
                ->where('due_amount', '>', 0)
                ->where(function ($q) use ($thresholdDate) {
                    $q->whereNull('payment_due_date')
                        ->orWhereDate('payment_due_date', '<=', $thresholdDate);
                });
        } elseif ($reminderReason === 'renewal') {
            $query->whereIn('status', $dueStatuses)
                ->where('is_recurring', true)
                ->whereNotNull('next_renewal_date')
                ->whereDate('next_renewal_date', '<=', $thresholdDate);
        } else {
            // All reminder types: delivery, due balance, or renewal approaching
            $query->where(function ($q) use ($openStatuses, $dueStatuses, $thresholdDate) {
                $q->where(function ($delivery) use ($openStatuses, $thresholdDate) {
                    $delivery->whereIn('status', $openStatuses)
                        ->where(function ($d) use ($thresholdDate) {
                            $d->whereNull('expected_delivery_date')
                                ->orWhereDate('expected_delivery_date', '<=', $thresholdDate);
                        });
                })->orWhere(function ($due) use ($dueStatuses, $thresholdDate) {
                    $due->whereIn('status', $dueStatuses)
                        ->where('due_amount', '>', 0)
                        ->where(function ($d) use ($thresholdDate) {
                            $d->whereNull('payment_due_date')
                                ->orWhereDate('payment_due_date', '<=', $thresholdDate);
                        });
                })->orWhere(function ($renewal) use ($dueStatuses, $thresholdDate) {
                    $renewal->whereIn('status', $dueStatuses)
                        ->where('is_recurring', true)
                        ->whereNotNull('next_renewal_date')
                        ->whereDate('next_renewal_date', '<=', $thresholdDate);
                });
            });
        }

        $purchaseOrders = $query
            ->orderByRaw('expected_delivery_date IS NULL, expected_delivery_date ASC')
            ->orderBy('payment_due_date')
            ->orderByDesc('due_amount')
            ->orderBy('created_at')
            ->paginate(20)
            ->withQueryString();

        $purchaseOrders->getCollection()->transform(function ($po) use ($daysThreshold) {
            $now = Carbon::now();

            $po->days_pending = (int) Carbon::parse($po->created_at)->diffInDays($now);
            $po->is_overdue = $po->expected_delivery_date
                && Carbon::parse($po->expected_delivery_date)->isPast();
            $po->overdue_days = $po->is_overdue
                ? (int) Carbon::parse($po->expected_delivery_date)->diffInDays($now)
                : 0;
            $po->last_reminder = $po->reminders->sortByDesc('sent_at')->first();

            $openStatuses = [
                PurchaseOrder::STATUS_PENDING,
                PurchaseOrder::STATUS_APPROVED,
                PurchaseOrder::STATUS_PARTIALLY_RECEIVED,
            ];

            $po->needs_delivery_reminder = in_array($po->status, $openStatuses, true)
                && (
                    ! $po->expected_delivery_date
                    || Carbon::parse($po->expected_delivery_date)->lte($now->copy()->addDays($daysThreshold))
                );

            $po->needs_due_reminder = (float) $po->due_amount > 0
                && (
                    ! $po->payment_due_date
                    || Carbon::parse($po->payment_due_date)->lte($now->copy()->addDays($daysThreshold))
                );

            $po->needs_renewal_reminder = (bool) $po->is_recurring
                && $po->next_renewal_date
                && Carbon::parse($po->next_renewal_date)->lte($now->copy()->addDays($daysThreshold));

            return $po;
        });

        $suppliers = Supplier::query()->where('is_active', true)->orderBy('name')->get();

        return view('purchase-orders.reminders', [
            'purchaseOrders' => $purchaseOrders,
            'suppliers' => $suppliers,
            'daysPending' => $daysThreshold,
            'reminderReason' => $reminderReason,
        ])->with('hideLayoutAlerts', true);
    }

    /**
     * Show reminder history for a PO.
     */
    public function show($id)
    {
        $purchaseOrder = PurchaseOrder::query()->with(['supplier', 'warehouse', 'reminders'])
            ->findOrFail($id);

        $reminders = $purchaseOrder->reminders()
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('purchase-orders.reminder-history', compact('purchaseOrder', 'reminders'));
    }

    /**
     * Manually send reminder for a PO.
     */
    public function send(Request $request, $id)
    {
        $purchaseOrder = PurchaseOrder::query()->with('supplier')->findOrFail($id);

        $daysPending = (int) Carbon::parse($purchaseOrder->created_at)->diffInDays(now());
        $isOverdue = $purchaseOrder->expected_delivery_date
            && Carbon::parse($purchaseOrder->expected_delivery_date)->isPast();

        POReminder::query()->create([
            'tenant_id' => tenant('id'),
            'purchase_order_id' => $purchaseOrder->id,
            'reminder_type' => 'in_app',
            'reminder_reason' => POReminder::REASON_DELIVERY,
            'message' => $this->generateReminderMessage($purchaseOrder, $daysPending, $isOverdue),
            'days_pending' => $daysPending,
            'is_sent' => true,
            'sent_at' => now(),
            'sent_to' => (string) auth()->id(),
            'notes' => 'Manually sent',
        ]);

        return back()->with('success', 'Reminder sent successfully!');
    }

    /**
     * Generate reminder message.
     */
    protected function generateReminderMessage(PurchaseOrder $po, int $daysPending, bool $isOverdue): string
    {
        $supplier = $po->supplier->name ?? 'Supplier';
        $status = ucfirst(str_replace('_', ' ', $po->status));

        if ($isOverdue) {
            $overdueDays = Carbon::parse($po->expected_delivery_date)->diffInDays(now());

            return "⚠️ OVERDUE: Purchase Order #{$po->po_number} from {$supplier} is {$overdueDays} days overdue. Expected delivery: {$po->expected_delivery_date}. Status: {$status}";
        }

        $expected = $po->expected_delivery_date
            ? Carbon::parse($po->expected_delivery_date)->format('Y-m-d')
            : 'Not set';

        return "📋 REMINDER: Purchase Order #{$po->po_number} from {$supplier} has been pending for {$daysPending} days. Expected delivery: {$expected}. Status: {$status}";
    }
}
