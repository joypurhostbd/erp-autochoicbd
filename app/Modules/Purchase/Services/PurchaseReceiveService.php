<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Services;

use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Contracts\InventoryRepositoryInterface;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Services\BatchService;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductSerial;
use App\Modules\Product\Models\ProductVariant;
use App\Modules\Product\Services\ProductSerialService;
use App\Modules\Purchase\Contracts\PurchaseRepositoryInterface;
use App\Modules\Purchase\Dtos\PurchaseReceiveDto;
use App\Modules\Purchase\Events\PurchaseReceivedEvent;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Models\PurchaseOrderItem;
use App\Modules\Purchase\Models\PurchaseOrderReceiveRun;
use App\Modules\Reports\Models\AuditLog;
use App\Modules\SuperAdmin\Models\Module;
use App\Ship\Services\IdempotencyService;
use App\Ship\Services\OutboxService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Module-owned Purchase Receive application service.
 *
 * Owns the Purchase Receive business workflow: eligibility, quantity rules,
 * stock movement coordination, batch/serial handling, cost revaluation, and
 * purchase-order status transitions. Persistence is delegated to repositories;
 * stock, batch and serial mutations reuse the shared infrastructure services.
 */
class PurchaseReceiveService
{
    public function __construct(
        protected PurchaseRepositoryInterface $purchaseRepository,
        protected InventoryRepositoryInterface $inventoryRepository,
        protected ProductRepositoryInterface $productRepository,
        protected StockService $stockService,
        protected BatchService $batchService,
        protected ProductSerialService $serialService,
        protected IdempotencyService $idempotencyService,
    ) {}

    /**
     * Complete transactional workflow for receiving a purchase order:
     * 1. Mutates inventory, stock ledgers, batches, and serials in a DB transaction
     * 2. Records outbox event for reliable asynchronous distribution
     * 3. Posts GL accounting receipt vouchers and payments
     * 4. Fires PurchaseReceivedEvent domain event
     *
     * Serves as the single authoritative implementation for both synchronous
     * and asynchronous background receiving (Zero Duplicate Code).
     */
    public function executeReceiveWorkflow(
        PurchaseOrder $po,
        PurchaseReceiveDto $dto,
        ?User $user = null,
        ?PurchaseOrderReceiveRun $run = null
    ): PurchaseOrder {
        $outboxService = app(OutboxService::class);

        $receivedOrder = DB::transaction(function () use ($po, $dto, $user, $run, $outboxService) {
            $received = $this->receive($po->id, $dto, $user, $run);

            $outboxService->record('PurchaseReceived', [
                'purchase_order_id' => $received->id,
                'po_number' => $received->po_number,
                'status' => $received->status,
                'total_amount' => $received->total_amount ?? null,
                'supplier_id' => $received->supplier_id ?? null,
                'warehouse_id' => $received->warehouse_id ?? null,
            ], 'PurchaseOrder', (string) $received->id);

            return $received;
        });

        if (class_exists(PurchaseAccountingService::class)) {
            $accountingService = app(PurchaseAccountingService::class);
            $accountingService->postPurchaseOrderReceive($receivedOrder);

            if ($receivedOrder->relationLoaded('payments') || $receivedOrder->payments()->exists()) {
                foreach ($receivedOrder->payments as $payment) {
                    try {
                        $accountingService->postPurchasePayment($payment);
                    } catch (\Throwable $pe) {
                        Log::warning("Could not auto-post PO payment #{$payment->id}: ".$pe->getMessage());
                    }
                }
            }
        }

        event(new PurchaseReceivedEvent($receivedOrder));

        return $receivedOrder;
    }

