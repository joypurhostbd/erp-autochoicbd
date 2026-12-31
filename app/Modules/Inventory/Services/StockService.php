<?php

namespace App\Modules\Inventory\Services;

use App\Modules\Inventory\Contracts\InventoryRepositoryInterface;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductVariant;
use Illuminate\Support\Facades\DB;

class StockService
{
    public function __construct(
        protected InventoryRepositoryInterface $inventoryRepository
    ) {}

    /**
     * Record stock transaction (in/out/adjustment).
     *
     * @param  string  $transactionType  (in/out/adjustment/transfer)
     * @param  object|null  $consumedBatchNumbersHolder  Optional. If provided, set ->consumedBatchNumbers (array) for OUT transactions.
     */
    public function recordTransaction(
        Product $product,
        Warehouse $warehouse,
        string $transactionType,
        float $quantity,
        float $unitCost = 0,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $notes = null,
        int|string|null $createdBy = null,
        ?object $consumedBatchNumbersHolder = null
    ): StockLedger {
        return DB::transaction(function () use (
            $product,
            $warehouse,
            $transactionType,
            $quantity,
            $unitCost,
            $referenceType,
            $referenceId,
            $notes,
            $createdBy,
            $consumedBatchNumbersHolder
        ) {
            // Handle positive/negative quantities based on transaction type
            // For adjustments, preserve the sign (can be positive or negative)
            // For 'out', always make negative
            // For 'in', always make positive
            if ($transactionType === 'adjustment') {
                // For adjustments, preserve the sign (already set by controller)
                $actualQuantity = $quantity;
            } elseif ($transactionType === 'out') {
                $actualQuantity = -abs($quantity);
            } else {
                $actualQuantity = abs($quantity);
            }

            $outQty = $transactionType === 'out' ? abs($quantity) : 0;
            if ($outQty > 0) {
                $batchService = app(BatchService::class);
                $method = strtolower((string) ($product->inventory_method ?? 'fifo'));
                if ($method !== 'fifo' && $method !== 'lifo') {
                    $method = 'fifo';
                }
                $batchResult = $batchService->consumeFromBatches($product, $warehouse, $outQty, $method);
                if ($batchResult === false) {
                    throw new \RuntimeException(
                        "Insufficient batch stock for product: {$product->name}. Required: {$outQty}. Reduce quantity or ensure batches exist."
                    );
                }
                if ($consumedBatchNumbersHolder !== null) {
                    $consumedBatchNumbersHolder->consumedBatchNumbers = is_array($batchResult) ? $batchResult : [];
                }
            }

            // Calculate total cost (always non-negative to satisfy financial integrity & ck_sl_total_cost_nonneg constraint)
            $totalCost = abs($actualQuantity) * $unitCost;

            // Route through InventoryRepository for transactional safety (lockForUpdate + ledger + balance)
            return $this->inventoryRepository->recordStockMovement([
                'tenant_id' => tenant('id'),
                'product_id' => $product->id,
                'warehouse_id' => $warehouse->id,
                'transaction_type' => $transactionType,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'quantity' => $actualQuantity,
                'unit_cost' => $unitCost,
                'total_cost' => $totalCost,
                'inventory_method' => $product->inventory_method ?? 'fifo',
                'transaction_date' => now()->toDateString(),
                'notes' => $notes,
                'created_by' => $createdBy ?? auth()->id(),
            ]);
        });
    }

    /** Epsilon for layer quantity (avoid float dust). */
    private const LAYER_EPSILON = 1e-4;

