<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Contracts;

use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductSerial;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface InventoryRepositoryInterface
{
    public function findWarehouseById(int|string $id): ?Warehouse;

    public function listWarehouses(bool $activeOnly = true): Collection;

    public function searchWarehouses(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function getWarehouseSummaryStats(): array;

    public function createWarehouse(array $data): Warehouse;

    public function updateWarehouse(Warehouse $warehouse, array $data): Warehouse;

    public function deleteWarehouse(Warehouse $warehouse): bool;

    public function getStockLedger(int|string $productId, ?int $warehouseId = null, int $perPage = 20): LengthAwarePaginator;

    public function searchStockLedger(array $filters = [], int $perPage = 25): LengthAwarePaginator;

    public function getLowStockProducts(?int $warehouseId = null): Collection;

    public function findBatchById(int|string $id): ?Batch;

    public function findProductById(int|string $id): ?Product;

    public function findLastAdjustmentByPrefix(string $prefix): ?StockLedger;

    public function findAdjustmentById(int|string $id): ?StockLedger;

    public function deleteStockLedger(StockLedger $ledger): bool;

    public function updateStockLedgerDate(StockLedger $ledger, string $datetime): void;

    public function updateProductStock(Product $product, float|int $stockQuantity): void;

    public function recordStockMovement(array $data): StockLedger;

    /**
     * Lock a product row for update (concurrency serialization for stock mutations).
     */
    public function lockProductForUpdate(int|string $productId): ?Product;

    /**
     * Last ledger balance quantity for a product in a warehouse.
     */
    public function getWarehouseBalance(int|string $productId, int|string $warehouseId): float;

    /**
     * Persist a stock ledger row for a transfer. Balance is provided by the caller
     * (per-warehouse) and the global product counter is updated atomically.
     */
    public function recordTransferLedger(array $data): StockLedger;

    /**
     * Look up serials by numbers for a product (tenant scoped).
     *
     * @return Collection<int, ProductSerial>
     */
    public function findSerialsByNumbers(array $serialNumbers, int|string $productId): Collection;

    /**
     * Move serial/IMEI rows to a destination warehouse (and optionally a destination batch).
     */
    public function moveSerialsToWarehouse(array $serialIds, int|string $warehouseId, ?int $batchId = null): void;

    /**
     * Create or merge a batch at the destination warehouse (preserves batch identity).
     */
    public function receiveBatchAtWarehouse(
        int|string $productId,
        int|string $warehouseId,
        string $batchNumber,
        float $quantity,
        float $unitCost,
        ?string $expiryDate = null,
        ?string $manufacturingDate = null,
        ?int $variantId = null,
    ): Batch;

    /**
     * Whether a stock movement with the given reference already exists.
     */
    public function stockMovementExists(int|string $productId, int|string $referenceId, string $referenceType, string $transactionType): bool;

    /**
     * Increment a batch's remaining quantity (atomic DB update).
     */
    public function incrementBatchQuantity(int|string $batchId, float $quantity): void;

    public function listTrackedProducts(): Collection;

    public function getLowStockProductsList(int $limit = 10): Collection;

    public function findTrackedProductById(int|string $id): ?Product;

    public function searchTrackedProducts(string $search = '', int $limit = 20): Collection;

    public function queryAdjustments(array $filters = []): Collection;

    public function findAdjustmentByIdWithRelations(int|string $id): StockLedger;

    public function findRelatedAdjustments(StockLedger $adjustment): Collection;

    public function updateAdjustmentNotesAndDate(StockLedger $adjustment, string $notes, string $datetime): void;
}