    /**
     * Receive purchase-order items into stock.
     *
     * The caller (Action) wraps this in a DB transaction so the entire receive
     * (items, stock, ledger, batches, serials, PO status, audit) is atomic.
     */
    public function receive(int $poId, PurchaseReceiveDto $dto, ?User $user = null, ?PurchaseOrderReceiveRun $run = null): PurchaseOrder
    {
        $user = $user ?? auth()->user();
        $tenantId = $this->tenantId();

        $order = $this->purchaseRepository->lockOrderForReceive($poId);
        if (! $order) {
            throw new RuntimeException('Purchase order not found.');
        }

        $order->loadMissing(['items.product', 'items.variant', 'warehouse', 'supplier']);

        $this->assertTenantOwnership($order);

        if ($dto->idempotency_token) {
            $key = 'purchase_receive_'.$dto->idempotency_token;
            if (! $this->idempotencyService->tryProcess($key, PurchaseReceivedEvent::class, 'purchase_order', (string) $order->id)) {
                return $order;
            }
        }

        if (! in_array($order->status, [PurchaseOrder::STATUS_APPROVED, PurchaseOrder::STATUS_PARTIALLY_RECEIVED], true)) {
            throw new RuntimeException(
                "Only approved or partially received purchase orders can be received. Order #{$order->po_number} is '{$order->status}'."
            );
        }

        $groups = $this->buildGroups($order, $dto->items);

        $allReceived = true;
        $totalProcessedUnits = 0;

        foreach ($groups as $group) {
            $receivedAll = $this->processGroup($order, $group, $user, $tenantId, $run, $totalProcessedUnits);
            if (! $receivedAll) {
                $allReceived = false;
            }
        }

        $newStatus = $allReceived
            ? PurchaseOrder::STATUS_RECEIVED
            : PurchaseOrder::STATUS_PARTIALLY_RECEIVED;

        $this->purchaseRepository->updateOrder($order, [
            'status' => $newStatus,
            'received_date' => $allReceived ? ($dto->received_date ?? now()->toDateString()) : $order->received_date,
        ]);

        if ($run) {
            $run->update([
                'processed_serial_units' => $totalProcessedUnits,
            ]);
        }

        $this->logAuditEvent(
            'PURCHASE_RECEIVED',
            "Received items for purchase order #{$order->po_number}. New status: {$newStatus}.",
            $order,
            $user
        );

        $order->refresh();
        $order->load(['items.product', 'items.variant', 'warehouse', 'supplier']);

        return $order;
    }

    /**
     * Group items from the receive request by product and variant.
     *
     * @param  array<int, array{id: int, received_quantity: float, serial_imei?: string|null, batch_number?: string|null, manufacturing_date?: string|null, expiry_date?: string|null, batch_notes?: string|null}>  $items
     * @return array<string, array{product: ?Product, entries: array<int, array{item: PurchaseOrderItem, itemData: array, receivedQty: float}>}>
     */
    protected function buildGroups(PurchaseOrder $order, array $items): array
    {
        $byGroup = [];

        foreach ($items as $itemData) {
            $itemId = (int) ($itemData['id'] ?? 0);
            $item = $order->items->firstWhere('id', $itemId);
            if (! $item) {
                continue;
            }

            $requestedQty = (float) ($itemData['received_quantity'] ?? 0);
            if ($requestedQty < 0) {
                throw new RuntimeException("Received quantity cannot be negative for item #{$item->id}.");
            }

            $remainingQty = (float) $item->quantity - (float) ($item->received_quantity ?? 0);
            if ($requestedQty > $remainingQty + 0.000001) {
                throw new RuntimeException(
                    "Received quantity ({$requestedQty}) exceeds remaining quantity ({$remainingQty}) for product ID {$item->product_id}."
                );
            }

            $groupKey = $item->product_id.':'.($item->variant_id ?? '');

            if (! isset($byGroup[$groupKey])) {
                $byGroup[$groupKey] = [
                    'product' => $item->product,
                    'entries' => [],
                ];
            }

            $byGroup[$groupKey]['entries'][] = [
                'item' => $item,
                'itemData' => $itemData,
                'receivedQty' => $requestedQty,
            ];
        }

        if ($byGroup === []) {
            throw new RuntimeException('No valid items selected for receive.');
        }

        $hasAnyReceive = false;
        foreach ($byGroup as $group) {
            foreach ($group['entries'] as $entry) {
                if ($entry['receivedQty'] > 0) {
                    $hasAnyReceive = true;
                    break 2;
                }
            }
        }

        if (! $hasAnyReceive) {
            throw new RuntimeException('Enter a receive quantity greater than zero for at least one item.');
        }

        return $byGroup;
    }

