<?php

namespace App\Modules\Sales\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Banking\Models\Bank;
use App\Modules\Sales\Models\EmiInstallment;
use App\Modules\Sales\Models\EmiPlan;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Services\SalesAccountingService;
use App\Modules\Settings\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class EmiController extends Controller
{
    /**
     * List active EMI orders (remaining balance > 0) and upcoming dues.
     */
    public function index(Request $request)
    {
        $query = SalesOrder::query()->with(['customer', 'emiPlan', 'emiInstallments' => function ($q) {
            $q->orderBy('installment_number');
        }])
            ->where('payment_type', SalesOrder::PAYMENT_TYPE_EMI)
            ->where('status', SalesOrder::STATUS_COMPLETED)
            ->whereNotNull('emi_remaining_balance')
            ->where('emi_remaining_balance', '>', 0);

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        if ($request->filled('emi_plan_id')) {
            $query->where('emi_plan_id', $request->emi_plan_id);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        $totalRemaining = (clone $query)->sum('emi_remaining_balance');
        $orders = $query->orderBy('emi_next_due_date')->paginate(20)->withQueryString();
        $banks = Bank::query()->where('is_active', true)->orderBy('name')->get();
        $plans = EmiPlan::query()->where('is_active', true)->orderBy('months')->get();

        return view('emi.index', compact('orders', 'banks', 'plans', 'totalRemaining'));
    }

    /**
     * Pay a specific EMI installment (supports full and partial payments).
     */
    public function payInstallment(Request $request, $orderId, $installmentId)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => [
                'required',
                function ($attribute, $value, $fail) {
                    $allowed = [
                        Payment::METHOD_CASH,
                        Payment::METHOD_CARD,
                        Payment::METHOD_BKASH,
                        Payment::METHOD_NAGAD,
                        Payment::METHOD_ROCKET,
                        Payment::METHOD_SSLCOMMERZ,
                        Payment::METHOD_BANK,
                    ];
                    if (in_array($value, $allowed, true)) {
                        return;
                    }
                    if (preg_match('/^bank_(\d+)$/', $value, $m)) {
                        if (Bank::query()->where('id', (int) $m[1])->where('is_active', true)->exists()) {
                            return;
                        }
                    }
                    $fail('Invalid payment method.');
                },
            ],
            'bank_id' => 'nullable|exists:banks,id',
            'reference_number' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:500',
        ]);

        $salesOrder = SalesOrder::query()->with('emiInstallments')->findOrFail($orderId);
        if ($salesOrder->payment_type !== SalesOrder::PAYMENT_TYPE_EMI) {
            return response()->json(['success' => false, 'message' => 'Order is not an EMI order.'], 400);
        }

        $installment = EmiInstallment::query()->where('sales_order_id', $orderId)
            ->where('id', $installmentId)
            ->firstOrFail();

        if ($installment->status === EmiInstallment::STATUS_PAID) {
            return response()->json(['success' => false, 'message' => 'This installment is already fully paid.'], 400);
        }

        $amount = round((float) $validated['amount'], 2);
        $maxAmount = $installment->remainingAmount();
        if ($amount > ($maxAmount + 0.005)) {
            return response()->json([
                'success' => false,
                'message' => 'Amount cannot exceed remaining installment due ('.number_format($maxAmount, 2).' '.Setting::getValue('currency', 'BDT').').',
            ], 400);
        }

        $paymentMethod = $validated['payment_method'];
        $bankId = null;
        if (preg_match('/^bank_(\d+)$/', $paymentMethod, $m)) {
            $paymentMethod = Payment::METHOD_BANK;
            $bankId = (int) $m[1];
        } else {
            $bankId = $validated['bank_id'] ?? null;
        }

        try {
            return app('db')->transaction(function () use ($salesOrder, $installment, $bankId, $paymentMethod, $amount, $validated) {
                $payment = Payment::query()->create([
                    'tenant_id' => tenant('id'),
                    'sales_order_id' => $salesOrder->id,
                    'emi_installment_id' => $installment->id,
                    'bank_id' => $bankId,
                    'payment_method' => $paymentMethod,
                    'amount' => $amount,
                    'status' => Payment::STATUS_COMPLETED,
                    'reference_number' => $validated['reference_number'] ?? null,
                    'notes' => $validated['notes'] ?? ('EMI #'.$installment->installment_number.' – '.$salesOrder->order_number),
                    'paid_at' => now(),
                    'processed_by' => auth()->id(),
                ]);

                $newPaidAmount = round((float) $installment->paid_amount + $amount, 2);
                $isFullPayment = round((float) $installment->amount + (float) $installment->late_fee - $newPaidAmount, 2) <= 0.005;

                $installment->update([
                    'paid_amount' => $newPaidAmount,
                    'status' => $isFullPayment ? EmiInstallment::STATUS_PAID : EmiInstallment::STATUS_PARTIALLY_PAID,
                    'paid_at' => $isFullPayment ? now() : ($installment->paid_at ?? now()),
                    'payment_id' => $payment->id,
                ]);

                $salesOrder->increment('paid_amount', $amount);
                $newRemaining = max(0.0, round((float) $salesOrder->emi_remaining_balance - $amount, 2));
                $salesOrder->emi_remaining_balance = $newRemaining;

                $nextDue = EmiInstallment::query()->where('sales_order_id', $salesOrder->id)
                    ->whereIn('status', [EmiInstallment::STATUS_PENDING, EmiInstallment::STATUS_OVERDUE, EmiInstallment::STATUS_PARTIALLY_PAID])
                    ->orderBy('due_date')
                    ->first();
                $salesOrder->emi_next_due_date = $nextDue ? $nextDue->due_date : null;
                $salesOrder->saveQuietly();
                $salesOrder->calculateTotals();

                // Post balanced double-entry voucher in General Ledger & sync CRM
                try {
                    app(SalesAccountingService::class)->postEmiInstallmentPayment($installment, $payment);
                } catch (\Throwable $e) {
                    Log::error('Failed to post EMI payment voucher to ledger', [
                        'installment_id' => $installment->id,
                        'payment_id' => $payment->id,
                        'error' => $e->getMessage(),
                    ]);
                }

                return response()->json([
                    'success' => true,
                    'message' => $isFullPayment ? 'Installment marked as fully paid.' : 'Partial installment payment recorded.',
                    'data' => [
                        'order' => $salesOrder->fresh(['emiPlan', 'emiInstallments']),
                        'installment' => $installment->fresh(),
                        'payment' => $payment,
                        'receipt_url' => route('emi.print-receipt', $installment->id),
                    ],
                ]);
            });
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to record payment: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Print money receipt / acknowledgment for an EMI installment.
     */
    public function printReceipt(Request $request, $installmentId)
    {
        $installment = EmiInstallment::query()
            ->with(['salesOrder.customer', 'salesOrder.emiPlan', 'payment.bank'])
            ->findOrFail($installmentId);

        $salesOrder = $installment->salesOrder;
        $currency = Setting::getValue('currency', 'BDT');

        return view('emi.receipt', compact('installment', 'salesOrder', 'currency'));
    }

    /**
     * Reports: active, overdue, completed, profit.
     */
    public function reportActive(Request $request)
    {
        $query = SalesOrder::query()->with(['customer', 'emiPlan'])
            ->where('payment_type', SalesOrder::PAYMENT_TYPE_EMI)
            ->where('status', SalesOrder::STATUS_COMPLETED)
            ->where('emi_remaining_balance', '>', 0);
        $totalRemaining = (clone $query)->sum('emi_remaining_balance');
        $orders = $query->orderBy('emi_next_due_date')->paginate(30);

        return view('emi.reports.active', compact('orders', 'totalRemaining'));
    }

    public function reportOverdue(Request $request)
    {
        $installments = EmiInstallment::query()
            ->with(['salesOrder.customer', 'salesOrder.emiPlan'])
            ->whereHas('salesOrder', function ($q) {
                $q->where('status', SalesOrder::STATUS_COMPLETED);
            })
            ->whereIn('status', [EmiInstallment::STATUS_PENDING, EmiInstallment::STATUS_OVERDUE, EmiInstallment::STATUS_PARTIALLY_PAID])
            ->where('due_date', '<', now()->toDateString())
            ->orderBy('due_date')
            ->paginate(30);

        $banks = Bank::query()->where('is_active', true)->orderBy('name')->get();

        return view('emi.reports.overdue', compact('installments', 'banks'));
    }

    public function reportCompleted(Request $request)
    {
        $query = SalesOrder::query()->with(['customer', 'emiPlan'])
            ->where('payment_type', SalesOrder::PAYMENT_TYPE_EMI)
            ->where('status', SalesOrder::STATUS_COMPLETED)
            ->where(function ($q) {
                $q->whereNull('emi_remaining_balance')->orWhere('emi_remaining_balance', '<=', 0);
            });
        $totalCollected = (clone $query)->sum('paid_amount');
        $orders = $query->orderByDesc('updated_at')->paginate(30);

        return view('emi.reports.completed', compact('orders', 'totalCollected'));
    }

    public function reportProfit(Request $request)
    {
        $orders = SalesOrder::query()->with(['customer', 'emiPlan', 'emiInstallments'])
            ->where('payment_type', SalesOrder::PAYMENT_TYPE_EMI)
            ->where('status', SalesOrder::STATUS_COMPLETED)
            ->get();

        $totalPrincipal = 0.0;
        $totalCollected = 0.0;
        $totalInterest = 0.0;

        foreach ($orders as $order) {
            $principal = max(0.0, (float) $order->total_amount - (float) $order->down_payment);
            $totalPrincipal += $principal;
            $totalCollected += (float) $order->paid_amount;

            $totalInstallmentAmount = (float) $order->emiInstallments->sum('amount');
            $interest = max(0.0, round($totalInstallmentAmount - $principal, 2));
            $order->calculated_interest = $interest;
            $totalInterest += $interest;
        }

        return view('emi.reports.profit', compact('orders', 'totalPrincipal', 'totalCollected', 'totalInterest'));
    }
}
