<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Services;

use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Contracts\InventoryRepositoryInterface;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Product\Models\ProductSerial;
use App\Modules\Purchase\Contracts\PurchaseRepositoryInterface;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Models\PurchaseOrderItem;
use App\Modules\Purchase\Models\PurchaseOrderRefund;
use App\Modules\Purchase\Models\PurchaseOrderReturn;
use App\Modules\Reports\Models\AuditLog;
use App\Modules\SuperAdmin\Models\Module;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Module-owned Purchase Return application service.
 *
 * Owns the Purchase Return business workflow (eligibility, quantity rules,
 * stock reduction coordination, refund/ledger/accounting coordination, audit).
 * Persistence is delegated to repositories; this service performs no direct
 * model/query-builder work.
 */
class PurchaseReturnService
{
    public function __construct(
        protected PurchaseRepositoryInterface $purchaseRepository,
        protected InventoryRepositoryInterface $inventoryRepository,
        protected AccountingRepositoryInterface $accountingRepository,
    ) {}

    /**
     * Create a new purchase return with idempotency protection.
     */
    public function createReturn(array $data, ?User $user = null): PurchaseOrderReturn
    {
        $user = $user ?? auth()->user();
        $tenantId = $this->tenantId();

        $idempotencyToken = $data['idempotency_token'] ?? null;
        if ($idempotencyToken) {
            $existingReturn = $this->purchaseRepository->findReturnByToken($idempotencyToken);
            if ($existingReturn) {
                return $existingReturn;
            }
        }

        /** @var PurchaseOrder|null $order */
        $order = $this->purchaseRepository->findById($data['purchase_order_id']);
        if (! $order) {
            throw new RuntimeException('Purchase order not found.');
        }

        if (! in_array($order->status, [PurchaseOrder::STATUS_RECEIVED, PurchaseOrder::STATUS_PARTIALLY_RECEIVED], true)) {
            throw new RuntimeException(
                "Only received or partially received purchase orders can have items returned. Order #{$order->po_number} is '{$order->status}'."
            );
        }

        $allocation = $this->calculateReturnAllocation($order, $data['items'] ?? []);
        if (empty($allocation['items'])) {
            throw new RuntimeException('No valid items selected for return.');
        }

        $returnNumber = $this->nextReturnNumber();

        $returnRecord = $this->purchaseRepository->createReturn([
            'tenant_id' => $tenantId,
            'return_number' => $returnNumber,
            'purchase_order_id' => $order->id,
            'return_date' => $data['return_date'] ?? now()->toDateString(),
            'reason' => $data['reason'] ?? null,
            'total_amount' => $allocation['total_amount'],
            'created_by' => $user ? $user->id : null,
            'idempotency_token' => $idempotencyToken ?? null,
        ]);

        foreach ($allocation['items'] as $item) {
            $markedSerials = $this->markSerialsAsReturned(
                (int) $item['product_id'],
                $item['serial_imei'] ?? null,
                $order->warehouse_id ? (int) $order->warehouse_id : null,
                (float) $item['quantity'],
                $order,
                isset($item['purchase_order_item_id']) ? (int) $item['purchase_order_item_id'] : null
            );

            $itemPayload = $item;
            if (! empty($markedSerials)) {
                $itemPayload['serial_imei'] = implode("\n", $markedSerials);
            }

            $this->purchaseRepository->createReturnItem(array_merge($itemPayload, [
                'tenant_id' => $tenantId,
                'purchase_order_return_id' => $returnRecord->id,
            ]));

            $product = $this->inventoryRepository->findProductById($item['product_id']);
            if ($product && $product->track_inventory) {
                $this->inventoryRepository->recordStockMovement([
                    'tenant_id' => $tenantId,
                    'product_id' => $item['product_id'],
                    'warehouse_id' => $order->warehouse_id,
                    'transaction_type' => StockLedger::TYPE_OUT,
                    'reference_type' => PurchaseOrderReturn::class,
                    'reference_id' => $returnRecord->id,
                    'quantity' => $item['quantity'],
                    'unit_cost' => $item['unit_cost'],
                    'total_cost' => round($item['quantity'] * (float) $item['unit_cost'], 2),
                    'inventory_method' => $product->inventory_method ?? 'fifo',
                    'transaction_date' => now()->toDateString(),
                    'notes' => "Purchase Return #{$returnNumber}: PO {$order->po_number}",
                    'created_by' => $user ? $user->id : null,
                ]);
            }
        }

        $this->updateOrderStatus($order);

        if (class_exists(PurchaseAccountingService::class)) {
            try {
                app(PurchaseAccountingService::class)->postPurchaseReturn($returnRecord);
            } catch (\Throwable $e) {
                Log::warning('PurchaseReturnService: Accounting posting failed for return: '.$e->getMessage());
            }
        }

        $this->logAuditEvent('RETURN_CREATED', "Return #{$returnNumber} created for PO #{$order->po_number}.", $returnRecord, $user);

        return $this->purchaseRepository->findReturnById($returnRecord->id);
    }