    /**
     * Process a single product+variant group. Returns true when every line in
     * the group is now fully received.
     *
     * @param  array{product: ?Product, entries: array<int, array{item: PurchaseOrderItem, itemData: array, receivedQty: float}>}  $group
     */
    protected function processGroup(PurchaseOrder $order, array $group, ?User $user, ?string $tenantId, ?PurchaseOrderReceiveRun $run = null, int &$totalProcessedUnits = 0): bool
    {
        $product = $group['product'];
        $entries = $group['entries'];
        $firstEntry = $entries[0];
        $firstItemData = $firstEntry['itemData'];

        $hasBatchTracking = ($product && $product->hasBatchTracking())
            || in_array($product?->inventory_method, ['fifo', 'lifo'], true)
            || ! empty($firstItemData['batch_number']);

        $serialImei = trim((string) ($firstItemData['serial_imei'] ?? $firstEntry['item']->serial_imei ?? ''));
        $allSerials = $serialImei !== ''
            ? array_values(array_filter(array_map('trim', preg_split('/[\s,]+/', $serialImei))))
            : [];

        $totalReceivedQty = array_sum(array_column($entries, 'receivedQty'));
        $unitMultiplier = $this->resolveUnitMultiplier($firstEntry['item'], $product);
        $totalReceivedBaseQty = $totalReceivedQty * $unitMultiplier;

        // When explicit serials are supplied for a non-batch product, the serial
        // count bounds the receivable quantity (one serial = one unit).
        if (! $hasBatchTracking && $totalReceivedBaseQty > 0 && $allSerials !== []) {
            $totalReceivedBaseQty = min($totalReceivedBaseQty, count($allSerials));
            $left = $totalReceivedQty;
            foreach ($entries as $i => &$e) {
                $assign = min($e['receivedQty'], $left);
                $e['receivedQty'] = $assign;
                $left -= $assign;
            }
            unset($e);
        }

        if ($totalReceivedBaseQty <= 0) {
            $allReceived = true;
            foreach ($entries as $e) {
                if ((float) ($e['item']->received_quantity ?? 0) < (float) $e['item']->quantity) {
                    $allReceived = false;
                    break;
                }
            }

            return $allReceived;
        }

        $allReceived = true;
        $createdBatch = null;
        if ($hasBatchTracking) {
            $createdBatch = $this->createBatchForGroup($order, $product, $firstEntry, $firstItemData, $totalReceivedBaseQty);
        }

        $warehouseId = (int) $order->warehouse_id;
        $serialOffset = 0;

        foreach ($entries as $e) {
            $item = $e['item'];
            $receivedQty = $e['receivedQty'];

            if ($receivedQty <= 0) {
                if ((float) ($item->received_quantity ?? 0) < (float) $item->quantity) {
                    $allReceived = false;
                }

                continue;
            }

            $this->purchaseRepository->incrementItemReceivedQuantity($item, $receivedQty);
            $newReceived = (float) ($item->received_quantity ?? 0) + $receivedQty;

            $variantForStock = null;
            $variantQtyBeforeReceive = 0;
            $stockReceivedQty = $receivedQty;

            if ($item->variant_id && $product && $product->isVariable()) {
                $variantForStock = ProductVariant::where('id', $item->variant_id)
                    ->where('product_id', $product->id)
                    ->first();
                if ($variantForStock) {
                    $variantQtyBeforeReceive = (int) $variantForStock->stock_quantity;
                    $stockReceivedQty = $receivedQty * $variantForStock->unitMultiplier();
                }
            }

            $effectiveUnitCost = $this->resolveEffectiveUnitCost($item, $order);

            if ($variantForStock) {
                $this->stockService->incrementVariantStockForReturn($variantForStock, $order->warehouse, $stockReceivedQty);
            } else {
                $this->stockService->recordTransaction(
                    $product,
                    $order->warehouse,
                    StockLedger::TYPE_IN,
                    $receivedQty,
                    $effectiveUnitCost,
                    PurchaseOrder::class,
                    $order->id,
                    "Received from PO: {$order->po_number}",
                    $user ? (string) $user->id : null
                );
            }

            $qtyInt = (int) round($stockReceivedQty);

            if (! $hasBatchTracking) {
                $serialsSlice = $allSerials !== [] ? array_slice($allSerials, $serialOffset, $qtyInt) : [];
                $serialOffset += $qtyInt;
                $variantId = $item->variant_id ? (int) $item->variant_id : null;
                $this->processAndInsertSerialsInChunks(
                    (int) $product->id,
                    $warehouseId,
                    null,
                    $variantId,
                    $qtyInt,
                    $serialsSlice,
                    $tenantId,
                    $run,
                    $totalProcessedUnits,
                    $item
                );
            }

            $this->updateCostsAfterReceive($item, $product, $order, $variantForStock, $variantQtyBeforeReceive, $stockReceivedQty);

            if ($newReceived < (float) $item->quantity) {
                $allReceived = false;
            }
        }

        if ($hasBatchTracking && $totalReceivedBaseQty > 0 && $createdBatch) {
            $this->createBatchGroupSerials($product, $warehouseId, $createdBatch, $firstEntry, $allSerials, (int) round($totalReceivedBaseQty), $tenantId, $run, $totalProcessedUnits);
        }

        return $allReceived;
    }

