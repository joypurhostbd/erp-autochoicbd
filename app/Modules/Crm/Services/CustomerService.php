<?php

namespace App\Modules\Crm\Services;

use App\Modules\Banking\Models\Bank;
use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Models\CustomerDueTransaction;
use App\Modules\Crm\Models\CustomerRefundPayout;
use App\Modules\Identity\Models\User;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesReturn;
use App\Modules\Sales\Models\SalesReturnRefund;
use App\Modules\Sales\Models\StoreCreditTransaction;
use App\Modules\Settings\Models\Setting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class CustomerService
{
    /**
     * Get loyalty points conversion rate (points per BDT).
     */
    public function getPointsEarnRate(): float
    {
        // When not configured, treat as 0 (disabled) to avoid unexpected points.
        return (float) Setting::getValue('loyalty_points_earn_rate', 0.0);
    }

    /**
     * Get loyalty points redemption rate (BDT per point).
     */
    public function getPointsRedeemRate(): float
    {
        // When not configured, treat as 0 (no monetary value) to avoid accidental discounts.
        return (float) Setting::getValue('loyalty_points_redeem_rate', 0.0);
    }

    /**
     * Calculate points earned from amount.
     */
    public function calculatePointsEarned(float|int|string $amount): float
    {
        $amount = (float) $amount;
        $rate = $this->getPointsEarnRate();
        if ($rate <= 0) {
            return 0.0;
        }

        return floor(($amount / 100) * $rate);
    }

    /**
     * Calculate amount from points (for redemption).
     */
    public function calculateAmountFromPoints(float|int|string $points): float
    {
        $points = (float) $points;
        $rate = $this->getPointsRedeemRate();

        return $points * $rate; // 1 point = 1 BDT by default
    }

    /**
     * Get customer total due amount (from completed, unpaid/partial orders only).
     */
    public function getCustomerDueAmount(Customer $customer): float
    {
        $ordersDue = (float) SalesOrder::where('customer_id', $customer->id)
            ->whereIn('status', [SalesOrder::STATUS_COMPLETED, SalesOrder::STATUS_PROCESSING, SalesOrder::STATUS_CONFIRMED])
            ->where('payment_status', '!=', 'paid')
            ->sum('due_amount');

        $directDue = (float) ($customer->due_balance ?? 0.0);

        return round($ordersDue + $directDue, 2);
    }

    /**
     * Get total refund amount owed to the customer (from refunded orders minus recorded payouts).
     * Refunded orders mean the customer gets this money back; payouts reduce what we still owe.
     */
    public function getCustomerRefundOwedAmount(Customer $customer): float
    {
        $refundedOrders = SalesOrder::where('customer_id', $customer->id)
            ->where('status', SalesOrder::STATUS_REFUNDED)
            ->get();

        $refundFromOrders = 0.0;
        foreach ($refundedOrders as $order) {
            // Only customer's actually paid money can be owed back as a refund
            $orderPaid = (float) ($order->paid_amount ?? 0.0);
            if ($orderPaid <= 0.0) {
                continue;
            }

            $orderRefundablePaid = min((float) $order->total_amount, $orderPaid);

            // Subtract refunds already paid out or credited for this order
            $alreadySettled = 0.0;
            if (Schema::hasTable('sales_return_refunds')) {
                $alreadySettled = (float) SalesReturnRefund::whereHas('salesReturn', function ($q) use ($order) {
                    $q->where('sales_order_id', $order->id);
                })
                    ->whereIn('payment_method', [
                        SalesReturnRefund::METHOD_CASH,
                        SalesReturnRefund::METHOD_BANK,
                        SalesReturnRefund::METHOD_MOBILE_WALLET,
                        SalesReturnRefund::METHOD_STORE_CREDIT,
                    ])
                    ->where('status', SalesReturnRefund::STATUS_COMPLETED)
                    ->sum('amount');
            }

            $refundFromOrders += max(0.0, $orderRefundablePaid - $alreadySettled);
        }

        $payoutsTotal = 0.0;
        if (Schema::hasTable('customer_refund_payouts')) {
            $payoutsTotal = (float) CustomerRefundPayout::where('customer_id', $customer->id)->sum('amount');
        }

        return max(0.0, round($refundFromOrders - $payoutsTotal, 2));
    }

    /**
     * Get customer wallet balance (store credit + refund owed - due amount).
     */
    public function getCustomerWalletBalance(Customer $customer): float
    {
        $storeCredit = (float) $customer->store_credit_balance;
        $refundOwed = $this->getCustomerRefundOwedAmount($customer);
        $dueAmount = $this->getCustomerDueAmount($customer);

        return $storeCredit + $refundOwed - $dueAmount;
    }

    /**
     * Get customer wallet summary.
     * Includes refund owed: money the customer will receive from refunded orders.
     */
    public function getCustomerWalletSummary(Customer $customer): array
    {
        $storeCredit = (float) $customer->store_credit_balance;
        $refundOwed = $this->getCustomerRefundOwedAmount($customer);
        $ordersDue = (float) SalesOrder::where('customer_id', $customer->id)
            ->whereIn('status', [SalesOrder::STATUS_COMPLETED, SalesOrder::STATUS_PROCESSING, SalesOrder::STATUS_CONFIRMED])
            ->where('payment_status', '!=', 'paid')
            ->sum('due_amount');
        $directDue = (float) ($customer->due_balance ?? 0.0);
        $dueAmount = round($ordersDue + $directDue, 2);
        $walletBalance = $storeCredit + $refundOwed - $dueAmount;
        $pointsValue = $this->calculateAmountFromPoints((float) $customer->loyalty_points);
        $spendableBalance = max(0.0, $storeCredit + $refundOwed) + $pointsValue;

        return [
            'store_credit_balance' => $storeCredit,
            'refund_owed' => $refundOwed,
            'invoice_due' => round($ordersDue, 2),
            'opening_due' => round($directDue, 2),
            'total_due' => $dueAmount,
            'wallet_balance' => $walletBalance,
            'loyalty_points' => (float) $customer->loyalty_points,
            'points_value' => $pointsValue,
            'total_available' => $spendableBalance,
            'net_balance' => $walletBalance,
        ];
    }

    /**
     * Get comprehensive financial and cash flow intelligence summary for a customer.
     */
    public function getCustomerFinancialSummary(Customer $customer): array
    {
        // 1. Invoiced Orders
        $completedOrders = SalesOrder::where('customer_id', $customer->id)
            ->where('status', SalesOrder::STATUS_COMPLETED)
            ->get();

        $totalInvoiced = (float) $completedOrders->sum('total_amount');
        $totalOrdersCount = $completedOrders->count();

        // 2. Cash / Direct Payments Inflow
        $orderIds = $completedOrders->pluck('id');
        $orderPayments = 0.0;
        if ($orderIds->isNotEmpty()) {
            if (Schema::hasTable('payments')) {
                $orderPayments = (float) Payment::whereIn('sales_order_id', $orderIds)
                    ->where('status', 'completed')
                    ->sum('amount');
            }
            $sumPaid = (float) $completedOrders->sum('paid_amount');
            $orderPayments = max($orderPayments, $sumPaid);
        }

        $directDuePayments = 0.0;
        if (Schema::hasTable('customer_due_transactions')) {
            $directDuePayments = (float) CustomerDueTransaction::where('customer_id', $customer->id)
                ->whereIn('type', [CustomerDueTransaction::TYPE_PAYMENT, 'credit', 'payment'])
                ->sum('amount');
        }

        $totalInflow = round($orderPayments + $directDuePayments, 2);

        // 3. Returns & Adjustments
        $returnsCount = 0;
        $returnsAmount = 0.0;
        if (Schema::hasTable('sales_returns')) {
            $returns = SalesReturn::where('customer_id', $customer->id)
                ->whereIn('status', ['completed', 'refunded', 'approved', 'inspected', 'received'])
                ->get();
            $returnsCount = $returns->count();
            $returnsAmount = (float) $returns->sum('net_return_amount');
        }

        // 4. Cash / Bank Outflow to Customer (Refunds Paid)
        $totalOutflow = 0.0;
        if (Schema::hasTable('sales_return_refunds')) {
            $totalOutflow += (float) SalesReturnRefund::whereHas('salesReturn', function ($q) use ($customer) {
                $q->where('customer_id', $customer->id);
            })->where('status', 'completed')
                ->whereNotIn('payment_method', ['adjust_due', 'store_credit', 'exchange'])
                ->sum('amount');
        }
        if (Schema::hasTable('customer_refund_payouts')) {
            $totalOutflow += (float) CustomerRefundPayout::where('customer_id', $customer->id)->sum('amount');
        }

        // 5. Net Cash Retained & Net Revenue
        $netCashFlow = max(0.0, round($totalInflow - $totalOutflow, 2));
        $netRevenue = max(0.0, round($totalInvoiced - $returnsAmount, 2));

        // 6. Outstanding Receivables / Due
        $ordersDue = (float) $completedOrders->where('payment_status', '!=', 'paid')->sum('due_amount');
        $directDue = (float) ($customer->due_balance ?? 0.0);
        $totalDue = round($ordersDue + $directDue, 2);

        // 7. Store Credit & Loyalty
        $storeCredit = (float) $customer->store_credit_balance;
        $loyaltyPoints = (float) $customer->loyalty_points;
        $pointsValue = $this->calculateAmountFromPoints($loyaltyPoints);
        $spendableBalance = round(max(0.0, $storeCredit) + $pointsValue, 2);

        return [
            'total_invoiced' => round($totalInvoiced, 2),
            'total_orders' => $totalOrdersCount,
            'total_inflow' => round($totalInflow, 2),
            'returns_count' => $returnsCount,
            'total_returns' => round($returnsAmount, 2),
            'total_outflow' => round($totalOutflow, 2),
            'net_cash_flow' => round($netCashFlow, 2),
            'net_revenue' => round($netRevenue, 2),
            'orders_due' => round($ordersDue, 2),
            'direct_due' => round($directDue, 2),
            'total_due' => round($totalDue, 2),
            'store_credit_balance' => round($storeCredit, 2),
            'loyalty_points' => $loyaltyPoints,
            'points_value' => round($pointsValue, 2),
            'spendable_balance' => $spendableBalance,
        ];
    }

    /**
     * Synchronize customer cached metrics with actual transactional data.
     */
    public function syncCustomerTotals(Customer $customer): Customer
    {
        $financial = $this->getCustomerFinancialSummary($customer);

        $customer->update([
            'total_spent' => $financial['total_invoiced'],
            'total_orders' => $financial['total_orders'],
        ]);

        return $customer->fresh();
    }

    /**
     * Convert loyalty points to store credit.
     */
    public function convertPointsToCredit(Customer $customer, float|int|string $points): float
    {
        $points = (float) $points;
        if ($customer->loyalty_points < $points) {
            throw new \Exception('Insufficient loyalty points.');
        }

        $amount = $this->calculateAmountFromPoints($points);

        // Deduct points
        $customer->decrement('loyalty_points', $points);

        // Add to store credit
        $customer->addStoreCredit(
            $amount,
            StoreCreditTransaction::TYPE_CREDIT,
            null,
            null,
            "Converted {$points} loyalty points to store credit"
        );

        return $amount;
    }

    /**
     * Validate points redemption for order.
     */
    public function validatePointsRedemption(Customer $customer, float|int|string $points, float|int|string $orderTotal): array
    {
        $points = (float) $points;
        $orderTotal = (float) $orderTotal;
        $errors = [];

        if ($customer->loyalty_points < $points) {
            $errors[] = "Insufficient loyalty points. Available: {$customer->loyalty_points}, Requested: {$points}";
        }

        $pointsValue = $this->calculateAmountFromPoints($points);

        if ($pointsValue > $orderTotal) {
            $errors[] = "Points value ({$pointsValue}) cannot exceed order total ({$orderTotal})";
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'points_value' => $pointsValue,
            'remaining_after_points' => max(0, $orderTotal - $pointsValue),
        ];
    }

    /**
     * Get all payment transactions (Money IN & Money OUT) for a customer across order payments, due transactions, and refund payouts.
     */
    public function getCustomerPaymentTransactions(Customer $customer): Collection
    {
        $paymentTransactions = collect();

        // 1. Order Payments from Payments table AND Completed Orders with paid_amount
        $completedOrders = SalesOrder::where('customer_id', $customer->id)
            ->where('status', 'completed')
            ->get();
        $coveredOrderIds = [];

        if (Schema::hasTable('payments')) {
            $allOrderIds = SalesOrder::where('customer_id', $customer->id)->pluck('id');
            if ($allOrderIds->isNotEmpty()) {
                $orderPayments = Payment::whereIn('sales_order_id', $allOrderIds)
                    ->with(['salesOrder', 'bank'])
                    ->get();

                foreach ($orderPayments as $p) {
                    $coveredOrderIds[] = $p->sales_order_id;
                    $method = $p->payment_method ?? 'cash';
                    $methodLabel = '';

                    if ($p->bank) {
                        $methodLabel = 'Bank ('.$p->bank->name.')';
                    } elseif (preg_match('/^bank_(\d+)$/', $method, $m)) {
                        $bank = Bank::find((int) $m[1]);
                        $methodLabel = $bank ? 'Bank ('.$bank->name.')' : 'Bank';
                    } else {
                        $methodLabel = ucfirst(str_replace('_', ' ', $method));
                    }

                    $paymentTransactions->push((object) [
                        'id' => 'OP-'.$p->id,
                        'raw_id' => $p->id,
                        'date' => $p->paid_at ?? $p->created_at,
                        'direction' => 'in',
                        'type' => 'Order Payment',
                        'reference' => $p->salesOrder ? $p->salesOrder->order_number : ($p->payment_number ?? 'PAY-'.$p->id),
                        'payment_method' => $method,
                        'payment_method_label' => $methodLabel,
                        'amount' => (float) $p->amount,
                        'status' => $p->status ?? 'completed',
                        'note' => $p->notes ?: ($p->reference_number ? 'Ref: '.$p->reference_number : 'Order payment'),
                        'creator' => $p->processed_by ? (User::find($p->processed_by)?->name ?? 'User #'.$p->processed_by) : 'System',
                        'receipt_url' => route('payments.receipt', $p->id),
                    ]);
                }
            }
        }

        // Include completed orders with paid_amount > 0 that did not create a separate row in payments table
        foreach ($completedOrders as $order) {
            if (! in_array($order->id, $coveredOrderIds) && (float) $order->paid_amount > 0) {
                $paymentTransactions->push((object) [
                    'id' => 'ORD-PAY-'.$order->id,
                    'raw_id' => $order->id,
                    'date' => $order->order_date ?? $order->created_at,
                    'direction' => 'in',
                    'type' => 'Order Payment',
                    'reference' => $order->order_number,
                    'payment_method' => 'cash',
                    'payment_method_label' => 'Cash (POS)',
                    'amount' => (float) $order->paid_amount,
                    'status' => 'completed',
                    'note' => 'POS / Retail order payment',
                    'creator' => $order->salesperson->name ?? $order->creator->name ?? 'System',
                    'receipt_url' => route('sales-orders.show', $order->id),
                ]);
            }
        }

        // 2. Customer Due Transactions (due payments & due added)
        if (Schema::hasTable('customer_due_transactions')) {
            $dueTxs = CustomerDueTransaction::where('customer_id', $customer->id)
                ->with('creator')
                ->get();

            foreach ($dueTxs as $dt) {
                $isPayment = ($dt->type === CustomerDueTransaction::TYPE_PAYMENT || in_array($dt->type, ['payment', 'credit']));
                $method = $dt->payment_method ?? 'cash';
                $methodLabel = '';

                if (preg_match('/^bank_(\d+)$/', $method, $m)) {
                    $bank = Bank::find((int) $m[1]);
                    $methodLabel = $bank ? 'Bank ('.$bank->name.')' : 'Bank';
                } else {
                    $methodLabel = ucfirst(str_replace('_', ' ', $method));
                }

                $paymentTransactions->push((object) [
                    'id' => 'DT-'.$dt->id,
                    'raw_id' => $dt->id,
                    'date' => $dt->created_at,
                    'direction' => $isPayment ? 'in' : 'adjustment',
                    'type' => $isPayment ? 'Due Payment' : 'Due Added (Opening)',
                    'reference' => ($isPayment ? 'DUE-PAY-' : 'DUE-ADD-').$dt->id,
                    'payment_method' => $method,
                    'payment_method_label' => $methodLabel,
                    'amount' => (float) $dt->amount,
                    'status' => 'completed',
                    'note' => $dt->note ?: ($isPayment ? 'Customer due payment' : 'Opening balance'),
                    'creator' => $dt->creator->name ?? 'System',
                    'receipt_url' => route('customers.due-receipt', ['customer' => $customer->id, 'id' => $dt->id]),
                ]);
            }
        }

        // 3. Sales Return Refunds & Sales Returns
        if (Schema::hasTable('sales_returns')) {
            $salesReturns = SalesReturn::where('customer_id', $customer->id)
                ->with(['refunds.bank', 'refunds.processedByUser', 'createdByUser', 'refundedByUser'])
                ->get();

            foreach ($salesReturns as $ret) {
                if ($ret->refunds->isNotEmpty()) {
                    foreach ($ret->refunds as $rf) {
                        $method = $rf->payment_method ?? 'cash';
                        $methodLabel = '';

                        if ($rf->bank) {
                            $methodLabel = 'Bank ('.$rf->bank->name.')';
                        } elseif (preg_match('/^bank_(\d+)$/', $method, $m)) {
                            $bank = Bank::find((int) $m[1]);
                            $methodLabel = $bank ? 'Bank ('.$bank->name.')' : 'Bank';
                        } else {
                            $methodLabel = ucfirst(str_replace('_', ' ', $method));
                        }

                        $isNonCash = in_array($method, ['adjust_due', 'store_credit']);
                        $direction = $isNonCash ? ($method === 'store_credit' ? 'credit' : 'adjustment') : 'out';
                        $typeName = $method === 'adjust_due' ? 'Due Adjustment' : ($method === 'store_credit' ? 'Store Credit Granted' : 'Return Refund (Cash/Bank)');

                        $paymentTransactions->push((object) [
                            'id' => 'SRF-'.$rf->id,
                            'date' => $rf->processed_at ?? $rf->created_at,
                            'direction' => $direction,
                            'type' => $typeName,
                            'reference' => $ret->return_number ?: ('RET-'.$ret->id),
                            'payment_method' => $method,
                            'payment_method_label' => $methodLabel,
                            'amount' => (float) $rf->amount,
                            'status' => $rf->status ?? 'completed',
                            'note' => $rf->reference_no ? ('Ref: '.$rf->reference_no) : ($ret->reason_summary ?: 'Sales return refund'),
                            'creator' => $rf->processedByUser->name ?? $ret->refundedByUser->name ?? $ret->createdByUser->name ?? 'System',
                        ]);
                    }
                } elseif (in_array($ret->status, ['completed', 'refunded']) && (float) $ret->net_return_amount > 0) {
                    $paymentTransactions->push((object) [
                        'id' => 'RET-'.$ret->id,
                        'date' => $ret->refunded_at ?? $ret->created_at,
                        'direction' => 'out',
                        'type' => 'Return Refund (Cash)',
                        'reference' => $ret->return_number ?: ('RET-'.$ret->id),
                        'payment_method' => 'cash',
                        'payment_method_label' => 'Cash',
                        'amount' => (float) $ret->net_return_amount,
                        'status' => 'completed',
                        'note' => $ret->reason_summary ?: 'Sales return refund',
                        'creator' => $ret->refundedByUser->name ?? $ret->createdByUser->name ?? 'System',
                    ]);
                }
            }
        }

        // 4. Customer Refund Payouts
        if (Schema::hasTable('customer_refund_payouts')) {
            $refundPayouts = CustomerRefundPayout::where('customer_id', $customer->id)
                ->with('creator')
                ->get();

            foreach ($refundPayouts as $rp) {
                $method = $rp->payment_method ?? 'cash';
                $methodLabel = '';

                if (preg_match('/^bank_(\d+)$/', $method, $m)) {
                    $bank = Bank::find((int) $m[1]);
                    $methodLabel = $bank ? 'Bank ('.$bank->name.')' : 'Bank';
                } else {
                    $methodLabel = ucfirst(str_replace('_', ' ', $method));
                }

                $paymentTransactions->push((object) [
                    'id' => 'RP-'.$rp->id,
                    'date' => $rp->created_at,
                    'direction' => 'out',
                    'type' => 'Refund Payout',
                    'reference' => 'REFUND-'.$rp->id,
                    'payment_method' => $method,
                    'payment_method_label' => $methodLabel,
                    'amount' => (float) $rp->amount,
                    'status' => 'completed',
                    'note' => $rp->notes ?: 'Customer wallet/credit refund payout',
                    'creator' => $rp->creator->name ?? 'System',
                ]);
            }
        }

        return $paymentTransactions->sortByDesc('date')->values();
    }

    /**
     * Get all due collection Money Receipts for a customer (both batched invoice due payments and opening due payments).
     */
    public function getCustomerMoneyReceipts(Customer $customer): Collection
    {
        $receipts = collect();

        // 1. Grouped invoice due payments from payments table
        if (Schema::hasTable('payments')) {
            $duePayments = Payment::with('salesOrder')
                ->whereHas('salesOrder', fn ($q) => $q->where('customer_id', $customer->id))
                ->where(function ($q) {
                    $q->where('reference_number', 'LIKE', 'DUE-PAY-%')
                        ->orWhere('transaction_id', 'LIKE', 'MR-%');
                })
                ->orderBy('paid_at', 'desc')
                ->orderBy('id', 'desc')
                ->get();

            $grouped = $duePayments->groupBy(function ($p) {
                if ($p->transaction_id && str_starts_with($p->transaction_id, 'MR-')) {
                    return $p->transaction_id;
                }
                if (preg_match('/DUE-PAY-\d+-(\d+)/', (string) $p->reference_number, $m)) {
                    return 'BATCH-'.$m[1];
                }

                return 'PAY-'.$p->id;
            });

            foreach ($grouped as $key => $items) {
                $first = $items->first();
                $totalAmount = (float) $items->sum('amount');
                $settlementAdjustment = (float) $items->sum('settlement_adjustment');
                $method = $first->payment_method ?? 'cash';
                $methodLabel = ucfirst(str_replace('_', ' ', $method));

                $batchParam = null;
                $receiptNoParam = null;
                if (str_starts_with($key, 'MR-')) {
                    $receiptNoParam = $key;
                    $displayNumber = $key;
                } elseif (str_starts_with($key, 'BATCH-')) {
                    $batchParam = substr($key, 6);
                    $displayNumber = 'MR-'.date('Ymd', strtotime($first->created_at)).'-'.$batchParam;
                } else {
                    $displayNumber = 'MR-'.date('Ymd', strtotime($first->created_at)).'-'.$first->id;
                    $batchParam = $first->id;
                }

                $settledOrders = $items->map(function ($p) {
                    return $p->salesOrder ? $p->salesOrder->order_number : ('Order #'.$p->sales_order_id);
                })->unique()->filter()->values()->all();

                $urlParams = ['customer' => $customer->id];
                if ($receiptNoParam) {
                    $urlParams['receipt_no'] = $receiptNoParam;
                } elseif ($batchParam) {
                    $urlParams['batch'] = $batchParam;
                }
                $urlParams['amount'] = $totalAmount;
                if ($settlementAdjustment > 0) {
                    $urlParams['settlement_adjustment'] = $settlementAdjustment;
                }

                $receipts->push((object) [
                    'id' => $key,
                    'receipt_number' => $displayNumber,
                    'date' => $first->paid_at ?? $first->created_at,
                    'amount' => $totalAmount,
                    'settlement_adjustment' => $settlementAdjustment,
                    'total_settled' => round($totalAmount + $settlementAdjustment, 2),
                    'payment_method' => $method,
                    'payment_method_label' => $methodLabel,
                    'type' => 'Invoice Due Collection',
                    'settled_orders' => $settledOrders,
                    'count' => $items->count(),
                    'receipt_url' => route('customers.due-receipt', $urlParams),
                ]);
            }
        }

        // 2. Opening Due Payments from customer_due_transactions
        if (Schema::hasTable('customer_due_transactions')) {
            $dueTxs = CustomerDueTransaction::where('customer_id', $customer->id)
                ->where(function ($q) {
                    $q->where('type', CustomerDueTransaction::TYPE_PAYMENT)
                        ->orWhereIn('type', ['payment', 'credit']);
                })
                ->orderBy('created_at', 'desc')
                ->get();

            foreach ($dueTxs as $dt) {
                $method = $dt->payment_method ?? 'cash';
                $methodLabel = ucfirst(str_replace('_', ' ', $method));
                $receiptNumber = 'MR-'.$dt->created_at->format('Ymd').'-'.$dt->id;

                $receipts->push((object) [
                    'id' => 'DT-'.$dt->id,
                    'receipt_number' => $receiptNumber,
                    'date' => $dt->created_at,
                    'amount' => (float) $dt->amount,
                    'settlement_adjustment' => 0.0,
                    'total_settled' => (float) $dt->amount,
                    'payment_method' => $method,
                    'payment_method_label' => $methodLabel,
                    'type' => 'Opening Due Payment',
                    'settled_orders' => ['Opening Balance'],
                    'count' => 1,
                    'receipt_url' => route('customers.due-receipt', ['customer' => $customer->id, 'id' => $dt->id]),
                ]);
            }
        }

        return $receipts->sortByDesc('date')->values();
    }
}