    /**
     * Build current cost layers by replaying ledger (FIFO = consume from front, LIFO = from back).
     * Each layer is [quantity_remaining, unit_cost].
     *
     * @return array<int, array{0: float, 1: float}>
     */
    protected function getCostLayers(Product $product, Warehouse $warehouse, string $method): array
    {
        $entries = StockLedger::where('product_id', $product->id)
            ->where('warehouse_id', $warehouse->id)
            ->orderBy('transaction_date', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $layers = []; // list of [qty, unit_cost]
        $method = strtolower($method);
        if ($method !== 'fifo' && $method !== 'lifo') {
            $method = 'fifo';
        }

        foreach ($entries as $entry) {
            $qty = (float) $entry->quantity;
            $cost = (float) $entry->unit_cost;

            $isIn = in_array($entry->transaction_type, ['in', 'adjustment', 'transfer']) && $qty > 0;
            $isOut = ($entry->transaction_type === 'out' || $entry->transaction_type === 'transfer') && $qty < 0;
            if ($entry->transaction_type === 'adjustment' && $qty < 0) {
                $isOut = true;
            }

            if ($isIn) {
                $layers[] = [$qty, $cost];
            } elseif ($isOut) {
                $toConsume = abs($qty);
                while ($toConsume > self::LAYER_EPSILON && ! empty($layers)) {
                    $idx = $method === 'fifo' ? 0 : count($layers) - 1;
                    $take = min($toConsume, $layers[$idx][0]);
                    $layers[$idx][0] -= $take;
                    $toConsume -= $take;
                    if ($layers[$idx][0] <= self::LAYER_EPSILON) {
                        $layers[$idx][0] = 0;
                        if ($method === 'fifo') {
                            array_shift($layers);
                        } else {
                            array_pop($layers);
                        }
                    }
                }
            }
        }

        return array_values(array_filter($layers, function ($l) {
            return $l[0] > self::LAYER_EPSILON;
        }));
    }

    /**
     * Calculate stock cost using FIFO method (consume from oldest layers first).
     */
    public function calculateFIFOCost(Product $product, Warehouse $warehouse, float $quantity): float
    {
        $layers = $this->getCostLayers($product, $warehouse, 'fifo');
        $remaining = $quantity;
        $totalCost = 0.0;

        foreach ($layers as $layer) {
            if ($remaining <= 0) {
                break;
            }
            $take = min($remaining, $layer[0]);
            $totalCost += $take * $layer[1];
            $remaining -= $take;
        }

        return $totalCost;
    }

    /**
     * Calculate stock cost using LIFO method (consume from newest layers first).
     */
    public function calculateLIFOCost(Product $product, Warehouse $warehouse, float $quantity): float
    {
        $layers = $this->getCostLayers($product, $warehouse, 'lifo');
        $remaining = $quantity;
        $totalCost = 0.0;

        for ($i = count($layers) - 1; $i >= 0 && $remaining > 0; $i--) {
            $take = min($remaining, $layers[$i][0]);
            $totalCost += $take * $layers[$i][1];
            $remaining -= $take;
        }

        return $totalCost;
    }

    /**
     * Calculate average cost.
     */
    public function calculateAverageCost(Product $product, Warehouse $warehouse): float
    {
        $lastBalance = StockLedger::where('product_id', $product->id)
            ->where('warehouse_id', $warehouse->id)
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc')
            ->first();

        if (! $lastBalance || $lastBalance->balance_quantity == 0) {
            return $product->cost_price ?? 0;
        }

        return $lastBalance->balance_quantity > 0
            ? $lastBalance->balance_cost / $lastBalance->balance_quantity
            : 0;
    }

    /**
     * Get unit cost for a given quantity based on product's inventory method.
     * Used when recording out/adjustment (subtraction) so COGS matches FIFO/LIFO/Average.
     *
     * @return float Unit cost (total cost / quantity, or fallback to cost_price)
     */
    public function getUnitCostForQuantity(Product $product, Warehouse $warehouse, float $quantity): float
    {
        if ($quantity <= 0) {
            return (float) ($product->cost_price ?? 0);
        }
        $method = strtolower((string) ($product->inventory_method ?? 'fifo'));
        if (! in_array($method, ['fifo', 'lifo', 'average'], true)) {
            $method = 'fifo';
        }
        switch ($method) {
            case 'lifo':
                $total = $this->calculateLIFOCost($product, $warehouse, $quantity);

                return $total > 0 ? $total / $quantity : (float) ($product->cost_price ?? 0);
            case 'average':
                return $this->calculateAverageCost($product, $warehouse);
            case 'fifo':
            default:
                $total = $this->calculateFIFOCost($product, $warehouse, $quantity);

                return $total > 0 ? $total / $quantity : (float) ($product->cost_price ?? 0);
        }
    }

    /**
     * Get current stock for product in warehouse.
     */
    public function getCurrentStock(Product $product, Warehouse $warehouse): float
    {
        $lastBalance = StockLedger::where('product_id', $product->id)
            ->where('warehouse_id', $warehouse->id)
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc')
            ->first();

        return $lastBalance ? $lastBalance->balance_quantity : 0;
    }

    /**
     * Sellable quantity for a line: variant row stock for variable+variant_id, else ledger/parent.
     */
    public function getAvailableQuantityForSale(Product $product, Warehouse $warehouse, ?int $variantId = null): float
    {
        if ($variantId && $product->isVariable()) {
            $variant = ProductVariant::where('id', $variantId)
                ->where('product_id', $product->id)
                ->first();

            return $variant ? (float) $this->getVariantQuantityAvailableAtWarehouse($variant, $warehouse) : 0;
        }

        if ($product->isComposite()) {
            return app(CompositeStockService::class)->getAvailableBundleQuantity($product, $warehouse);
        }

        return $this->getCurrentStock($product, $warehouse);
    }

    /**
     * Variant units available when selling from this warehouse.
     */
    public function getVariantQuantityAvailableAtWarehouse(ProductVariant $variant, Warehouse $warehouse): int
    {
        if ($variant->warehouse_id !== null && (int) $variant->warehouse_id !== (int) $warehouse->id) {
            return 0;
        }

        return max(0, (int) $variant->stock_quantity);
    }

    /**
     * Decrease variant stock on sale (does not post to stock_ledger or change parent product quantity).
     */
    public function decrementVariantStockForSale(ProductVariant $variant, Warehouse $warehouse, float $quantity): void
    {
        $qty = (int) round($quantity);
        if ($qty < 1) {
            return;
        }
        if ($variant->warehouse_id !== null && (int) $variant->warehouse_id !== (int) $warehouse->id) {
            throw new \RuntimeException(
                "This variant is assigned to another warehouse and cannot be sold from {$warehouse->name}."
            );
        }

        $locked = ProductVariant::where('id', $variant->id)->lockForUpdate()->first();
        if (! $locked || (int) $locked->product_id !== (int) $variant->product_id) {
            throw new \RuntimeException('Variant not found for stock update.');
        }
        if ((int) $locked->stock_quantity < $qty) {
            throw new \RuntimeException(
                "Insufficient stock for this variant. Available: {$locked->stock_quantity}, required: {$qty}."
            );
        }
        $locked->decrement('stock_quantity', $qty);
    }

    /**
     * Increase variant stock when a return receives inventory back (paired with decrementVariantStockForSale).
     */
    public function incrementVariantStockForReturn(ProductVariant $variant, Warehouse $warehouse, float $quantity): void
    {
        $qty = (int) round($quantity);
        if ($qty < 1) {
            return;
        }
        if ($variant->warehouse_id !== null && (int) $variant->warehouse_id !== (int) $warehouse->id) {
            return;
        }
        // Lock row for update to prevent concurrent stock corruption
        $locked = ProductVariant::where('id', $variant->id)->lockForUpdate()->first();
        if ($locked) {
            $locked->increment('stock_quantity', $qty);
        }
    }
}