    protected function resolveUnitMultiplier(PurchaseOrderItem $item, ?Product $product): float
    {
        if ($item->variant_id && $product && $product->isVariable()) {
            $variant = ProductVariant::where('id', $item->variant_id)
                ->where('product_id', $product->id)
                ->with('attributeValues')
                ->first();
            if ($variant) {
                return $variant->unitMultiplier();
            }
        }

        return 1.0;
    }

    /**
     * @param  array{item: PurchaseOrderItem, itemData: array, receivedQty: float}  $firstEntry
     */
    protected function createBatchForGroup(
        PurchaseOrder $order,
        Product $product,
        array $firstEntry,
        array $firstItemData,
        float $totalReceivedBaseQty
    ): ?Batch {
        $manufacturingDate = isset($firstItemData['manufacturing_date']) && $firstItemData['manufacturing_date']
            ? Carbon::parse($firstItemData['manufacturing_date'])
            : null;
        $expiryDate = isset($firstItemData['expiry_date']) && $firstItemData['expiry_date']
            ? Carbon::parse($firstItemData['expiry_date'])
            : null;
        $batchNotes = $firstItemData['batch_notes'] ?? null;
        $batchConfig = $product->attributes['batch_tracking'] ?? [];

        if (isset($batchConfig['auto_calculate_expiry']) && $batchConfig['auto_calculate_expiry'] && $manufacturingDate && ! $expiryDate) {
            $defaultExpiryDays = isset($batchConfig['default_expiry_days']) ? (int) $batchConfig['default_expiry_days'] : 365;
            $expiryDate = $manufacturingDate->copy()->addDays($defaultExpiryDays);
        }

        $batchConfigForBatch = [
            'batch_number_prefix' => $batchConfig['batch_number_prefix'] ?? null,
            'batch_number_format' => $batchConfig['batch_number_format'] ?? null,
            'default_expiry_days' => $batchConfig['default_expiry_days'] ?? null,
            'expiry_warning_days' => $batchConfig['expiry_warning_days'] ?? null,
            'default_expiry_date' => $batchConfig['default_expiry_date'] ?? null,
            'require_batch_on_purchase' => $batchConfig['require_batch_on_purchase'] ?? false,
            'require_batch_on_sale' => $batchConfig['require_batch_on_sale'] ?? false,
        ];

        $batchNumberFromForm = isset($firstItemData['batch_number']) && trim((string) $firstItemData['batch_number']) !== ''
            ? trim((string) $firstItemData['batch_number'])
            : null;

        $firstItem = $firstEntry['item'];
        $unitCost = $this->resolveEffectiveUnitCost($firstItem, $order);
        $variantId = $firstItem->variant_id ? (int) $firstItem->variant_id : null;
        $variant = null;
        if ($variantId && (! $product->isVariable() || ! ($variant = ProductVariant::where('id', $variantId)->where('product_id', $product->id)->first()))) {
            $variantId = null;
        }

        $sellingPrice = $firstItem->selling_price !== null
            ? (float) $firstItem->selling_price
            : ($variant && $variant->price !== null
                ? (float) $variant->price
                : ($product->selling_price !== null ? (float) $product->selling_price : null));
        $wholesaleSellingPrice = $firstItem->wholesale_selling_price !== null
            ? (float) $firstItem->wholesale_selling_price
            : ($variant && $variant->wholesale_price !== null
                ? (float) $variant->wholesale_price
                : ($product->wholesale_selling_price !== null ? (float) $product->wholesale_selling_price : null));
        $totalCost = round($totalReceivedBaseQty * $unitCost, 2);

        $batchNumber = $batchNumberFromForm ?? $this->batchService->generateBatchNumber($product, $order->warehouse);
        $pricingCalculator = app(PurchasePricingCalculator::class);
        $lotProfitMargin = $pricingCalculator->calculateMarginFromSellingPrice((float) $unitCost, $sellingPrice)
            ?? ($firstItem->profit_margin !== null ? (float) $firstItem->profit_margin : null);

        return $this->batchService->createOrUpdateBatch(
            $product,
            $order->warehouse,
            $totalReceivedBaseQty,
            $unitCost,
            $batchNumber,
            $manufacturingDate,
            $expiryDate,
            PurchaseOrder::class,
            $order->id,
            $batchNotes,
            $batchConfigForBatch,
            $sellingPrice,
            $variantId,
            $wholesaleSellingPrice,
            $lotProfitMargin
        );
    }

