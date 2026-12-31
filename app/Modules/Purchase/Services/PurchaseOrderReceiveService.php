<?php

namespace App\Modules\Purchase\Services;

use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Services\BatchService;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductSerial;
use App\Modules\Product\Models\ProductVariant;
use App\Modules\Product\Services\ProductSerialService;
use App\Modules\Purchase\Jobs\ProcessPurchaseOrderReceiveJob;
use App\Modules\Purchase\Jobs\ProcessPurchaseOrderReceiveSerialChunkJob;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Models\PurchaseOrderItem;
use App\Modules\Purchase\Models\PurchaseOrderReceiveRun;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PurchaseOrderReceiveService
{
    public function __construct(
        protected StockService $stockService,
        protected BatchService $batchService
    ) {}

    public function chunkSize(): int
    {
        return max(1, (int) config('app.purchase_order_receive_chunk_size', 500));
    }

    public function asyncThreshold(): int
    {
        return max(1, (int) config('app.purchase_order_receive_async_threshold', 500));
    }

    /**
     * @return array<string, array{product: ?Product, entries: array<int, array{item: PurchaseOrderItem, itemData: array, receivedQty: float}>}>
     */
    public function buildGroups(PurchaseOrder $purchaseOrder, array $validated): array
    {
        $byGroup = [];

        foreach ($validated['items'] as $itemData) {
            $item = $purchaseOrder->items()->findOrFail($itemData['id']);
            $requestedQty = (float) ($itemData['received_quantity'] ?? 0);
            $remainingQty = (float) $item->quantity - (float) ($item->received_quantity ?? 0);
            $receivedQty = min($requestedQty, max(0, $remainingQty));
            $groupKey = $item->product_id.':'.($item->variant_id ?? '');

            if (! isset($byGroup[$groupKey])) {
                $byGroup[$groupKey] = ['product' => $item->product, 'entries' => []];
            }

            $byGroup[$groupKey]['entries'][] = [
                'item' => $item,
                'itemData' => $itemData,
                'receivedQty' => $receivedQty,
            ];
        }

        return $byGroup;
    }

    public function totalReceiveBaseQuantity(array $byGroup): float
    {
        $total = 0.0;

        foreach ($byGroup as $group) {
            $firstEntry = $group['entries'][0] ?? null;
            if (! $firstEntry) {
                continue;
            }

            $product = $group['product'];
            $totalReceivedQty = array_sum(array_column($group['entries'], 'receivedQty'));
            $unitMultiplier = $this->resolveUnitMultiplier($firstEntry['item'], $product);
            $total += $totalReceivedQty * $unitMultiplier;
        }

        return $total;
    }

    public function shouldProcessAsync(array $byGroup): bool
    {
        return $this->totalReceiveBaseQuantity($byGroup) > $this->asyncThreshold();
    }

    public function queueReceive(PurchaseOrder $purchaseOrder, array $validated, ?int $userId): PurchaseOrderReceiveRun
    {
        $run = PurchaseOrderReceiveRun::create([
            'tenant_id' => tenant('id'),
            'purchase_order_id' => $purchaseOrder->id,
            'status' => PurchaseOrderReceiveRun::STATUS_PENDING,
            'payload' => $validated,
            'created_by' => $userId,
        ]);

        ProcessPurchaseOrderReceiveJob::dispatch($run->id, (string) tenant('id'));

        return $run;
    }

    public function processSynchronously(PurchaseOrder $purchaseOrder, array $validated): void
    {
        $byGroup = $this->buildGroups($purchaseOrder, $validated);
        $this->processGroups($purchaseOrder, $byGroup, deferSerials: false);
    }

    public function processRun(PurchaseOrderReceiveRun $run): void
    {
        if (in_array($run->status, [PurchaseOrderReceiveRun::STATUS_COMPLETED, PurchaseOrderReceiveRun::STATUS_FAILED], true)) {
            return;
        }

        $storedTasks = data_get($run->payload, '_serial_tasks');
        if (is_array($storedTasks) && (int) $run->pending_chunks > 0) {
            $this->resumeSerialChunkProcessing($run);

            return;
        }

        if (data_get($run->payload, '_stock_applied') && is_array($storedTasks)) {
            $pendingChunks = $this->countPendingSerialChunks($storedTasks);
            if ($pendingChunks === 0) {
                $run->update(['status' => PurchaseOrderReceiveRun::STATUS_COMPLETED]);

                return;
            }

            $run->update([
                'pending_chunks' => $pendingChunks,
                'total_serial_units' => $this->totalSerialUnits($storedTasks),
            ]);
            $this->resumeSerialChunkProcessing($run);

            return;
        }

        $run->update(['status' => PurchaseOrderReceiveRun::STATUS_PROCESSING]);

        try {
            $purchaseOrder = PurchaseOrder::with(['items.product', 'warehouse'])->findOrFail($run->purchase_order_id);
            $byGroup = $this->buildGroups($purchaseOrder, $run->payload ?? []);
            $serialTasks = $this->processGroups($purchaseOrder, $byGroup, deferSerials: true);

            $payload = $run->payload ?? [];
            $payload['_serial_tasks'] = $serialTasks;
            $payload['_stock_applied'] = true;
            $run->update(['payload' => $payload]);

            $totalSerialUnits = $this->totalSerialUnits($serialTasks);
            $pendingChunks = $this->countPendingSerialChunks($serialTasks);

            if ($pendingChunks === 0) {
                $run->update([
                    'status' => PurchaseOrderReceiveRun::STATUS_COMPLETED,
                    'total_serial_units' => 0,
                    'pending_chunks' => 0,
                    'completed_chunks' => 0,
                    'processed_serial_units' => 0,
                ]);

                return;
            }

            $run->update([
                'total_serial_units' => $totalSerialUnits,
                'pending_chunks' => $pendingChunks,
                'completed_chunks' => 0,
                'processed_serial_units' => 0,
            ]);

            $this->dispatchSerialChunkJob($run, 0);
        } catch (\Throwable $e) {
            Log::error('Purchase order receive run failed', [
                'run_id' => $run->id,
                'purchase_order_id' => $run->purchase_order_id,
                'error' => $e->getMessage(),
            ]);
            $run->markFailed($e->getMessage());
            throw $e;
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $serialTasks
     */
    public function totalSerialUnits(array $serialTasks): int
    {
        $total = 0;

        foreach ($serialTasks as $task) {
            $total += max(0, (int) ($task['count'] ?? 0));
        }

        return $total;
    }

    /**
     * @param  array<int, array<string, mixed>>  $serialTasks
     */
    public function countPendingSerialChunks(array $serialTasks): int
    {
        $chunkSize = $this->chunkSize();
        $total = 0;

        foreach ($serialTasks as $task) {
            $count = (int) ($task['count'] ?? 0);
            if ($count > 0) {
                $total += (int) ceil($count / $chunkSize);
            }
        }

        return $total;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function resolveSerialChunkData(PurchaseOrderReceiveRun $run, int $chunkIndex): ?array
    {
        $serialTasks = data_get($run->payload, '_serial_tasks', []);
        if (! is_array($serialTasks) || $serialTasks === []) {
            return null;
        }

        $chunkSize = $this->chunkSize();
        $globalIndex = 0;

        foreach ($serialTasks as $task) {
            $count = (int) ($task['count'] ?? 0);
            if ($count <= 0) {
                continue;
            }

            $taskChunkCount = (int) ceil($count / $chunkSize);
            if ($chunkIndex < $globalIndex + $taskChunkCount) {
                $indexInTask = $chunkIndex - $globalIndex;
                $offset = $indexInTask * $chunkSize;
                $chunkCount = min($chunkSize, $count - $offset);
                $mode = (string) ($task['mode'] ?? 'auto');
                $provided = is_array($task['provided_serials'] ?? null) ? $task['provided_serials'] : [];

                $chunk = [
                    'product_id' => (int) ($task['product_id'] ?? 0),
                    'warehouse_id' => (int) ($task['warehouse_id'] ?? 0),
                    'batch_id' => isset($task['batch_id']) ? (int) $task['batch_id'] : null,
                    'variant_id' => ! empty($task['variant_id']) ? (int) $task['variant_id'] : null,
                    'mode' => $mode,
                    'count' => $chunkCount,
                ];

                if ($mode === 'provided' && $provided !== []) {
                    $chunk['provided_serials'] = array_slice($provided, $offset, $chunkCount);
                }

                return $chunk;
            }

            $globalIndex += $taskChunkCount;
        }

        return null;
    }

    protected function resumeSerialChunkProcessing(PurchaseOrderReceiveRun $run): void
    {
        if ((int) $run->completed_chunks >= (int) $run->pending_chunks) {
            if ($run->status !== PurchaseOrderReceiveRun::STATUS_COMPLETED) {
                $run->update(['status' => PurchaseOrderReceiveRun::STATUS_COMPLETED]);
            }

            return;
        }

        $this->dispatchSerialChunkJob($run, (int) $run->completed_chunks);
    }

    protected function dispatchSerialChunkJob(PurchaseOrderReceiveRun $run, int $chunkIndex): void
    {
        ProcessPurchaseOrderReceiveSerialChunkJob::dispatch(
            $run->id,
            (string) tenant('id'),
            $chunkIndex
        );
    }

    /**
     * @param  array<string, mixed>  $chunk
     */
    public function processSerialChunk(PurchaseOrderReceiveRun $run, array $chunk): void
    {
        $productId = (int) ($chunk['product_id'] ?? 0);
        $warehouseId = (int) ($chunk['warehouse_id'] ?? 0);
        $batchId = isset($chunk['batch_id']) ? (int) $chunk['batch_id'] : null;
        $variantId = ! empty($chunk['variant_id']) ? (int) $chunk['variant_id'] : null;
        $count = (int) ($chunk['count'] ?? 0);
        $mode = (string) ($chunk['mode'] ?? 'auto');
        $provided = is_array($chunk['provided_serials'] ?? null) ? $chunk['provided_serials'] : [];

        if ($count <= 0 || $productId <= 0 || $warehouseId <= 0) {
            $run->incrementCompletedChunks(0);

            return;
        }

        $serialService = app(ProductSerialService::class);
        $excludeList = [];

        DB::transaction(function () use ($mode, $provided, $count, $productId, $warehouseId, $batchId, $variantId, $serialService, &$excludeList) {
            for ($i = 0; $i < $count; $i++) {
                if ($mode === 'provided') {
                    $serialNumber = trim((string) ($provided[$i] ?? ''));
                    if ($serialNumber === '') {
                        continue;
                    }
                } else {
                    $serialNumber = $serialService->generateUniqueSerial($productId, $excludeList);
                }

                $this->createProductSerialWithRetry($productId, $warehouseId, $batchId, $serialNumber, $excludeList, $variantId);
            }
        });

        $run->incrementCompletedChunks($count);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function processGroups(PurchaseOrder $purchaseOrder, array $byGroup, bool $deferSerials): array
    {
        $allReceived = true;
        $serialTasks = [];

        foreach ($byGroup as $group) {
            $product = $group['product'];
            $entries = $group['entries'];
            $firstEntry = $entries[0];
            $firstItemData = $firstEntry['itemData'];
            $hasBatchTracking = ($product && $product->hasBatchTracking())
                || in_array($product?->inventory_method, ['fifo', 'lifo'], true)
                || ! empty($firstItemData['batch_number']);

            $serialImei = trim((string) ($firstItemData['serial_imei'] ?? $firstEntry['item']->serial_imei ?? ''));
            $allSerials = $serialImei !== '' ? array_values(array_filter(array_map('trim', preg_split('/[\s,]+/', $serialImei)))) : [];
            $totalReceivedQty = array_sum(array_column($entries, 'receivedQty'));
            $unitMultiplier = $this->resolveUnitMultiplier($firstEntry['item'], $product);
            $totalReceivedBaseQty = $totalReceivedQty * $unitMultiplier;

            if (! $hasBatchTracking && $totalReceivedBaseQty > 0 && count($allSerials) === 0 && ! $deferSerials) {
                $serialService = app(ProductSerialService::class);
                $usedSerials = ProductSerial::where('product_id', $product->id)->pluck('serial_number')->all();
                $qtyInt = (int) round($totalReceivedBaseQty);
                for ($u = 0; $u < $qtyInt; $u++) {
                    $allSerials[] = $serialService->generateUniqueSerial($product->id, array_merge($usedSerials, $allSerials));
                }
            }

            if (! $hasBatchTracking && $totalReceivedBaseQty > 0 && count($allSerials) > 0) {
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
                foreach ($entries as $e) {
                    if (($e['item']->received_quantity ?? 0) < $e['item']->quantity) {
                        $allReceived = false;
                    }
                }

                continue;
            }

            $createdBatch = null;
            if ($hasBatchTracking) {
                $createdBatch = $this->createBatchForGroup($purchaseOrder, $product, $firstEntry, $firstItemData, $totalReceivedBaseQty);
            }

            $warehouseId = (int) $purchaseOrder->warehouse_id;
            $serialOffset = 0;

            foreach ($entries as $e) {
                $item = $e['item'];
                $receivedQty = $e['receivedQty'];
                $stockReceivedQty = $receivedQty;

                if ($receivedQty <= 0) {
                    if (($item->received_quantity ?? 0) < $item->quantity) {
                        $allReceived = false;
                    }

                    continue;
                }

                $item->increment('received_quantity', $receivedQty);

                $variantForStock = null;
                $variantQtyBeforeReceive = 0;
                if ($item->variant_id && $product && $product->isVariable()) {
                    $variantForStock = ProductVariant::where('id', $item->variant_id)
                        ->where('product_id', $product->id)
                        ->first();
                    if ($variantForStock) {
                        $variantQtyBeforeReceive = (int) $variantForStock->stock_quantity;
                        $stockReceivedQty = $receivedQty * $variantForStock->unitMultiplier();
                    }
                }

                if ($variantForStock) {
                    $this->stockService->incrementVariantStockForReturn($variantForStock, $purchaseOrder->warehouse, $stockReceivedQty);
                } else {
                    $this->stockService->recordTransaction(
                        $product,
                        $purchaseOrder->warehouse,
                        StockLedger::TYPE_IN,
                        $receivedQty,
                        $item->unit_cost,
                        PurchaseOrder::class,
                        $purchaseOrder->id,
                        "Received from PO: {$purchaseOrder->po_number}"
                    );
                }

                $qtyInt = (int) round($stockReceivedQty);

                if ($hasBatchTracking) {
                    // Serials handled once per group below.
                } elseif ($deferSerials) {
                    if (count($allSerials) > 0) {
                        $serialsSlice = array_slice($allSerials, $serialOffset, $qtyInt);
                        $serialOffset += $qtyInt;
                        if ($serialsSlice !== []) {
                            $serialTasks[] = [
                                'product_id' => (int) $product->id,
                                'warehouse_id' => $warehouseId,
                                'batch_id' => null,
                                'variant_id' => $item->variant_id ? (int) $item->variant_id : null,
                                'mode' => 'provided',
                                'provided_serials' => $serialsSlice,
                                'count' => count($serialsSlice),
                            ];
                        }
                    } else {
                        $serialTasks[] = [
                            'product_id' => (int) $product->id,
                            'warehouse_id' => $warehouseId,
                            'batch_id' => null,
                            'variant_id' => $item->variant_id ? (int) $item->variant_id : null,
                            'mode' => 'auto',
                            'count' => $qtyInt,
                        ];
                    }
                } else {
                    $serialsSlice = array_slice($allSerials, $serialOffset, $qtyInt);
                    $serialOffset += $qtyInt;
                    if (count($serialsSlice) > 0) {
                        $excludeList = [];
                        foreach ($serialsSlice as $idx => $serialNumber) {
                            if ($serialNumber === '') {
                                continue;
                            }
                            $this->createProductSerialWithRetry(
                                (int) $item->product_id,
                                $warehouseId,
                                null,
                                $serialNumber,
                                $excludeList,
                                $item->variant_id ? (int) $item->variant_id : null
                            );
                            $serialsSlice[$idx] = $serialNumber;
                        }
                        $serialImeiToStore = implode("\n", $serialsSlice);
                        $existingSerial = trim((string) ($item->serial_imei ?? ''));
                        $combined = $existingSerial !== '' ? $existingSerial."\n".$serialImeiToStore : $serialImeiToStore;
                        $item->update(['serial_imei' => $combined]);
                    }
                }

                $this->updateCostsAfterReceive($item, $product, $purchaseOrder, $variantForStock, $variantQtyBeforeReceive, $stockReceivedQty);

                if (($item->received_quantity ?? 0) < $item->quantity) {
                    $allReceived = false;
                }
            }

            if ($hasBatchTracking && $totalReceivedBaseQty > 0 && $createdBatch) {
                $qtyInt = (int) round($totalReceivedBaseQty);

                if ($deferSerials) {
                    if (count($allSerials) > 0) {
                        $serialTasks[] = [
                            'product_id' => (int) $product->id,
                            'warehouse_id' => $warehouseId,
                            'batch_id' => (int) $createdBatch->id,
                            'variant_id' => $createdBatch->variant_id ? (int) $createdBatch->variant_id : null,
                            'mode' => 'provided',
                            'provided_serials' => array_slice($allSerials, 0, $qtyInt),
                            'count' => min($qtyInt, count($allSerials)),
                        ];
                    } else {
                        $serialTasks[] = [
                            'product_id' => (int) $product->id,
                            'warehouse_id' => $warehouseId,
                            'batch_id' => (int) $createdBatch->id,
                            'variant_id' => $createdBatch->variant_id ? (int) $createdBatch->variant_id : null,
                            'mode' => 'auto',
                            'count' => $qtyInt,
                        ];
                    }
                } else {
                    $this->createBatchGroupSerials($product, $warehouseId, $createdBatch, $firstEntry, $allSerials, $qtyInt);
                }
            }
        }

        if ($allReceived) {
            $purchaseOrder->update([
                'status' => PurchaseOrder::STATUS_RECEIVED,
                'received_date' => now(),
            ]);
        } else {
            $purchaseOrder->update([
                'status' => PurchaseOrder::STATUS_PARTIALLY_RECEIVED,
            ]);
        }

        return $serialTasks;
    }

    protected function resolveUnitMultiplier($item, $product): float
    {
        if (($item->variant_id ?? null) && $product && $product->isVariable()) {
            $variantForMultiplier = ProductVariant::where('id', $item->variant_id)
                ->where('product_id', $product->id)
                ->with('attributeValues')
                ->first();
            if ($variantForMultiplier) {
                return $variantForMultiplier->unitMultiplier();
            }
        }

        return 1.0;
    }

    protected function createBatchForGroup(
        PurchaseOrder $purchaseOrder,
        $product,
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

        if ($batchNumberFromForm === null || $batchNumberFromForm === '') {
            $existingBatch = Batch::where('product_id', $product->id)
                ->where('warehouse_id', $purchaseOrder->warehouse_id)
                ->where('reference_type', PurchaseOrder::class)
                ->where('reference_id', $purchaseOrder->id)
                ->orderByDesc('id')
                ->first();
            if ($existingBatch) {
                $batchNumberFromForm = $existingBatch->batch_number;
            }
        }

        $qtyInt = (int) round($totalReceivedBaseQty);

        // Price the batch from the PO line that brought it in, so units received at one price
        // keep that price when a later PO receives the same product at a different one.
        $sellingPrice = $firstEntry['item']->selling_price !== null
            ? (float) $firstEntry['item']->selling_price
            : null;
        $wholesalePrice = $firstEntry['item']->wholesale_selling_price !== null
            ? (float) $firstEntry['item']->wholesale_selling_price
            : null;

        // Groups are keyed by product + variant, so every entry here is the same variant.
        $variantId = $firstEntry['item']->variant_id ? (int) $firstEntry['item']->variant_id : null;
        $pricingCalculator = app(PurchasePricingCalculator::class);
        $lotProfitMargin = $pricingCalculator->calculateMarginFromSellingPrice((float) $firstEntry['item']->unit_cost, $sellingPrice)
            ?? ($firstEntry['item']->profit_margin !== null ? (float) $firstEntry['item']->profit_margin : null);

        return $this->batchService->createOrUpdateBatch(
            $product,
            $purchaseOrder->warehouse,
            $qtyInt,
            $firstEntry['item']->unit_cost,
            $batchNumberFromForm,
            $manufacturingDate,
            $expiryDate,
            PurchaseOrder::class,
            $purchaseOrder->id,
            $batchNotes,
            $batchConfigForBatch,
            $sellingPrice,
            $variantId,
            $wholesalePrice,
            $lotProfitMargin
        );
    }

    protected function createBatchGroupSerials($product, int $warehouseId, Batch $createdBatch, array $firstEntry, array $allSerials, int $qtyInt): void
    {
        $firstItem = $firstEntry['item'];

        if (count($allSerials) > 0) {
            $serialsToStore = array_slice($allSerials, 0, $qtyInt);
            $excludeList = [];
            foreach ($serialsToStore as $idx => $serialNumber) {
                if ($serialNumber === '') {
                    continue;
                }
                $sn = $serialNumber;
                $this->createProductSerialWithRetry(
                    (int) $product->id,
                    $warehouseId,
                    (int) $createdBatch->id,
                    $sn,
                    $excludeList,
                    $createdBatch->variant_id ? (int) $createdBatch->variant_id : null
                );
                $serialsToStore[$idx] = $sn;
            }
            if ($qtyInt <= $this->asyncThreshold()) {
                $serialImeiToStore = implode("\n", $serialsToStore);
                $existingSerial = trim((string) ($firstItem->serial_imei ?? ''));
                $combined = $existingSerial !== '' ? $existingSerial."\n".$serialImeiToStore : $serialImeiToStore;
                $firstItem->update(['serial_imei' => $combined]);
            }
        } else {
            $serialService = app(ProductSerialService::class);
            $usedSerials = ProductSerial::where('product_id', $product->id)->pluck('serial_number')->all();
            $serialsToStore = [];
            for ($u = 0; $u < $qtyInt; $u++) {
                $sn = $serialService->generateUniqueSerial($product->id, array_merge($usedSerials, $serialsToStore));
                $this->createProductSerialWithRetry(
                    (int) $product->id,
                    $warehouseId,
                    (int) $createdBatch->id,
                    $sn,
                    $serialsToStore,
                    $createdBatch->variant_id ? (int) $createdBatch->variant_id : null
                );
            }
            if ($qtyInt <= $this->asyncThreshold()) {
                $serialImeiToStore = implode("\n", $serialsToStore);
                $existingSerial = trim((string) ($firstItem->serial_imei ?? ''));
                $combined = $existingSerial !== '' ? $existingSerial."\n".$serialImeiToStore : $serialImeiToStore;
                $firstItem->update(['serial_imei' => $combined]);
            }
        }
    }

    protected function updateCostsAfterReceive($item, $product, PurchaseOrder $purchaseOrder, $variantForStock, int $variantQtyBeforeReceive, float $stockReceivedQty): void
    {
        if (! $item->product->track_inventory || (float) $item->unit_cost < 0) {
            return;
        }

        $pricingCalculator = app(PurchasePricingCalculator::class);

        if ($variantForStock) {
            $method = strtolower((string) ($item->product->inventory_method ?? 'fifo'));
            $finalVariantCost = (float) $item->unit_cost;
            if ($method === 'average') {
                $recv = max(0, (int) round($stockReceivedQty));
                $oldCost = (float) ($variantForStock->cost ?? 0);
                $newUnit = (float) $item->unit_cost;
                $denom = $variantQtyBeforeReceive + $recv;
                if ($denom > 0) {
                    $finalVariantCost = round((($oldCost * $variantQtyBeforeReceive) + ($newUnit * $recv)) / $denom, 2);
                }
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

        $method = strtolower((string) ($item->product->inventory_method ?? 'fifo'));
        $finalProductCost = $method === 'average'
            ? (float) $this->stockService->calculateAverageCost($item->product, $purchaseOrder->warehouse)
            : (float) $item->unit_cost;

        $productUpdates = ['cost_price' => $finalProductCost];
        $targetProductPrice = $item->selling_price !== null
            ? (float) $item->selling_price
            : ($item->product->selling_price !== null ? (float) $item->product->selling_price : null);

        if ($item->selling_price !== null) {
            $productUpdates['selling_price'] = (float) $item->selling_price;
        }
        if ($item->wholesale_selling_price !== null) {
            $productUpdates['wholesale_selling_price'] = (float) $item->wholesale_selling_price;
        }
        if ($targetProductPrice !== null && PurchasePricingCalculator::tableHasProfitMarginColumn($item->product->getTable(), $item->product->getConnectionName())) {
            $productUpdates['profit_margin'] = $pricingCalculator->calculateMarginFromSellingPrice($finalProductCost, $targetProductPrice)
                ?? ($item->profit_margin !== null ? (float) $item->profit_margin : null);
        }

        $item->product->update($productUpdates);
    }

    public function createProductSerialWithRetry(int $productId, int $warehouseId, ?int $batchId, string &$serialNumber, array &$excludeList, ?int $variantId = null): void
    {
        $serialService = app(ProductSerialService::class);
        $maxAttempts = 5;
        $conn = (new ProductSerial)->getConnection();

        for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
            $savepoint = 'sp_serial_retry_'.$attempt;
            $conn->getPdo()->exec("SAVEPOINT {$savepoint}");

            try {
                ProductSerial::create([
                    'tenant_id' => tenant('id'),
                    'product_id' => $productId,
                    // Which variant this unit is; null for simple products. Needed so a
                    // scanned serial can be priced and costed as the right variant.
                    'variant_id' => $variantId,
                    'serial_number' => $serialNumber,
                    'status' => ProductSerial::STATUS_AVAILABLE,
                    'warehouse_id' => $warehouseId,
                    'batch_id' => $batchId,
                ]);
                $conn->getPdo()->exec("RELEASE SAVEPOINT {$savepoint}");
                $excludeList[] = $serialNumber;

                return;
            } catch (QueryException $e) {
                $conn->getPdo()->exec("ROLLBACK TO SAVEPOINT {$savepoint}");
                $isUniqueViolation = $e->getCode() === '23505'
                    || (isset($e->errorInfo[0]) && (int) $e->errorInfo[0] === 23505)
                    || str_contains($e->getMessage(), 'duplicate key')
                    || str_contains($e->getMessage(), 'Unique violation');

                if (! $isUniqueViolation) {
                    throw $e;
                }

                $serialNumber = $serialService->generateUniqueSerial($productId, $excludeList);
                $excludeList[] = $serialNumber;
            }
        }

        throw new \RuntimeException('Failed to create unique serial after '.$maxAttempts.' attempts.');
    }
}
