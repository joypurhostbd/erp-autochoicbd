<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Actions;

use App\Modules\Accounting\Models\Voucher;
use App\Modules\Banking\Contracts\BankingRepositoryInterface;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Product\Models\ProductSerial;
use App\Modules\Purchase\Contracts\PurchaseRepositoryInterface;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Models\PurchaseOrderReturnItem;
use App\Modules\Settings\Models\Setting;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class GetPurchaseOrderAction extends Action
{
    public function __construct(
        protected PurchaseRepositoryInterface $purchaseRepository,
        protected BankingRepositoryInterface $bankingRepository,
    ) {}

    public function run(PurchaseOrder $po): PurchaseOrder
    {
        return $po->loadMissing([
            'supplier',
            'items.product',
            'items.variant',
            'payments.bank',
            'payments.processedByUser',
            'warehouse',
            'returns.items.product',
            'returns.refund.bank',
            'refunds',
            'creator',
            'approver',
        ]);
    }

    public function htmlResponse($po = null): View
    {
        /** @var PurchaseOrder $purchaseOrder */
        $purchaseOrder = $po;
        $banks = $this->bankingRepository->listBanks(activeOnly: true);

        $poItemIds = $purchaseOrder->items->pluck('id')->all();
        $returnedPerItem = ! empty($poItemIds)
            ? PurchaseOrderReturnItem::whereIn('purchase_order_item_id', $poItemIds)
                ->selectRaw('purchase_order_item_id, SUM(quantity) as returned')
                ->groupBy('purchase_order_item_id')
                ->pluck('returned', 'purchase_order_item_id')
                ->all()
            : [];

        $storeCurrency = Setting::getValue('currency', 'BDT');

        $poBatches = Batch::query()
            ->where('reference_type', PurchaseOrder::class)
            ->where('reference_id', $purchaseOrder->id)
            ->orderByDesc('id')
            ->get()
            ->groupBy('product_id');

        $allPoBatchIds = $poBatches->flatten()->pluck('id')->filter()->all();
        $poSerialsByBatch = ! empty($allPoBatchIds)
            ? ProductSerial::whereIn('batch_id', $allPoBatchIds)
                ->select(['id', 'batch_id', 'product_id', 'serial_number'])
                ->get()
                ->groupBy('batch_id')
            : collect();

        // Preload which products have serial tracking without N+1 queries in Blade loop
        $productIds = $purchaseOrder->items->pluck('product_id')->filter()->unique()->all();
        $productsWithSerials = ! empty($productIds)
            ? ProductSerial::whereIn('product_id', $productIds)
                ->distinct()
                ->pluck('product_id')
                ->flip()
                ->all()
            : [];

        // Linked accounting vouchers (Inbound stock journal, return journals, payment and refund vouchers)
        $returnNumbers = $purchaseOrder->returns->pluck('return_number')->filter()->all();
        $refundNumbers = $purchaseOrder->refunds->pluck('refund_number')->filter()->all();
        $paymentNumbers = $purchaseOrder->payments->pluck('payment_number')->filter()->all();
        $allRefs = array_values(array_unique(array_filter(array_merge(
            [$purchaseOrder->po_number],
            $returnNumbers,
            $refundNumbers,
            $paymentNumbers
        ))));

        $linkedVouchers = Voucher::with('entries.ledgerAccount')
            ->whereIn('reference_number', $allRefs)
            ->orderByDesc('id')
            ->get();

        // Safe in-memory financial calculation (Zero database mutations on GET request)
        $subtotal = (float) $purchaseOrder->items->sum('subtotal');
        $itemTaxAmount = (float) $purchaseOrder->items->sum('tax_amount');
        $itemDiscountAmount = (float) $purchaseOrder->items->sum('discount_amount');

        $netBeforeOrderDiscount = max(0, $subtotal - $itemDiscountAmount);
        $orderDiscountAmount = 0.0;
        if ($purchaseOrder->discount_type === 'percentage') {
            $rate = (float) (($purchaseOrder->discount_rate ?? 0) > 0 ? $purchaseOrder->discount_rate : $purchaseOrder->discount_amount);
            $orderDiscountAmount = round(($netBeforeOrderDiscount * min(100, max(0, $rate))) / 100, 2);
        } elseif ($purchaseOrder->discount_type === 'flat' && (float) ($purchaseOrder->discount_amount ?? 0) > 0) {
            $orderDiscountAmount = min($netBeforeOrderDiscount, (float) $purchaseOrder->discount_amount);
        }

        $orderTaxRate = (float) ($purchaseOrder->tax_rate ?? 0);
        $orderTaxAmount = 0.0;
        if ($orderTaxRate > 0) {
            $taxableAfterOrderDiscount = max(0, $netBeforeOrderDiscount - $orderDiscountAmount);
            $orderTaxAmount = round(($taxableAfterOrderDiscount * $orderTaxRate) / 100, 2);
        }

        $totalTaxAmount = $itemTaxAmount + $orderTaxAmount;
        $totalDiscountAmount = $itemDiscountAmount + $orderDiscountAmount;
        $shippingCost = max(0, (float) ($purchaseOrder->shipping_cost ?? 0));
        $totalAmount = max(0, round($subtotal - $totalDiscountAmount + $totalTaxAmount + $shippingCost, 2));

        $totalReturnedValue = (float) $purchaseOrder->returns->sum('total_amount');
        $netAfterReturns = max(0, round($totalAmount - $totalReturnedValue, 2));
        $paidAmount = (float) $purchaseOrder->paid_amount;
        $actualDue = max(0, round($netAfterReturns - $paidAmount, 2));
        $totalRefundsReceived = (float) $purchaseOrder->refunds->sum('amount');

        return view('purchase-orders.show', [
            'purchaseOrder' => $purchaseOrder,
            'po' => $po,
            'banks' => $banks,
            'returnedPerItem' => $returnedPerItem,
            'storeCurrency' => $storeCurrency,
            'poBatches' => $poBatches,
            'poSerialsByBatch' => $poSerialsByBatch,
            'productsWithSerials' => $productsWithSerials,
            'linkedVouchers' => $linkedVouchers,
            'orderMetrics' => [
                'subtotal' => $subtotal,
                'itemDiscountAmount' => $itemDiscountAmount,
                'orderDiscountAmount' => $orderDiscountAmount,
                'totalDiscountAmount' => $totalDiscountAmount,
                'itemTaxAmount' => $itemTaxAmount,
                'orderTaxAmount' => $orderTaxAmount,
                'totalTaxAmount' => $totalTaxAmount,
                'shippingCost' => $shippingCost,
                'totalAmount' => $totalAmount,
                'totalReturnedValue' => $totalReturnedValue,
                'netAfterReturns' => $netAfterReturns,
                'paidAmount' => $paidAmount,
                'actualDue' => $actualDue,
                'totalRefundsReceived' => $totalRefundsReceived,
            ],
        ]);
    }

    public function jsonResponse($po = null, $status = 200): JsonResponse
    {
        return response()->json(['data' => $po], $status);
    }
}
