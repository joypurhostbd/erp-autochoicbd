<?php

declare(strict_types=1);

namespace App\Modules\Banking\Actions;

use App\Modules\Purchase\Models\PurchaseOrderPayment;
use App\Modules\Sales\Models\Payment;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class GetPaymentTransactionDetailAction extends Action
{
    /**
     * Resolve and return detailed transaction information.
     */
    public function run(string|int $id): array
    {
        $idStr = (string) $id;

        // 1. Check if composite ID (cust_X or supp_X)
        if (str_starts_with($idStr, 'cust_')) {
            $rawId = (int) substr($idStr, 5);

            return $this->resolveCustomerPayment($rawId);
        }

        if (str_starts_with($idStr, 'supp_')) {
            $rawId = (int) substr($idStr, 5);

            return $this->resolveSupplierPayment($rawId);
        }

        // 2. Check if payment_number format
        if (str_starts_with($idStr, 'PAY-')) {
            $payment = Payment::with(['salesOrder.customer', 'salesOrder.warehouse', 'salesOrder.items.product', 'bank', 'processedByUser'])->where('payment_number', $idStr)->first();
            if ($payment) {
                return $this->formatCustomerPaymentResult($payment);
            }
        }

        if (str_starts_with($idStr, 'POP-')) {
            $pop = PurchaseOrderPayment::with(['purchaseOrder.supplier', 'purchaseOrder.warehouse', 'purchaseOrder.items.product', 'processedByUser'])->where('payment_number', $idStr)->first();
            if ($pop) {
                return $this->formatSupplierPaymentResult($pop);
            }
        }

        // 3. Check numeric ID
        if (is_numeric($idStr)) {
            $payment = Payment::with(['salesOrder.customer', 'salesOrder.warehouse', 'salesOrder.items.product', 'bank', 'processedByUser'])->find($idStr);
            if ($payment) {
                return $this->formatCustomerPaymentResult($payment);
            }

            $pop = PurchaseOrderPayment::with(['purchaseOrder.supplier', 'purchaseOrder.warehouse', 'purchaseOrder.items.product', 'processedByUser'])->find($idStr);
            if ($pop) {
                return $this->formatSupplierPaymentResult($pop);
            }
        }

        throw new ModelNotFoundException("Payment transaction #{$id} not found.");
    }

    protected function resolveCustomerPayment(int $id): array
    {
        $payment = Payment::with(['salesOrder.customer', 'salesOrder.warehouse', 'salesOrder.items.product', 'bank', 'processedByUser'])
            ->findOrFail($id);

        return $this->formatCustomerPaymentResult($payment);
    }

    protected function resolveSupplierPayment(int $id): array
    {
        $pop = PurchaseOrderPayment::with(['purchaseOrder.supplier', 'purchaseOrder.warehouse', 'purchaseOrder.items.product', 'processedByUser'])
            ->findOrFail($id);

        return $this->formatSupplierPaymentResult($pop);
    }

    protected function formatCustomerPaymentResult(Payment $payment): array
    {
        $order = $payment->salesOrder;
        $customer = $order?->customer;

        return [
            'id' => 'cust_'.$payment->id,
            'raw_id' => $payment->id,
            'transaction_type' => 'customer',
            'direction' => 'inflow',
            'type_label' => 'Customer Payment (Received)',
            'payment' => $payment,
            'order' => $order,
            'party' => $customer,
            'party_type' => 'Customer',
            'party_name' => $customer?->name ?? 'Walk-in Customer',
            'party_phone' => $customer?->phone,
            'party_email' => $customer?->email,
            'party_address' => $customer?->address,
            'order_number' => $order?->order_number,
            'order_url' => $order ? route('sales-orders.show', $order->id) : null,
            'payment_number' => $payment->payment_number ?? 'PAY-'.$payment->id,
            'amount' => (float) $payment->amount,
            'payment_method' => $payment->payment_method,
            'status' => $payment->status ?? 'completed',
            'transaction_id' => $payment->transaction_id,
            'reference_number' => $payment->reference_number,
            'paid_at' => $payment->paid_at ?? $payment->created_at,
            'notes' => $payment->notes,
            'bank_name' => $payment->bank?->name,
            'warehouse_name' => $order?->warehouse?->name,
            'order_total' => (float) ($order?->total_amount ?? $payment->amount),
            'order_paid' => (float) ($order?->paid_amount ?? $payment->amount),
            'order_due' => (float) ($order?->due_amount ?? 0),
            'items' => $order?->items ?? collect(),
            'received_by' => $payment->processedByUser?->name ?? 'Admin',
            'purpose' => $order ? "Invoice Payment for Sales Order #{$order->order_number}" : ($payment->notes ?: 'General Customer Payment'),
            'settlement_adjustment' => (float) ($payment->settlement_adjustment ?? 0),
        ];
    }

    protected function formatSupplierPaymentResult(PurchaseOrderPayment $pop): array
    {
        $order = $pop->purchaseOrder;
        $supplier = $order?->supplier;

        return [
            'id' => 'supp_'.$pop->id,
            'raw_id' => $pop->id,
            'transaction_type' => 'supplier',
            'direction' => 'outflow',
            'type_label' => 'Supplier Payment (Paid)',
            'payment' => $pop,
            'order' => $order,
            'party' => $supplier,
            'party_type' => 'Supplier',
            'party_name' => $supplier?->name ?? $supplier?->company_name ?? 'Direct Supplier',
            'party_phone' => $supplier?->phone,
            'party_email' => $supplier?->email,
            'party_address' => $supplier?->address,
            'order_number' => $order?->order_number,
            'order_url' => $order ? route('purchase-orders.show', $order->id) : null,
            'payment_number' => $pop->payment_number ?? 'POP-'.$pop->id,
            'amount' => (float) $pop->amount,
            'payment_method' => $pop->payment_method,
            'status' => $pop->status ?? 'completed',
            'transaction_id' => $pop->transaction_id,
            'reference_number' => $pop->reference_number,
            'paid_at' => $pop->paid_at ?? $pop->created_at,
            'notes' => $pop->notes,
            'bank_name' => null,
            'warehouse_name' => $order?->warehouse?->name,
            'order_total' => (float) ($order?->total_amount ?? $pop->amount),
            'order_paid' => (float) ($order?->paid_amount ?? $pop->amount),
            'order_due' => (float) ($order?->due_amount ?? 0),
            'items' => $order?->items ?? collect(),
            'received_by' => $pop->processedByUser?->name ?? 'Admin',
            'purpose' => $order ? "Invoice Payment for Purchase Order #{$order->order_number}" : ($pop->notes ?: 'General Supplier Payment'),
        ];
    }
}