    /**
     * @param  array{item: PurchaseOrderItem, itemData: array, receivedQty: float}  $firstEntry
     * @param  array<int, string>  $allSerials
     */
    protected function createBatchGroupSerials(
        Product $product,
        int $warehouseId,
        Batch $batch,
        array $firstEntry,
        array $allSerials,
        int $qtyInt,
        ?string $tenantId,
        ?PurchaseOrderReceiveRun $run = null,
        int &$totalProcessedUnits = 0
    ): void {
        $firstItem = $firstEntry['item'];
        $variantId = $batch->variant_id ? (int) $batch->variant_id : null;
        $batchId = (int) $batch->id;

        $this->processAndInsertSerialsInChunks(
            (int) $product->id,
            $warehouseId,
            $batchId,
            $variantId,
            $qtyInt,
            $allSerials,
            $tenantId,
            $run,
            $totalProcessedUnits,
            $firstItem
        );
    }

    /**
     * High performance chunked bulk generator & upsert for serial numbers (in batches of 2,000)
     *
     * @param  array<int, string>  $explicitSerials
     */
    protected function processAndInsertSerialsInChunks(
        int $productId,
        int $warehouseId,
        ?int $batchId,
        ?int $variantId,
        int $totalQty,
        array $explicitSerials,
        ?string $tenantId,
        ?PurchaseOrderReceiveRun $run,
        int &$totalProcessedUnits,
        ?PurchaseOrderItem $itemForPreview = null
    ): void {
        if ($totalQty <= 0) {
            return;
        }

        $tenant = $tenantId ?? (string) tenant('id');
        $chunkSize = 2000;
        $timePart = now()->format('ymd');
        $runSeed = strtoupper(substr(md5(uniqid((string) mt_rand(), true)), 0, 4));
        $isExplicit = ! empty($explicitSerials);
        $collectedSerials = [];
        $isSqlite = DB::getDriverName() === 'sqlite';

        for ($offset = 0; $offset < $totalQty; $offset += $chunkSize) {
            $currentChunkSize = min($chunkSize, $totalQty - $offset);
            $rows = [];
            $seenInChunk = [];
            $nowTimestamp = now();

            if ($isExplicit) {
                $chunkSerials = array_slice($explicitSerials, $offset, $currentChunkSize);
            } else {
                $chunkSerials = [];
                for ($i = 0; $i < $currentChunkSize; $i++) {
                    $seqPart = str_pad((string) ($offset + $i + 1), 7, '0', STR_PAD_LEFT);
                    $randPart = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
                    $chunkSerials[] = $timePart.$runSeed.$seqPart.$randPart;
                }
            }

            foreach ($chunkSerials as $s) {
                $s = trim((string) $s);
                if ($s !== '' && ! isset($seenInChunk[$s])) {
                    $seenInChunk[$s] = true;
                    $rows[] = [
                        'tenant_id' => $tenant,
                        'product_id' => $productId,
                        'variant_id' => $variantId,
                        'warehouse_id' => $warehouseId,
                        'batch_id' => $batchId,
                        'serial_number' => $s,
                        'status' => ProductSerial::STATUS_AVAILABLE,
                        'created_at' => $nowTimestamp,
                        'updated_at' => $nowTimestamp,
                    ];

                    $collectedSerials[] = $s;
                }
            }

            if (! empty($rows)) {
                if ($isSqlite) {
                    foreach ($rows as $row) {
                        ProductSerial::updateOrCreate(
                            [
                                'tenant_id' => $row['tenant_id'],
                                'product_id' => $row['product_id'],
                                'serial_number' => $row['serial_number'],
                            ],
                            [
                                'warehouse_id' => $row['warehouse_id'],
                                'batch_id' => $row['batch_id'],
                                'variant_id' => $row['variant_id'],
                                'status' => $row['status'],
                            ]
                        );
                    }
                } else {
                    ProductSerial::upsert(
                        $rows,
                        ['tenant_id', 'product_id', 'serial_number'],
                        ['warehouse_id', 'batch_id', 'variant_id', 'status', 'updated_at']
                    );
                }
            }

            $totalProcessedUnits += $currentChunkSize;
            if ($run) {
                $run->update(['processed_serial_units' => $totalProcessedUnits]);
            }

            unset($rows, $chunkSerials);
            if (($offset % 10000) === 0) {
                gc_collect_cycles();
            }
        }

        if ($itemForPreview && ! empty($collectedSerials)) {
            $serialImeiToStore = implode("\n", $collectedSerials);
            $existingSerial = trim((string) ($itemForPreview->serial_imei ?? ''));
            $combined = $existingSerial !== '' ? $existingSerial."\n".$serialImeiToStore : $serialImeiToStore;
            $this->purchaseRepository->updateOrderItem($itemForPreview, ['serial_imei' => $combined]);
        }
    }