    /**
     * Record a supplier refund for an existing purchase return.
     */
    public function recordRefund(PurchaseOrderReturn $returnRecord, array $data, ?User $user = null): PurchaseOrderRefund
    {
        $user = $user ?? auth()->user();
        $tenantId = $this->tenantId();

        $purchaseOrder = $returnRecord->purchaseOrder;
        if (! $purchaseOrder) {
            throw new RuntimeException('Invalid return: purchase order not found.');
        }

        if ($this->purchaseRepository->hasRefundForReturn($returnRecord->id)) {
            throw new RuntimeException('A refund has already been recorded for this return.');
        }

        $refundMethod = $data['refund_method'];
        $bankId = null;
        if (str_starts_with($refundMethod, 'bank_')) {
            $bankId = (int) substr($refundMethod, 5);
            $refundMethod = PurchaseOrderRefund::METHOD_BANK_TRANSFER;
        }
        if (! in_array($refundMethod, array_values((new \ReflectionClass(PurchaseOrderRefund::class))->getConstants()), true)) {
            $refundMethod = PurchaseOrderRefund::METHOD_CASH;
        }

        $amount = (float) $data['amount'];
        $maxRefund = min($amount, (float) $purchaseOrder->paid_amount, (float) $returnRecord->total_amount);
        if ($maxRefund <= 0) {
            throw new RuntimeException('No refund amount available (check paid amount and return total).');
        }

        $refundRecord = $this->purchaseRepository->createRefund([
            'tenant_id' => $tenantId,
            'purchase_order_id' => $purchaseOrder->id,
            'purchase_order_return_id' => $returnRecord->id,
            'amount' => $maxRefund,
            'refund_method' => $refundMethod,
            'bank_id' => $bankId,
            'refunded_at' => isset($data['refund_date']) ? Carbon::parse($data['refund_date']) : now(),
            'notes' => $data['notes'] ?? null,
            'reference_number' => $data['reference_number'] ?? null,
            'processed_by' => $user ? $user->id : null,
        ]);

        $purchaseOrder->decrement('paid_amount', $maxRefund);
        $purchaseOrder->calculateTotals();

        if (class_exists(PurchaseAccountingService::class)) {
            try {
                app(PurchaseAccountingService::class)->postPurchaseRefund($refundRecord);
            } catch (\Throwable $e) {
                Log::warning('PurchaseReturnService: Accounting posting failed for refund: '.$e->getMessage());
            }
        }

        $this->logAuditEvent('REFUND_RECORDED', "Refund of {$maxRefund} recorded for Return #{$returnRecord->return_number}.", $returnRecord, $user);

        return $refundRecord;
    }

