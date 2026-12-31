<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Actions;

use App\Modules\Inventory\Contracts\InventoryRepositoryInterface;
use App\Modules\Inventory\Dtos\TransferStockDto;
use App\Modules\Inventory\Dtos\TransferStockItemDto;
use App\Modules\Inventory\Events\StockTransferredEvent;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductSerial;
use App\Modules\Reports\Models\AuditLog;
use App\Ship\Abstracts\Actions\Action;
use App\Ship\Services\IdempotencyService;
use App\Ship\Services\OutboxService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class TransferStockAction extends Action
{
    public function __construct(
        protected InventoryRepositoryInterface $inventoryRepository,
        protected ProductRepositoryInterface $productRepository,
        protected StockService $stockService,
        protected OutboxService $outboxService,
        protected IdempotencyService $idempotencyService,
    ) {}

    /**
     * Execute an atomic stock transfer.
     *
     * @return array{reference: string, from_warehouse_id: int, to_warehouse_id: int, out_ledgers: list<StockLedger>, in_ledgers: list<StockLedger>}
     */
    public function run(TransferStockDto $dto): array
    {
        if ($dto->from_warehouse_id === $dto->to_warehouse_id) {
            throw new InvalidArgumentException('Source and destination warehouses cannot be the same.');
        }

        if (empty($dto->items)) {
            throw new InvalidArgumentException('At least one transfer item is required.');
        }

        $result = $this->transaction(function () use ($dto) {
            $fromWarehouse = $this->inventoryRepository->findWarehouseById($dto->from_warehouse_id);
            $toWarehouse = $this->inventoryRepository->findWarehouseById($dto->to_warehouse_id);

            if (! $fromWarehouse) {
                throw new InvalidArgumentException("Source warehouse #{$dto->from_warehouse_id} not found.");
            }
            if (! $toWarehouse) {
                throw new InvalidArgumentException("Destination warehouse #{$dto->to_warehouse_id} not found.");
            }
            if (! $fromWarehouse->is_active) {
                throw new InvalidArgumentException("Source warehouse '{$fromWarehouse->name}' is inactive.");
            }
            if (! $toWarehouse->is_active) {
                throw new InvalidArgumentException("Destination warehouse '{$toWarehouse->name}' is inactive.");
            }

            $reference = $this->resolveReference($dto->reference);
            $eventId = 'stock_transfer_'.$reference;

            // Idempotency: a repeated transfer for the same reference is rejected
            // atomically (the processed_events row commits/rolls back with the transfer).
            if (! $this->idempotencyService->tryProcess($eventId, 'StockTransfer', 'StockTransfer', $reference)) {
                throw new InvalidArgumentException("Stock transfer with reference '{$reference}' has already been processed.");
            }

            $outLedgers = [];
            $inLedgers = [];

            foreach ($dto->items as $item) {
                [$outLedger, $inLedger] = $this->processItem($item, $fromWarehouse, $toWarehouse, $reference, $dto);
                $outLedgers[] = $outLedger;
                $inLedgers[] = $inLedger;
            }

            $this->outboxService->record('StockTransferred', [
                'reference' => $reference,
                'from_warehouse_id' => $fromWarehouse->id,
                'to_warehouse_id' => $toWarehouse->id,
                'transfer_date' => $dto->transfer_date,
                'reason' => $dto->reason,
                'notes' => $dto->notes,
                'items' => array_map(
                    fn (TransferStockItemDto $item) => [
                        'product_id' => $item->product_id,
                        'variant_id' => $item->variant_id,
                        'batch_id' => $item->batch_id,
                        'quantity' => $item->quantity,
                        'serial_numbers' => $item->serial_numbers,
                    ],
                    $dto->items
                ),
            ], 'StockTransfer', $reference);

            AuditLog::log(
                AuditLog::ACTION_OTHER,
                StockLedger::class,
                $outLedgers[0]->id ?? null,
                "Stock Transfer {$reference}",
                null,
                [
                    'reference' => $reference,
                    'from_warehouse_id' => $fromWarehouse->id,
                    'to_warehouse_id' => $toWarehouse->id,
                    'items' => array_map(fn (TransferStockItemDto $i) => $i->toArray(), $dto->items),
                ],
                "Stock transfer {$reference}: ".count($dto->items).' item(s) transferred from '
                    .$fromWarehouse->name.' to '.$toWarehouse->name.'.'
            );

            return [
                'reference' => $reference,
                'from_warehouse_id' => $fromWarehouse->id,
                'to_warehouse_id' => $toWarehouse->id,
                'out_ledgers' => $outLedgers,
                'in_ledgers' => $inLedgers,
            ];
        });

        event(new StockTransferredEvent(
            outLedgers: $result['out_ledgers'],
            inLedgers: $result['in_ledgers'],
            fromWarehouseId: $result['from_warehouse_id'],
            toWarehouseId: $result['to_warehouse_id'],
            reference: $result['reference'],
        ));

        return $result;
    }

    /**
     * @return array{0: StockLedger, 1: StockLedger}
     */
    protected function processItem(TransferStockItemDto $item, Warehouse $from, Warehouse $to, string $reference, TransferStockDto $dto): array
    {
        $product = $this->productRepository->findById($item->product_id);
        if (! $product) {
            throw new InvalidArgumentException("Product with ID {$item->product_id} not found.");
        }
        if (! $product->is_active) {
            throw new InvalidArgumentException("Product '{$product->name}' is archived/inactive and cannot be transferred.");
        }
        if (! $product->track_inventory) {
            throw new InvalidArgumentException("Product '{$product->name}' does not track inventory and cannot be transferred.");
        }

        if ($item->variant_id !== null && ! $product->variants()->where('id', $item->variant_id)->exists()) {
            throw new InvalidArgumentException("Variant #{$item->variant_id} does not belong to product '{$product->name}'.");
        }

        $qty = abs($item->quantity);

        // Concurrency: serialize all transfers of this product on its row before
        // reading any balance, so two concurrent transfers can never over-sell.
        $this->inventoryRepository->lockProductForUpdate($product->id);

        $sourceBalance = $this->inventoryRepository->getWarehouseBalance($product->id, $from->id);
        if ($sourceBalance < $qty) {
            throw new InvalidArgumentException(
                "Insufficient stock for product '{$product->name}' in warehouse '{$from->name}'. Available: {$sourceBalance}, required: {$qty}."
            );
        }
        $destinationBalance = $this->inventoryRepository->getWarehouseBalance($product->id, $to->id);

        $unitCost = $item->unit_cost;
        if ($unitCost === null || $unitCost <= 0) {
            $unitCost = $this->stockService->getUnitCostForQuantity($product, $from, $qty);
        }
        if ($unitCost <= 0) {
            $unitCost = (float) ($product->cost_price ?? 0);
        }

        // Batch identity must be preserved: source batch is reduced, the same
        // batch number is created/merged at the destination warehouse.
        $sourceBatch = null;
        $outBatchId = null;
        $destinationBatchId = null;
        if ($item->batch_id !== null) {
            $sourceBatch = $this->inventoryRepository->findBatchById($item->batch_id);
            if (! $sourceBatch
                || (int) $sourceBatch->product_id !== (int) $product->id
                || (int) $sourceBatch->warehouse_id !== (int) $from->id
            ) {
                throw new InvalidArgumentException("Batch #{$item->batch_id} does not belong to product '{$product->name}' in warehouse '{$from->name}'.");
            }
            if ((float) $sourceBatch->quantity < $qty) {
                throw new InvalidArgumentException(
                    "Insufficient batch quantity for batch '{$sourceBatch->batch_number}'. Available: {$sourceBatch->quantity}, required: {$qty}."
                );
            }
            $outBatchId = $sourceBatch->id;
        }

        // Serial/IMEI units must exist at the source warehouse and stay unique.
        $serialIds = [];
        if (! empty($item->serial_numbers)) {
            $serialNumbers = array_values(array_unique(array_map('trim', $item->serial_numbers)));
            if (count($serialNumbers) != $qty) {
                throw new InvalidArgumentException("Serial numbers count must match transfer quantity for product '{$product->name}'.");
            }
            $serials = $this->inventoryRepository->findSerialsByNumbers($serialNumbers, $product->id);
            if (count($serials) !== count($serialNumbers)) {
                throw new InvalidArgumentException("One or more serial numbers not found for product '{$product->name}'.");
            }
            foreach ($serials as $serial) {
                if ((int) $serial->warehouse_id !== (int) $from->id) {
                    throw new InvalidArgumentException("Serial '{$serial->serial_number}' is not available in warehouse '{$from->name}'.");
                }
                if ($serial->status !== ProductSerial::STATUS_AVAILABLE) {
                    throw new InvalidArgumentException("Serial '{$serial->serial_number}' is not available (status: {$serial->status}).");
                }
            }
            $serialIds = $serials->pluck('id')->all();
        }

        $tenantId = function_exists('tenant') ? tenant('id') : null;
        $transactionDate = $dto->transfer_date ?? now()->toDateString();
        $baseNotes = $this->buildNotes($reference, $dto->reason, $dto->notes);
        $createdBy = Auth::id();
        $inventoryMethod = (string) ($product->inventory_method ?? 'fifo');

        $outData = [
            'tenant_id' => $tenantId,
            'product_id' => $product->id,
            'warehouse_id' => $from->id,
            'batch_id' => $outBatchId,
            'transaction_type' => StockLedger::TYPE_TRANSFER,
            'reference_type' => 'StockTransfer',
            'reference_id' => null,
            'quantity' => -$qty,
            'unit_cost' => $unitCost,
            'total_cost' => $unitCost * $qty,
            'balance_quantity' => $sourceBalance - $qty,
            'balance_cost' => ($sourceBalance - $qty) * $unitCost,
            'inventory_method' => $inventoryMethod,
            'transaction_date' => $transactionDate,
            'notes' => $baseNotes.' | Transfer Out to '.$to->name,
            'created_by' => $createdBy,
        ];

        $inData = [
            'tenant_id' => $tenantId,
            'product_id' => $product->id,
            'warehouse_id' => $to->id,
            'batch_id' => $destinationBatchId,
            'transaction_type' => StockLedger::TYPE_TRANSFER,
            'reference_type' => 'StockTransfer',
            'reference_id' => null,
            'quantity' => $qty,
            'unit_cost' => $unitCost,
            'total_cost' => $unitCost * $qty,
            'balance_quantity' => $destinationBalance + $qty,
            'balance_cost' => ($destinationBalance + $qty) * $unitCost,
            'inventory_method' => $inventoryMethod,
            'transaction_date' => $transactionDate,
            'notes' => $baseNotes.' | Transfer In from '.$from->name,
            'created_by' => $createdBy,
        ];

        if ($sourceBatch) {
            $this->inventoryRepository->incrementBatchQuantity($sourceBatch->id, -$qty);

            $destinationBatch = $this->inventoryRepository->receiveBatchAtWarehouse(
                productId: $product->id,
                warehouseId: $to->id,
                batchNumber: $sourceBatch->batch_number,
                quantity: $qty,
                unitCost: $unitCost,
                expiryDate: $sourceBatch->expiry_date?->toDateString(),
                manufacturingDate: $sourceBatch->manufacturing_date?->toDateString(),
                variantId: $item->variant_id,
            );
            $destinationBatchId = $destinationBatch->id;
            $inData['batch_id'] = $destinationBatchId;
        }

        if (! empty($serialIds)) {
            $this->inventoryRepository->moveSerialsToWarehouse($serialIds, $to->id, $destinationBatchId);
        }

        $outLedger = $this->inventoryRepository->recordTransferLedger($outData);

        // Link the destination entry to the source ledger row of the same transfer.
        $inData['reference_type'] = StockLedger::class;
        $inData['reference_id'] = $outLedger->id;
        $inLedger = $this->inventoryRepository->recordTransferLedger($inData);

        return [$outLedger, $inLedger];
    }

    protected function resolveReference(?string $provided): string
    {
        if (! empty(trim((string) $provided))) {
            return trim((string) $provided);
        }

        // Timestamp + random suffix keeps auto-generated references unique even
        // under concurrency, so the idempotency key can never collide.
        return 'TF-'.now()->format('YmdHis').'-'.strtoupper(substr(uniqid('', true), -4));
    }

    protected function buildNotes(string $reference, ?string $reason, ?string $notes): string
    {
        $parts = ['Reference: '.$reference];

        if (! empty($reason)) {
            $parts[] = 'Reason: '.$reason;
        }
        if (! empty($notes)) {
            $parts[] = $notes;
        }

        return implode(' | ', $parts);
    }

    public function rules(): array
    {
        return [
            'from_warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'to_warehouse_id' => ['required', 'integer', 'exists:warehouses,id', 'different:from_warehouse_id'],
            'items' => ['required_without:product_id', 'array', 'min:1'],
            'items.*.product_id' => ['required_with:items', 'integer', 'exists:products,id'],
            'items.*.variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'items.*.batch_id' => ['nullable', 'integer', 'exists:batches,id'],
            'items.*.quantity' => ['required_with:items', 'numeric', 'gt:0'],
            'items.*.unit_cost' => ['nullable', 'numeric', 'min:0'],
            'items.*.serial_numbers' => ['nullable', 'array'],
            'items.*.serial_numbers.*' => ['nullable', 'string', 'max:255'],
            'product_id' => ['required_without:items', 'integer', 'exists:products,id'],
            'quantity' => ['required_without:items', 'numeric', 'gt:0'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'serial_numbers' => ['nullable', 'array'],
            'transfer_date' => ['nullable', 'date'],
            'reference' => ['nullable', 'string', 'max:100'],
            'reason' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function htmlResponse($result = null): RedirectResponse
    {
        return redirect()
            ->route('inventory.ledger')
            ->with('success', 'Stock transferred successfully. Reference: '.($result['reference'] ?? ''));
    }

    public function jsonResponse($result = null, $status = 201): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Stock transferred successfully.',
            'data' => [
                'reference' => $result['reference'] ?? null,
                'from_warehouse_id' => $result['from_warehouse_id'] ?? null,
                'to_warehouse_id' => $result['to_warehouse_id'] ?? null,
                'out_ledgers' => $result['out_ledgers'] ?? [],
                'in_ledgers' => $result['in_ledgers'] ?? [],
            ],
        ], $status);
    }
}
