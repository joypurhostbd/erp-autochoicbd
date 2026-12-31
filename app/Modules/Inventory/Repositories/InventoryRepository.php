<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Repositories;

use App\Modules\Inventory\Contracts\InventoryRepositoryInterface;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductSerial;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class InventoryRepository implements InventoryRepositoryInterface
{
    public function findWarehouseById(int|string $id): ?Warehouse
    {
        return Warehouse::find($id);
    }

    public function listWarehouses(bool $activeOnly = true): Collection
    {
        $query = Warehouse::query();
        if ($activeOnly) {
            $query->where('is_active', true);
        }

        return $query->orderBy('name')->get();
    }

    public function searchWarehouses(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = Warehouse::query();

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%");
            });
        }

        if (isset($filters['is_active']) && $filters['is_active'] !== '' && $filters['is_active'] !== null) {
            $query->where('is_active', (bool) $filters['is_active']);
        }

        return $query->orderBy('name')->paginate($perPage);
    }

    public function getWarehouseSummaryStats(): array
    {
        return [
            'totalWarehouses' => Warehouse::count(),
            'activeWarehouses' => Warehouse::where('is_active', true)->count(),
            'defaultWarehouse' => Warehouse::where('is_default', true)->first(),
            'totalStockLedgers' => StockLedger::distinct('warehouse_id')->count('warehouse_id'),
        ];
    }

    public function createWarehouse(array $data): Warehouse
    {
        return Warehouse::create($data);
    }

    public function updateWarehouse(Warehouse $warehouse, array $data): Warehouse
    {
        $warehouse->update($data);

        return $warehouse->fresh();
    }

    public function deleteWarehouse(Warehouse $warehouse): bool
    {
        return (bool) $warehouse->delete();
    }

    public function getStockLedger(int|string $productId, ?int $warehouseId = null, int $perPage = 20): LengthAwarePaginator
    {
        $query = StockLedger::where('product_id', $productId)->with(['warehouse', 'product', 'batch']);

        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        return $query->orderBy('id', 'desc')->paginate($perPage);
    }

    public function searchStockLedger(array $filters = [], int $perPage = 25): LengthAwarePaginator
    {
        $query = StockLedger::query()->with(['product', 'warehouse', 'batch', 'creator']);

        if (! empty($filters['product_id'])) {
            $query->where('product_id', $filters['product_id']);
        }
        if (! empty($filters['warehouse_id'])) {
            $query->where('warehouse_id', $filters['warehouse_id']);
        }
        if (! empty($filters['transaction_type'])) {
            $query->where('transaction_type', $filters['transaction_type']);
        }

        return $query->latest()->paginate(min($perPage, 100));
    }

    public function findProductById(int|string $id): ?Product
    {
        return Product::find($id);
    }

    public function findLastAdjustmentByPrefix(string $prefix): ?StockLedger
    {
        return StockLedger::where('transaction_type', StockLedger::TYPE_ADJUSTMENT)
            ->where('notes', 'like', "Reference: {$prefix}%")
            ->orderBy('notes', 'desc')
            ->first();
    }

    public function findAdjustmentById(int|string $id): ?StockLedger
    {
        return StockLedger::where('transaction_type', StockLedger::TYPE_ADJUSTMENT)
            ->find($id);
    }

    public function deleteStockLedger(StockLedger $ledger): bool
    {
        return (bool) $ledger->delete();
    }

    public function updateStockLedgerDate(StockLedger $ledger, string $datetime): void
    {
        $ledger->update(['transaction_date' => $datetime]);
    }

    public function updateProductStock(Product $product, float|int $stockQuantity): void
    {
        $product->update(['stock_quantity' => $stockQuantity]);
    }

    public function getLowStockProducts(?int $warehouseId = null): Collection
    {
        $query = Product::where('is_active', true)
            ->whereNotNull('min_stock_level')
            ->whereColumn('stock_quantity', '<=', 'min_stock_level')
            ->with(['category', 'warehouse']);

        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        return $query->get();
    }

    public function findBatchById(int|string $id): ?Batch
    {
        return Batch::find($id);
    }

    public function recordStockMovement(array $data): StockLedger
    {
        return DB::transaction(function () use ($data) {
            $productId = $data['product_id'] ?? null;
            if ($productId) {
                // Concurrency lock on product row (Phase 7 Concurrency Hardening)
                $product = Product::where('id', $productId)->lockForUpdate()->first();
                if ($product) {
                    $currentQty = (float) ($product->stock_quantity ?? 0);
                    $movementQty = (float) ($data['quantity'] ?? 0);
                    $type = $data['transaction_type'] ?? StockLedger::TYPE_ADJUSTMENT;

                    if ($type === StockLedger::TYPE_IN) {
                        $newQty = $currentQty + abs($movementQty);
                    } elseif ($type === StockLedger::TYPE_OUT) {
                        $newQty = $currentQty - abs($movementQty);
                        if ($newQty < 0) {
                            throw new \RuntimeException("Insufficient stock for product '{$product->name}'. Available: {$currentQty}, requested: ".abs($movementQty));
                        }
                    } else {
                        $newQty = $currentQty + $movementQty;
                        if ($newQty < 0) {
                            throw new \RuntimeException("Adjustment would result in negative stock for product '{$product->name}'. Current: {$currentQty}, adjustment: {$movementQty}");
                        }
                    }

                    $unitCost = (float) ($data['unit_cost'] ?? $product->cost_price ?? 0);
                    $data['balance_quantity'] = $newQty;
                    $data['balance_cost'] = max(0.0, $newQty * $unitCost);

                    $product->update(['stock_quantity' => $newQty]);
                }
            }

            if (isset($data['total_cost'])) {
                $data['total_cost'] = abs((float) $data['total_cost']);
            } elseif (isset($data['quantity'], $data['unit_cost'])) {
                $data['total_cost'] = abs((float) $data['quantity']) * (float) $data['unit_cost'];
            }

            $data['inventory_method'] = strtolower((string) ($data['inventory_method'] ?? $product?->inventory_method ?? 'fifo'));
            if (! in_array($data['inventory_method'], ['fifo', 'lifo', 'average'], true)) {
                $data['inventory_method'] = 'fifo';
            }

            return StockLedger::create($data);
        });
    }

    public function stockMovementExists(int|string $productId, int|string $referenceId, string $referenceType, string $transactionType): bool
    {
        return StockLedger::where('product_id', $productId)
            ->where('reference_id', $referenceId)
            ->where('reference_type', $referenceType)
            ->where('transaction_type', $transactionType)
            ->exists();
    }

    public function lockProductForUpdate(int|string $productId): ?Product
    {
        return Product::where('id', $productId)->lockForUpdate()->first();
    }

    public function getWarehouseBalance(int|string $productId, int|string $warehouseId): float
    {
        $last = StockLedger::where('product_id', $productId)
            ->where('warehouse_id', $warehouseId)
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc')
            ->first();

        return $last ? (float) $last->balance_quantity : 0.0;
    }

    public function recordTransferLedger(array $data): StockLedger
    {
        return DB::transaction(function () use ($data) {
            $productId = $data['product_id'] ?? null;
            if ($productId) {
                $product = Product::where('id', $productId)->lockForUpdate()->first();
                if ($product) {
                    $movementQty = (float) ($data['quantity'] ?? 0);
                    $currentQty = (float) ($product->stock_quantity ?? 0);
                    $product->update(['stock_quantity' => $currentQty + $movementQty]);
                }
            }

            return StockLedger::create($data);
        });
    }

    public function findSerialsByNumbers(array $serialNumbers, int|string $productId): Collection
    {
        return ProductSerial::where('product_id', $productId)
            ->whereIn('serial_number', $serialNumbers)
            ->get();
    }

    public function moveSerialsToWarehouse(array $serialIds, int|string $warehouseId, ?int $batchId = null): void
    {
        if (empty($serialIds)) {
            return;
        }

        ProductSerial::whereIn('id', $serialIds)
            ->update([
                'warehouse_id' => $warehouseId,
                'batch_id' => $batchId,
            ]);
    }

    public function receiveBatchAtWarehouse(
        int|string $productId,
        int|string $warehouseId,
        string $batchNumber,
        float $quantity,
        float $unitCost,
        ?string $expiryDate = null,
        ?string $manufacturingDate = null,
        ?int $variantId = null,
    ): Batch {
        $batch = Batch::firstOrNew([
            'tenant_id' => tenant('id'),
            'product_id' => $productId,
            'variant_id' => $variantId,
            'warehouse_id' => $warehouseId,
            'batch_number' => trim($batchNumber),
            'reference_type' => null,
            'reference_id' => null,
        ]);

        if (! $batch->exists) {
            $batch->tenant_id = tenant('id');
            $batch->expiry_date = $expiryDate ? Carbon::parse($expiryDate) : null;
            $batch->manufacturing_date = $manufacturingDate ? Carbon::parse($manufacturingDate) : null;
            $batch->received_date = now();
            $batch->quantity = $quantity;
            $batch->unit_cost = $unitCost;
            $batch->total_cost = $quantity * $unitCost;
        } else {
            $existingQuantity = (float) $batch->quantity;
            $existingCost = (float) $batch->unit_cost;
            $newQuantity = $existingQuantity + $quantity;
            $totalCost = ($existingQuantity * $existingCost) + ($quantity * $unitCost);
            $batch->quantity = $newQuantity;
            $batch->unit_cost = $newQuantity > 0 ? $totalCost / $newQuantity : $unitCost;
            $batch->total_cost = $newQuantity * $batch->unit_cost;
        }

        $batch->save();

        return $batch;
    }

    public function incrementBatchQuantity(int|string $batchId, float $quantity): void
    {
        if ($quantity == 0) {
            return;
        }

        if ($quantity > 0) {
            Batch::where('id', $batchId)->increment('quantity', $quantity);
        } else {
            Batch::where('id', $batchId)->decrement('quantity', abs($quantity));
        }
    }

    public function listTrackedProducts(): Collection
    {
        return Product::where('track_inventory', true)->orderBy('name')->get();
    }

    public function getLowStockProductsList(int $limit = 10): Collection
    {
        return Product::where('track_inventory', true)
            ->whereNotNull('min_stock_level')
            ->whereColumn('stock_quantity', '<=', 'min_stock_level')
            ->orderByRaw('stock_quantity - min_stock_level ASC')
            ->take($limit)
            ->get(['id', 'name', 'sku', 'stock_quantity', 'min_stock_level', 'unit']);
    }

    public function findTrackedProductById(int|string $id): ?Product
    {
        return Product::where('track_inventory', true)->find($id);
    }

    public function searchTrackedProducts(string $search = '', int $limit = 20): Collection
    {
        $query = Product::where('track_inventory', true)
            ->where('is_active', true);

        $trimmed = trim($search);
        if (! empty($trimmed)) {
            $searchLower = mb_strtolower($trimmed);
            $searchPattern = '%'.$searchLower.'%';
            $query->where(function ($q) use ($searchPattern) {
                $q->whereRaw('LOWER(name) LIKE ?', [$searchPattern])
                    ->orWhereRaw('LOWER(COALESCE(sku, \'\')) LIKE ?', [$searchPattern])
                    ->orWhereRaw('LOWER(COALESCE(barcode, \'\')) LIKE ?', [$searchPattern]);
            });

            $query->orderByRaw(
                "CASE 
                    WHEN LOWER(COALESCE(barcode, '')) = ? THEN 1
                    WHEN LOWER(COALESCE(sku, '')) = ? THEN 2
                    WHEN LOWER(name) = ? THEN 3
                    WHEN LOWER(COALESCE(barcode, '')) LIKE ? THEN 4
                    WHEN LOWER(COALESCE(sku, '')) LIKE ? THEN 5
                    ELSE 6
                END ASC",
                [$searchLower, $searchLower, $searchLower, $searchLower.'%', $searchLower.'%']
            );
        }

        return $query->orderBy('name', 'asc')->limit($limit)->get();
    }

    public function queryAdjustments(array $filters = []): Collection
    {
        $query = StockLedger::with(['product', 'warehouse', 'batch'])
            ->where('transaction_type', StockLedger::TYPE_ADJUSTMENT)
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc');

        if (isset($filters['show_deleted'])) {
            if ($filters['show_deleted'] === '1' || $filters['show_deleted'] === 1) {
                $query->where('notes', 'like', 'Reversal of adjustment #%');
            } elseif ($filters['show_deleted'] === '0' || $filters['show_deleted'] === 0) {
                $query->where(function ($q) {
                    $q->whereNull('notes')
                        ->orWhere('notes', 'not like', 'Reversal of adjustment #%');
                });
            }
        }

        if (! empty($filters['product_id'])) {
            $query->where('product_id', $filters['product_id']);
        }

        if (! empty($filters['warehouse_id'])) {
            $query->where('warehouse_id', $filters['warehouse_id']);
        }

        if (! empty($filters['date_from'])) {
            $query->where('transaction_date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->where('transaction_date', '<=', $filters['date_to']);
        }

        if (! empty($filters['search'])) {
            $searchPattern = '%'.mb_strtolower((string) $filters['search']).'%';
            $query->where(function ($q) use ($searchPattern) {
                $q->whereHas('product', function ($q) use ($searchPattern) {
                    $q->whereRaw('LOWER(name) LIKE ?', [$searchPattern])
                        ->orWhereRaw('LOWER(sku) LIKE ?', [$searchPattern]);
                })
                    ->orWhereHas('warehouse', function ($q) use ($searchPattern) {
                        $q->whereRaw('LOWER(name) LIKE ?', [$searchPattern]);
                    })
                    ->orWhereRaw('LOWER(COALESCE(notes, \'\')) LIKE ?', [$searchPattern]);
            });
        }

        return $query->get();
    }

    public function findAdjustmentByIdWithRelations(int|string $id): StockLedger
    {
        if (! is_numeric($id)) {
            abort(404, 'Stock adjustment not found.');
        }

        return StockLedger::with(['product', 'warehouse', 'batch', 'creator'])
            ->where('transaction_type', StockLedger::TYPE_ADJUSTMENT)
            ->findOrFail((int) $id);
    }

    public function findRelatedAdjustments(StockLedger $adjustment): Collection
    {
        if ($adjustment->notes && preg_match('/Reference:\s*([^\n\r]+)/', $adjustment->notes, $matches)) {
            $ref = trim($matches[1]);

            return StockLedger::with(['product', 'warehouse', 'batch', 'creator'])
                ->where('transaction_type', StockLedger::TYPE_ADJUSTMENT)
                ->where('notes', 'like', "%Reference: {$ref}%")
                ->orderBy('id')
                ->get();
        }

        return StockLedger::with(['product', 'warehouse', 'batch', 'creator'])
            ->where('transaction_type', StockLedger::TYPE_ADJUSTMENT)
            ->where('transaction_date', $adjustment->transaction_date)
            ->where('notes', $adjustment->notes)
            ->orderBy('id')
            ->get();
    }

    public function updateAdjustmentNotesAndDate(StockLedger $adjustment, string $notes, string $datetime): void
    {
        $related = StockLedger::where('transaction_type', StockLedger::TYPE_ADJUSTMENT)
            ->where('transaction_date', $adjustment->transaction_date)
            ->where('notes', $adjustment->notes)
            ->get();

        foreach ($related as $adj) {
            $adj->update([
                'notes' => $notes,
                'transaction_date' => $datetime,
            ]);
        }
    }
}