    /**
     * Calculate return allocation including quantity validation.
     */
    protected function calculateReturnAllocation(PurchaseOrder $order, array $itemsData): array
    {
        $totalAmount = 0.0;
        $processedItems = [];

        foreach ($itemsData as $itemData) {
            $purchaseOrderItemId = $itemData['purchase_order_item_id'] ?? null;
            $returnQty = (float) ($itemData['quantity'] ?? 0.0);

            if (! $purchaseOrderItemId || $returnQty <= 0) {
                continue;
            }

            /** @var PurchaseOrderItem|null $orderItem */
            $orderItem = $order->items->firstWhere('id', $purchaseOrderItemId);
            if (! $orderItem) {
                throw new RuntimeException("Invalid Purchase Order Item ID: {$purchaseOrderItemId}");
            }

            $receivedQty = (float) ($orderItem->received_quantity ?? 0);
            $previouslyReturnedQty = $this->purchaseRepository->sumReturnedQuantityForItem($orderItem->id);

            $maxReturnableQty = $receivedQty - $previouslyReturnedQty;
            if ($returnQty > $maxReturnableQty + 0.0001) {
                $productName = $orderItem->product ? $orderItem->product->name : $orderItem->id;
                throw new RuntimeException("Requested return quantity ({$returnQty}) exceeds max returnable quantity ({$maxReturnableQty}) for item '{$productName}'.");
            }

            $unitCost = (float) $orderItem->unit_cost;
            $lineTotal = round($returnQty * $unitCost, 2);
            $totalAmount += $lineTotal;

            $processedItems[] = [
                'purchase_order_item_id' => $orderItem->id,
                'product_id' => $orderItem->product_id,
                'quantity' => $returnQty,
                'unit_cost' => $unitCost,
                'serial_imei' => $itemData['serial_imei'] ?? $orderItem->serial_imei ?? null,
                'batch_number' => $itemData['batch_number'] ?? null,
            ];
        }

        return [
            'total_amount' => round($totalAmount, 2),
            'items' => $processedItems,
        ];
    }

    /**
     * Update the purchase order status based on return quantities.
     */
    protected function updateOrderStatus(PurchaseOrder $order): void
    {
        $order->loadMissing('items');

        $allFullyReturned = true;
        foreach ($order->items as $item) {
            $received = (float) ($item->received_quantity ?? 0);
            $returned = $this->purchaseRepository->sumReturnedQuantityForItem($item->id);
            if ($returned < $received - 0.0001) {
                $allFullyReturned = false;
                break;
            }
        }

        if ($allFullyReturned) {
            $newStatus = PurchaseOrder::STATUS_CANCELLED;
        } else {
            // If the order was already received, a partial return leaves the order as received for the remaining items.
            $newStatus = ($order->status === PurchaseOrder::STATUS_RECEIVED)
                ? PurchaseOrder::STATUS_RECEIVED
                : PurchaseOrder::STATUS_PARTIALLY_RECEIVED;
        }

        $this->purchaseRepository->updateOrder($order, ['status' => $newStatus]);
    }