    protected function updateCostsAfterReceive(PurchaseOrderItem $item, ?Product $product, PurchaseOrder $order, ?ProductVariant $variantForStock, int $variantQtyBeforeReceive, float $stockReceivedQty): void
    {
        if (! $product || ! $product->track_inventory || (float) $item->unit_cost < 0) {
            return;
        }

        $effectiveCost = $this->resolveEffectiveUnitCost($item, $order);
        $pricingCalculator = app(PurchasePricingCalculator::class);

        if ($variantForStock) {
            $method = strtolower((string) ($product->inventory_method ?? 'fifo'));
            $finalVariantCost = $effectiveCost;
            if ($method === 'average') {
                $recv = max(0, (int) round($stockReceivedQty));
                $oldCost = (float) ($variantForStock->cost ?? 0);
                $denom = $variantQtyBeforeReceive + $recv;
                $finalVariantCost = $denom > 0 ? round((($oldCost * $variantQtyBeforeReceive) + ($effectiveCost * $recv)) / $denom, 2) : $effectiveCost;
            }

            $variantUpdates = ['cost' => $finalVariantCost];
            $targetVariantPrice = $item->selling_price !== null
                ? (float) $item->selling_price
                : ($variantForStock->price !== null ? (float) $variantForStock->price : null);

            if ($item->selling_price !== null) {
                $variantUpdates['price'] = (float) $item->selling_price;
            }
            if ($item->wholesale_selling_price !== null) {
                $variantUpdates['wholesale_price'] = (float) $item->wholesale_selling_price;
            }
            if ($targetVariantPrice !== null && PurchasePricingCalculator::tableHasProfitMarginColumn($variantForStock->getTable(), $variantForStock->getConnectionName())) {
                $variantUpdates['profit_margin'] = $pricingCalculator->calculateMarginFromSellingPrice($finalVariantCost, $targetVariantPrice)
                    ?? ($item->profit_margin !== null ? (float) $item->profit_margin : null);
            }

            $variantForStock->update($variantUpdates);

            return;
        }

        $method = strtolower((string) ($product->inventory_method ?? 'fifo'));

        // Re-fetch so the optimistic-lock version matches the row that the stock
        // movement above just incremented (avoid StaleModelException).
        $freshProduct = $this->inventoryRepository->findProductById($product->id);
        if (! $freshProduct) {
            return;
        }

        $finalProductCost = $method === 'average'
            ? (float) $this->stockService->calculateAverageCost($freshProduct, $order->warehouse)
            : $effectiveCost;

        $productUpdates = ['cost_price' => $finalProductCost];
        $targetProductPrice = $item->selling_price !== null
            ? (float) $item->selling_price
            : ($freshProduct->selling_price !== null ? (float) $freshProduct->selling_price : null);

        if ($item->selling_price !== null) {
            $productUpdates['selling_price'] = (float) $item->selling_price;
        }
        if ($item->wholesale_selling_price !== null) {
            $productUpdates['wholesale_selling_price'] = (float) $item->wholesale_selling_price;
        }
        if ($targetProductPrice !== null && PurchasePricingCalculator::tableHasProfitMarginColumn($freshProduct->getTable(), $freshProduct->getConnectionName())) {
            $productUpdates['profit_margin'] = $pricingCalculator->calculateMarginFromSellingPrice($finalProductCost, $targetProductPrice)
                ?? ($item->profit_margin !== null ? (float) $item->profit_margin : null);
        }

        $this->productRepository->update($freshProduct, $productUpdates);
    }

