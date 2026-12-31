<?php

namespace App\Modules\Sales\Services;

use App\Modules\Hr\Services\CommissionService;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\BatchService;
use App\Modules\Inventory\Services\CompositeStockService;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductSerial;
use App\Modules\Product\Models\ProductVariant;
use App\Modules\Product\Models\ProductWarranty;
use App\Modules\Sales\Models\EmiInstallment;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderItem;
use App\Modules\Sales\Models\StoreCreditTransaction;
use Illuminate\Support\Facades\Log;

class SalesOrderVoidService
{
    protected BatchService $batchService;

    public function __construct(
        protected StockService $stockService,
        protected CommissionService $commissionService,
        protected CompositeStockService $compositeStockService,
        ?BatchService $batchService = null
    ) {
        $this->batchService = $batchService ?? app(BatchService::class);
    }

    /**
     * Void a sales order: restore inventory, reverse financial impact, cancel related records.
     */
    public function void(SalesOrder $salesOrder, string $reason, ?int $voidedBy = null): void
    {
        $salesOrder->load(['items.product', 'warehouse', 'customer', 'payments']);

        $wasCompleted = $salesOrder->status === SalesOrder::STATUS_COMPLETED;

        if ($wasCompleted) {
            $this->restoreInventory($salesOrder, $reason);
            $this->reverseCustomerImpact($salesOrder);
            $this->reverseCommissions($salesOrder);
            $this->voidWarranties($salesOrder);
        }

        $this->cancelFinancialRecords($salesOrder, $reason);
        $this->cancelEmiSchedule($salesOrder);

        if ($salesOrder->ledger_posted_at) {
            try {
                $salesOrder->reverseLedger();
            } catch (\Throwable $e) {
                Log::error('Failed to reverse sales order ledger on void', [
                    'sales_order_id' => $salesOrder->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $salesOrder->update([
            'status' => SalesOrder::STATUS_VOIDED,
            'void_reason' => $reason,
            'voided_at' => now(),
            'voided_by' => $voidedBy ?? auth()->id(),
            'paid_amount' => 0,
            'due_amount' => 0,
            'payment_status' => 'cancelled',
            'emi_remaining_balance' => 0,
            'emi_next_due_date' => null,
        ]);

        // Cancel any pending, overdue or partially paid EMI installments
        if ($salesOrder->isEmi() || $salesOrder->emiInstallments()->exists()) {
            $salesOrder->emiInstallments()
                ->whereIn('status', [EmiInstallment::STATUS_PENDING, EmiInstallment::STATUS_OVERDUE, EmiInstallment::STATUS_PARTIALLY_PAID])
                ->update(['status' => EmiInstallment::STATUS_CANCELLED]);
        }
    }

    protected function restoreInventory(SalesOrder $salesOrder, string $reason): void
    {
        $warehouse = $this->resolveWarehouse($salesOrder);
        if (! $warehouse) {
            throw new \RuntimeException('Cannot void order: no warehouse is set to restore inventory.');
        }

        $note = "Void Sale: {$salesOrder->order_number}".($reason ? " — {$reason}" : '');

        foreach ($salesOrder->items as $item) {
            if (! $item->product) {
                continue;
            }

            if ($item->product->isComposite()) {
                $this->compositeStockService->processStockIn(
                    $salesOrder,
                    $item,
                    $warehouse,
                    'Void Sale'
                );

                continue;
            }

            if (! $item->product->track_inventory) {
                $this->restoreSerials($item);

                continue;
            }

            $deliveredQty = (float) ($item->delivered_quantity ?? $item->quantity);
            if ($deliveredQty <= 0) {
                $this->restoreSerials($item);

                continue;
            }

            $variant = $this->variantForItem($item, $item->product);
            if ($variant) {
                $this->stockService->incrementVariantStockForReturn($variant, $warehouse, $deliveredQty);
            } else {
                $unitCost = (float) ($item->unit_cost ?? 0);
                if ($unitCost <= 0) {
                    $unitCost = (float) ($item->product->cost_price ?? 0);
                }

                $this->stockService->recordTransaction(
                    $item->product,
                    $warehouse,
                    StockLedger::TYPE_IN,
                    $deliveredQty,
                    $unitCost,
                    SalesOrder::class,
                    $salesOrder->id,
                    $note
                );

                if ($item->product->hasBatchTracking() || ! empty($item->batch_numbers)) {
                    $cleanSerials = ! empty($item->serial_imei) ? array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', (string) $item->serial_imei)))) : null;
                    $batchNumbers = ! empty($item->batch_numbers) ? (array) $item->batch_numbers : null;
                    $this->batchService->restoreBatchStock(
                        $item->product,
                        $warehouse,
                        $deliveredQty,
                        null,
                        $batchNumbers,
                        $cleanSerials,
                        $item->variant_id
                    );
                }
            }

            $this->restoreSerials($item);
        }
    }

    protected function restoreSerials(SalesOrderItem $item): void
    {
        $serialImei = trim((string) ($item->serial_imei ?? ''));
        if ($serialImei === '') {
            return;
        }

        foreach (array_filter(array_map('trim', explode(',', $serialImei))) as $serialNumber) {
            if ($serialNumber === '') {
                continue;
            }

            ProductSerial::updateOrCreate(
                [
                    'tenant_id' => tenant('id'),
                    'product_id' => $item->product_id,
                    'serial_number' => $serialNumber,
                ],
                [
                    'status' => ProductSerial::STATUS_AVAILABLE,
                    'warehouse_id' => null,
                    'sales_order_item_id' => null,
                ]
            );
        }
    }

    protected function reverseCustomerImpact(SalesOrder $salesOrder): void
    {
        if (! $salesOrder->customer_id) {
            return;
        }

        $customer = $salesOrder->customer;

        if ($salesOrder->loyalty_points_earned > 0) {
            $customer->decrement('loyalty_points', $salesOrder->loyalty_points_earned);
        }

        if ($salesOrder->loyalty_points_used > 0) {
            $customer->increment('loyalty_points', $salesOrder->loyalty_points_used);
        }

        $customer->decrement('total_spent', $salesOrder->total_amount);
        $customer->decrement('total_orders', 1);
        $customer->updateLoyaltyLevel();
    }

    protected function cancelFinancialRecords(SalesOrder $salesOrder, string $reason): void
    {
        $noteSuffix = $reason ? " — {$reason}" : '';

        $storeCreditTotal = (float) $salesOrder->payments()
            ->where('status', Payment::STATUS_COMPLETED)
            ->where('payment_method', Payment::METHOD_STORE_CREDIT)
            ->sum('amount');

        if ($storeCreditTotal > 0 && $salesOrder->customer_id) {
            try {
                $salesOrder->customer->addStoreCredit(
                    $storeCreditTotal,
                    StoreCreditTransaction::TYPE_CREDIT,
                    SalesOrder::class,
                    $salesOrder->id,
                    "Void Sale: {$salesOrder->order_number} — store credit restored{$noteSuffix}"
                );
            } catch (\Throwable $e) {
                Log::error('Failed to restore store credit on void', [
                    'sales_order_id' => $salesOrder->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        foreach ($salesOrder->payments()->where('status', Payment::STATUS_COMPLETED)->get() as $payment) {
            $payment->update([
                'status' => Payment::STATUS_CANCELLED,
                'notes' => trim(($payment->notes ?? '')."\nVoided: ".($reason ?: 'Order voided')),
            ]);
        }
    }

    protected function reverseCommissions(SalesOrder $salesOrder): void
    {
        $this->commissionService->reverseForVoidedOrder($salesOrder);
    }

    protected function voidWarranties(SalesOrder $salesOrder): void
    {
        ProductWarranty::where('sales_order_id', $salesOrder->id)
            ->where('status', ProductWarranty::STATUS_ACTIVE)
            ->update(['status' => ProductWarranty::STATUS_VOID]);
    }

    protected function cancelEmiSchedule(SalesOrder $salesOrder): void
    {
        $salesOrder->emiInstallments()
            ->whereIn('status', [
                EmiInstallment::STATUS_PENDING,
                EmiInstallment::STATUS_OVERDUE,
            ])
            ->update(['status' => EmiInstallment::STATUS_CANCELLED]);
    }

    protected function resolveWarehouse(SalesOrder $salesOrder): ?Warehouse
    {
        if ($salesOrder->warehouse) {
            return $salesOrder->warehouse;
        }

        if (! tenant()) {
            return null;
        }

        return Warehouse::where('tenant_id', tenant('id'))
            ->where('is_active', true)
            ->orderByRaw('CASE WHEN is_default = true THEN 0 ELSE 1 END')
            ->first();
    }

    protected function variantForItem(SalesOrderItem $item, Product $product): ?ProductVariant
    {
        if (! $item->variant_id || ! $product->isVariable()) {
            return null;
        }

        return ProductVariant::where('id', (int) $item->variant_id)
            ->where('product_id', $product->id)
            ->first();
    }
}