    /**
     * Mark serial/IMEI items as returned and return the list of marked serial numbers.
     *
     * @return array<int, string>
     */
    protected function markSerialsAsReturned(
        int $productId,
        ?string $serialImei,
        ?int $warehouseId,
        float $quantity,
        ?PurchaseOrder $order = null,
        ?int $purchaseOrderItemId = null
    ): array {
        $requiredCount = (int) round($quantity);
        if ($requiredCount <= 0) {
            return [];
        }

        $explicitSerials = [];
        if (! empty($serialImei) && trim($serialImei) !== '') {
            $explicitSerials = array_values(array_filter(array_map('trim', preg_split('/[\s,]+/', (string) $serialImei))));
        }

        if (! Schema::hasTable('product_serials')) {
            return array_slice($explicitSerials, 0, $requiredCount);
        }

        $markedSerials = [];

        // 1. Mark explicitly provided serials first
        if (! empty($explicitSerials)) {
            $toMark = array_slice($explicitSerials, 0, $requiredCount);
            ProductSerial::where('product_id', $productId)
                ->whereIn('serial_number', $toMark)
                ->where(function ($q) use ($warehouseId) {
                    if ($warehouseId) {
                        $q->where('warehouse_id', $warehouseId)->orWhereNull('warehouse_id');
                    }
                })
                ->update(['status' => ProductSerial::STATUS_RETURNED]);

            $markedSerials = $toMark;
        }

        $remainingNeeded = $requiredCount - count($markedSerials);

        // 2. If fewer serials were provided/marked than requested return quantity,
        // auto-resolve remaining available serials from this PO's batches or warehouse.
        if ($remainingNeeded > 0 && $order) {
            $batchIds = [];
            if (Schema::hasTable('batches')) {
                $batchIds = Batch::query()
                    ->where('reference_type', PurchaseOrder::class)
                    ->where('reference_id', $order->id)
                    ->where('product_id', $productId)
                    ->pluck('id')
                    ->all();
            }

            $batchAvailableQuery = ProductSerial::query()
                ->where('product_id', $productId)
                ->where('status', ProductSerial::STATUS_AVAILABLE);

            if (! empty($batchIds)) {
                $batchAvailableQuery->whereIn('batch_id', $batchIds);
            }

            if ($warehouseId) {
                $batchAvailableQuery->where(function ($q) use ($warehouseId) {
                    $q->where('warehouse_id', $warehouseId)->orWhereNull('warehouse_id');
                });
            }

            if (! empty($markedSerials)) {
                $batchAvailableQuery->whereNotIn('serial_number', $markedSerials);
            }

            $additionalSerials = $batchAvailableQuery
                ->limit($remainingNeeded)
                ->pluck('serial_number')
                ->all();

            if (! empty($additionalSerials)) {
                ProductSerial::where('product_id', $productId)
                    ->whereIn('serial_number', $additionalSerials)
                    ->update(['status' => ProductSerial::STATUS_RETURNED]);

                $markedSerials = array_merge($markedSerials, $additionalSerials);
                $remainingNeeded = $requiredCount - count($markedSerials);
            }

            // 3. Fallback: if non-batch or needed more, find available serials for this product in warehouse
            if ($remainingNeeded > 0) {
                $fallbackQuery = ProductSerial::query()
                    ->where('product_id', $productId)
                    ->where('status', ProductSerial::STATUS_AVAILABLE);

                if ($warehouseId) {
                    $fallbackQuery->where(function ($q) use ($warehouseId) {
                        $q->where('warehouse_id', $warehouseId)->orWhereNull('warehouse_id');
                    });
                }

                if (! empty($markedSerials)) {
                    $fallbackQuery->whereNotIn('serial_number', $markedSerials);
                }

                $fallbackSerials = $fallbackQuery
                    ->limit($remainingNeeded)
                    ->pluck('serial_number')
                    ->all();

                if (! empty($fallbackSerials)) {
                    ProductSerial::where('product_id', $productId)
                        ->whereIn('serial_number', $fallbackSerials)
                        ->update(['status' => ProductSerial::STATUS_RETURNED]);

                    $markedSerials = array_merge($markedSerials, $fallbackSerials);
                }
            }
        }

        return $markedSerials;
    }

    /**
     * Generate the next sequential return number.
     */
    protected function nextReturnNumber(): string
    {
        $year = date('Y');
        $latestCount = $this->purchaseRepository->countReturnsInYear($year);

        return 'POR-'.$year.'-'.str_pad((string) ($latestCount + 1), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Internal helper to record system audit logs.
     */
    protected function logAuditEvent(string $action, string $description, PurchaseOrderReturn $returnRecord, ?User $user = null): void
    {
        try {
            AuditLog::log(
                $action,
                PurchaseOrderReturn::class,
                $returnRecord->id,
                $returnRecord->return_number ?? "Return#{$returnRecord->id}",
                ['status' => $returnRecord->getOriginal('status') ?? null],
                ['status' => $returnRecord->status ?? null],
                $description
            );
        } catch (Exception $e) {
            Log::warning("PurchaseReturnService: Audit log write failed for {$action}: ".$e->getMessage());
        }
    }

    protected function tenantId(): ?string
    {
        return function_exists('tenant') ? tenant('id') : null;
    }
}
