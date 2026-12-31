<?php

declare(strict_types=1);

namespace App\Modules\Sales\Actions;

use App\Modules\Banking\Models\Bank;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderRefund;
use App\Modules\Settings\Models\Setting;
use App\Ship\Abstracts\Actions\Action;

class GetSalesOrderAction extends Action
{
    public function run(SalesOrder $order): SalesOrder
    {
        return $order->loadMissing([
            'customer',
            'warehouse',
            'items.product',
            'items.variant',
            'payments.bank',
            'coupon',
            'originalOrder',
            'returnOrders',
            'refunds.processedByUser',
            'returns.items.product',
            'returns.items.productVariant',
            'returns.refundedByUser',
            'returns.createdByUser',
            'returns.inspectedByUser',
            'creator',
            'salesperson',
            'emiPlan',
            'emiInstallments',
        ]);
    }

    public function htmlResponse($order = null)
    {
        $salesOrder = $order;
        $banks = Bank::where('is_active', true)->orderBy('name')->get();
        $hideSerialBatchField = (bool) Setting::getValue('sales_order_hide_serial_batch', false);

        // Compute returned serials/batches per order item
        $returnedSerialsPerItem = [];
        foreach ($salesOrder->refunds ?? [] as $refund) {
            if ($refund->refund_type !== SalesOrderRefund::TYPE_PRODUCT_RETURN || empty($refund->details)) {
                continue;
            }
            foreach ($refund->details as $line) {
                $itemId = (int) ($line['item_id'] ?? $line['sales_order_item_id'] ?? 0);
                if ($itemId > 0) {
                    $serialStr = trim((string) ($line['serial_imei'] ?? ''));
                    if ($serialStr !== '') {
                        $parts = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $serialStr))));
                        foreach ($parts as $p) {
                            $returnedSerialsPerItem[$itemId] = $returnedSerialsPerItem[$itemId] ?? [];
                            $returnedSerialsPerItem[$itemId][] = $p;
                        }
                    }
                }
            }
        }

        foreach ($salesOrder->returns ?? [] as $salesReturn) {
            foreach ($salesReturn->items ?? [] as $returnItem) {
                $itemId = (int) ($returnItem->sales_order_item_id ?? 0);
                if ($itemId > 0) {
                    $serialStr = trim((string) ($returnItem->serial_imei ?? ''));
                    if ($serialStr !== '') {
                        $parts = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $serialStr))));
                        foreach ($parts as $p) {
                            $returnedSerialsPerItem[$itemId] = $returnedSerialsPerItem[$itemId] ?? [];
                            $returnedSerialsPerItem[$itemId][] = $p;
                        }
                    }
                }
            }
        }

        return view('sales-orders.show', compact('salesOrder', 'order', 'banks', 'hideSerialBatchField', 'returnedSerialsPerItem'));
    }

    public function jsonResponse($order = null, $status = 200)
    {
        return response()->json(['data' => $order]);
    }
}