    /**
     * Calculate effective unit cost accounting for line-level and order-level discounts.
     */
    protected function resolveEffectiveUnitCost(PurchaseOrderItem $item, PurchaseOrder $order): float
    {
        $qty = (float) $item->quantity;
        if ($qty <= 0) {
            return (float) $item->unit_cost;
        }

        $unitCost = (float) $item->unit_cost;
        $lineSubtotal = (float) ($item->subtotal > 0 ? $item->subtotal : ($qty * $unitCost));
        $lineDiscount = (float) ($item->discount_amount ?? (($lineSubtotal * (float) ($item->discount_rate ?? 0)) / 100));
        $lineNet = max(0, $lineSubtotal - $lineDiscount);

        $orderDiscount = (float) ($order->discount_amount ?? 0);

        if ($orderDiscount > 0) {
            $items = $order->relationLoaded('items') ? $order->items : $order->items()->get();

            if (($order->discount_type ?? 'flat') === 'flat') {
                $totalOrderQty = (float) $items->sum('quantity');
                if ($totalOrderQty > 0) {
                    $allocatedOrderDiscount = ((float) $orderDiscount / $totalOrderQty) * $qty;
                    $effectiveLineTotal = max(0, $lineNet - $allocatedOrderDiscount);

                    return round($effectiveLineTotal / $qty, 4);
                }
            } else {
                $totalItemsNet = 0.0;
                foreach ($items as $orderItem) {
                    $iQty = (float) $orderItem->quantity;
                    $iSub = (float) ($orderItem->subtotal > 0 ? $orderItem->subtotal : ($iQty * (float) $orderItem->unit_cost));
                    $iDisc = (float) ($orderItem->discount_amount ?? (($iSub * (float) ($orderItem->discount_rate ?? 0)) / 100));
                    $totalItemsNet += max(0, $iSub - $iDisc);
                }

                if ($totalItemsNet > 0) {
                    $allocatedOrderDiscount = ($lineNet / $totalItemsNet) * $orderDiscount;
                    $effectiveLineTotal = max(0, $lineNet - $allocatedOrderDiscount);

                    return round($effectiveLineTotal / $qty, 4);
                }
            }
        }

        return round($lineNet / $qty, 4);
    }

    protected function assertTenantOwnership(PurchaseOrder $order): void
    {
        $tenantId = $this->tenantId();
        if ($tenantId !== null && (string) $order->tenant_id !== (string) $tenantId) {
            throw new RuntimeException('Purchase order does not belong to the current tenant.');
        }
    }

    protected function logAuditEvent(string $action, string $description, PurchaseOrder $order, ?User $user = null): void
    {
        try {
            AuditLog::log(
                $action,
                PurchaseOrder::class,
                $order->id,
                $order->po_number,
                ['status' => $order->getOriginal('status') ?? null],
                ['status' => $order->status ?? null],
                $description
            );
        } catch (\Throwable $e) {
            Log::warning("PurchaseReceiveService: Audit log write failed for {$action}: ".$e->getMessage());
        }
    }

    protected function tenantId(): ?string
    {
        return function_exists('tenant') ? tenant('id') : null;
    }
}
