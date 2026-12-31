<?php

namespace App\Modules\Inventory\Services;

use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Product\Models\Product;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class BatchService
{
    private const float MIN_PROFIT_MARGIN = -100.0;

    private const float MAX_PROFIT_MARGIN = 999999.99;

    /** @var array<string, bool> */
    private static array $profitMarginColumnCache = [];

    /**
     * Create or update a batch when receiving stock.
     *
     * @param  array<string, mixed>|null  $batchConfig  Optional config to store on batch (batch_number_prefix, batch_number_format, default_expiry_days, expiry_warning_days, default_expiry_date, require_batch_on_purchase, require_batch_on_sale)
     * @param  float|null  $sellingPrice  Price the units in this batch sell at. Null leaves any existing price untouched and lets the batch fall back to the product price.
     * @param  int|null  $variantId  Variant this batch holds. Null for simple products. Two variants received under one lot number get one batch each rather than sharing a row.
     * @param  float|null  $wholesaleSellingPrice  Price the units in this batch sell at wholesale.
     * @param  float|null  $profitMargin  Profit margin percentage stamped onto the batch relative to batch cost and selling price.
     */
    public function createOrUpdateBatch(
        Product $product,
        Warehouse $warehouse,
        float $quantity,
        float $unitCost,
        ?string $batchNumber = null,
        ?Carbon $manufacturingDate = null,
        ?Carbon $expiryDate = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $notes = null,
        ?array $batchConfig = null,
        ?float $sellingPrice = null,
        ?int $variantId = null,
        ?float $wholesaleSellingPrice = null,
        ?float $profitMargin = null
    ): Batch {
        return DB::transaction(function () use (
            $product,
            $warehouse,
            $quantity,
            $unitCost,
            $batchNumber,
            $manufacturingDate,
            $expiryDate,
            $referenceType,
            $referenceId,
            $notes,
            $batchConfig,
            $sellingPrice,
            $variantId,
            $wholesaleSellingPrice,
            $profitMargin
        ) {
            // Generate batch number if not provided or empty
            if (empty($batchNumber) || trim($batchNumber) === '') {
                $batchNumber = $this->generateBatchNumber($product, $warehouse);
            }

            // Ensure batch number is not empty
            if (empty($batchNumber) || trim($batchNumber) === '') {
                throw new \Exception('Batch number cannot be empty. Please provide a batch number or ensure product has valid SKU for auto-generation.');
            }

            // Find existing batch or create new one.
            //
            // The variant is part of the identity: without it, receiving a red and a blue unit
            // under one batch number would match the same row and blend two costs and prices.
            //
            // So is the receiving document. Matching on batch number alone meant a second
            // purchase order reusing that number merged into the first one's row, averaging
            // the costs and overwriting the older selling price. Keying on the reference gives
            // each receipt its own row, while partially receiving the same purchase order
            // still adds to the row it already created.
            $batch = Batch::firstOrNew([
                'tenant_id' => tenant('id'),
                'product_id' => $product->id,
                'variant_id' => $variantId,
                'warehouse_id' => $warehouse->id,
                'batch_number' => trim($batchNumber),
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
            ]);

            // Ensure tenant_id is set (important for new batches)
            if (! $batch->exists) {
                $batch->tenant_id = tenant('id');
            }

            // Update batch information
            $batch->manufacturing_date = $manufacturingDate;
            $batch->expiry_date = $expiryDate;
            $batch->received_date = $batch->received_date ?? now();
            $batch->notes = $notes;

            if (is_array($batchConfig)) {
                $batch->batch_number_prefix = $batchConfig['batch_number_prefix'] ?? null;
                $batch->batch_number_format = $batchConfig['batch_number_format'] ?? null;
                $batch->default_expiry_days = isset($batchConfig['default_expiry_days']) ? (int) $batchConfig['default_expiry_days'] : null;
                $batch->expiry_warning_days = isset($batchConfig['expiry_warning_days']) ? (int) $batchConfig['expiry_warning_days'] : null;
                $batch->default_expiry_date = isset($batchConfig['default_expiry_date']) && $batchConfig['default_expiry_date'] ? Carbon::parse($batchConfig['default_expiry_date']) : null;
                $batch->require_batch_on_purchase = isset($batchConfig['require_batch_on_purchase']) ? (bool) $batchConfig['require_batch_on_purchase'] : null;
                $batch->require_batch_on_sale = isset($batchConfig['require_batch_on_sale']) ? (bool) $batchConfig['require_batch_on_sale'] : null;
            }

            // Update quantities and costs
            if ($batch->exists) {
                // Weighted average of what was already here and what is arriving. The existing
                // value has to be measured before the increment: reading $batch->quantity
                // afterwards counts the incoming units at the old cost as well, which inflated
                // every merged batch (5 @ 100 merged with 5 @ 150 produced 175, not 125).
                $existingQuantity = (float) $batch->quantity;
                $existingCost = (float) $batch->unit_cost;

                $batch->increment('quantity', $quantity);

                $newQuantity = $existingQuantity + $quantity;
                $totalCost = ($existingQuantity * $existingCost) + ($quantity * $unitCost);
                $batch->unit_cost = $newQuantity > 0 ? $totalCost / $newQuantity : $unitCost;
                $batch->total_cost = $newQuantity * $batch->unit_cost;
            } else {
                // Create new batch
                $batch->quantity = $quantity;
                $batch->unit_cost = $unitCost;
                $batch->total_cost = $quantity * $unitCost;
            }

            // Selling price is a decision, not a quantity — a later receive into the same
            // batch replaces it outright rather than averaging it the way unit_cost is.
            // Null means "not specified here", so an existing price survives.
            if ($sellingPrice !== null) {
                $batch->selling_price = $sellingPrice;
            }

            if ($wholesaleSellingPrice !== null) {
                $batch->wholesale_selling_price = $wholesaleSellingPrice;
            }

            if ($this->tableHasProfitMarginColumn($batch->getTable(), $batch->getConnectionName())) {
                $finalCost = (float) $batch->unit_cost;
                $finalSelling = $batch->selling_price !== null ? (float) $batch->selling_price : null;

                if ($finalSelling !== null && $finalCost > 0) {
                    $recomputedMargin = round((($finalSelling - $finalCost) / $finalCost) * 100.0, 2);
                    $batch->profit_margin = max(self::MIN_PROFIT_MARGIN, min(self::MAX_PROFIT_MARGIN, $recomputedMargin));
                } elseif ($profitMargin !== null) {
                    $batch->profit_margin = max(self::MIN_PROFIT_MARGIN, min(self::MAX_PROFIT_MARGIN, round($profitMargin, 2)));
                }
            }

            $batch->save();

            return $batch;
        });
    }

    /**
     * Consume quantity from batch (for sales/outgoing stock).
     */
    public function consumeFromBatch(Batch $batch, float $quantity): bool
    {
        if ($batch->quantity < $quantity) {
            return false; // Insufficient quantity
        }

        $batch->decrement('quantity', $quantity);
        $batch->total_cost = $batch->quantity * $batch->unit_cost;
        $batch->save();

        return true;
    }

    /**
     * Get batches expiring soon.
     *
     * @return Collection
     */
    public function getExpiringSoon(int $days = 30, ?int $warehouseId = null)
    {
        $query = Batch::where('tenant_id', tenant('id'))
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '<=', Carbon::now()->addDays($days))
            ->where('expiry_date', '>', Carbon::now())
            ->where('quantity', '>', 0)
            ->with(['product', 'warehouse']);

        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        return $query->orderBy('expiry_date', 'asc')->get();
    }

    /**
     * Get expired batches.
     *
     * @return Collection
     */
    public function getExpired(?int $warehouseId = null)
    {
        $query = Batch::where('tenant_id', tenant('id'))
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '<', Carbon::now())
            ->where('quantity', '>', 0)
            ->with(['product', 'warehouse']);

        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        return $query->orderBy('expiry_date', 'asc')->get();
    }

    /**
     * Local tenant- and database-aware cached column check to keep the Inventory
     * module decoupled from Purchase.
     */
    private function tableHasProfitMarginColumn(string $table, ?string $connection): bool
    {
        $conn = DB::connection($connection);
        $tenantKey = function_exists('tenant') && tenant('id') ? (string) tenant('id') : 'default';
        $dbKey = (string) ($conn->getDatabaseName() ?: 'default');
        $cacheKey = ($connection ?? $conn->getName()).':'.$tenantKey.':'.$dbKey.':'.$table;

        if (! array_key_exists($cacheKey, self::$profitMarginColumnCache)) {
            $schema = $connection !== null ? Schema::connection($connection) : Schema::getFacadeRoot();
            self::$profitMarginColumnCache[$cacheKey] = $schema->hasTable($table)
                && $schema->hasColumn($table, 'profit_margin');
        }

        return self::$profitMarginColumnCache[$cacheKey];
    }

    /**
     * Generate batch number based on product's batch tracking configuration.
     */
    public function generateBatchNumber(Product $product, Warehouse $warehouse): string
    {
        $batchConfig = $product->attributes['batch_tracking'] ?? [];
        $batchNumberPrefix = $batchConfig['batch_number_prefix'] ?? 'BATCH';
        $batchNumberFormat = $batchConfig['batch_number_format'] ?? 'sequential';

        $date = date('Ymd');
        $time = date('His');

        switch ($batchNumberFormat) {
            case 'date':
                // Date-based: YYYYMMDD-001
                $lastBatch = Batch::where('tenant_id', tenant('id'))
                    ->where('product_id', $product->id)
                    ->where('warehouse_id', $warehouse->id)
                    ->where('batch_number', 'like', "{$batchNumberPrefix}-{$date}-%")
                    ->orderBy('batch_number', 'desc')
                    ->first();

                $sequence = 1;
                if ($lastBatch) {
                    $lastNumber = substr($lastBatch->batch_number, -3);
                    $sequence = (int) $lastNumber + 1;
                }

                return "{$batchNumberPrefix}-{$date}-".str_pad($sequence, 3, '0', STR_PAD_LEFT);

            case 'sku':
                // SKU-based: SKU-YYYYMMDD-001
                $sku = ! empty($product->sku) ? strtoupper(substr($product->sku, 0, 10)) : 'PROD';
                $lastBatch = Batch::where('tenant_id', tenant('id'))
                    ->where('product_id', $product->id)
                    ->where('warehouse_id', $warehouse->id)
                    ->where('batch_number', 'like', "{$sku}-{$date}-%")
                    ->orderBy('batch_number', 'desc')
                    ->first();

                $sequence = 1;
                if ($lastBatch) {
                    $lastNumber = substr($lastBatch->batch_number, -3);
                    $sequence = (int) $lastNumber + 1;
                }

                return "{$sku}-{$date}-".str_pad($sequence, 3, '0', STR_PAD_LEFT);

            case 'sku_date':
                // SKU + Date + Time: SKU-YYYYMMDD-HHMMSS
                $sku = ! empty($product->sku) ? strtoupper(substr($product->sku, 0, 10)) : 'PROD';

                return "{$sku}-{$date}-{$time}";

            case 'sequential':
            default:
                // Sequential: PREFIX-001, PREFIX-002, etc.
                $lastBatch = Batch::where('tenant_id', tenant('id'))
                    ->where('product_id', $product->id)
                    ->where('warehouse_id', $warehouse->id)
                    ->where('batch_number', 'like', "{$batchNumberPrefix}-%")
                    ->orderBy('batch_number', 'desc')
                    ->first();

                $sequence = 1;
                if ($lastBatch) {
                    $lastNumber = preg_replace('/^'.preg_quote($batchNumberPrefix, '/').'-/', '', $lastBatch->batch_number);
                    $lastNumber = (int) $lastNumber;
                    $sequence = $lastNumber + 1;
                }

                return "{$batchNumberPrefix}-".str_pad($sequence, 4, '0', STR_PAD_LEFT);
        }
    }

    /**
     * Get available batches for a product in a warehouse (FIFO order by expiry).
     * Use getBatchesForConsumption() when reducing stock by FIFO/LIFO (created_at).
     *
     * @return Collection
     */
    public function getAvailableBatches(Product $product, Warehouse $warehouse, float $quantity)
    {
        return Batch::where('tenant_id', tenant('id'))
            ->where('product_id', $product->id)
            ->where('warehouse_id', $warehouse->id)
            ->where('quantity', '>', 0)
            ->where(function ($q) {
                $q->whereNull('expiry_date')
                    ->orWhere('expiry_date', '>=', Carbon::now());
            })
            ->orderBy('expiry_date', 'asc') // FIFO: earliest expiry first
            ->orderBy('manufacturing_date', 'asc') // Then by manufacturing date
            ->orderBy('received_date', 'asc') // Then by received date
            ->get();
    }

    /**
     * Get batches for consumption in FIFO or LIFO order by purchase (created_at).
     * FIFO: oldest purchase batch first (lowest created_at); LIFO: latest batch first (highest created_at).
     *
     * @param  string  $method  'fifo' or 'lifo'
     * @return Collection
     */
    public function getBatchesForConsumption(Product $product, Warehouse $warehouse, string $method = 'fifo')
    {
        $method = strtolower($method);
        if ($method !== 'fifo' && $method !== 'lifo') {
            $method = 'fifo';
        }

        $query = Batch::where('tenant_id', tenant('id'))
            ->where('product_id', $product->id)
            ->where('warehouse_id', $warehouse->id)
            ->where('quantity', '>', 0)
            ->where(function ($q) {
                $q->whereNull('expiry_date')
                    ->orWhere('expiry_date', '>=', Carbon::now());
            });

        if ($method === 'fifo') {
            $query->orderBy('created_at', 'asc')->orderBy('id', 'asc');
        } else {
            $query->orderBy('created_at', 'desc')->orderBy('id', 'desc');
        }

        return $query->get();
    }

    /**
     * Consume quantity from batches in FIFO or LIFO order (by created_at).
     * FIFO: oldest purchase batch (lowest created_at) reduced first; if sale qty > first batch, move to next oldest; continue until qty is zero.
     * LIFO: latest batch (highest created_at) reduced first; if sale qty > latest batch, move to previous; continue until qty is zero.
     *
     * @param  string  $method  'fifo' or 'lifo'
     * @return array|false List of batch numbers consumed (in order) on success; false if batches exist but insufficient
     */
    public function consumeFromBatches(Product $product, Warehouse $warehouse, float $quantity, string $method = 'fifo')
    {
        if ($quantity <= 0) {
            return [];
        }

        $batches = $this->getBatchesForConsumption($product, $warehouse, $method);
        if ($batches->isEmpty()) {
            return []; // No batches: ledger-only stock, allow out without batch consumption
        }

        // Serial invariant self-healing (single aggregated query to prevent N+1):
        // If available physical serials in a batch exceed batch->quantity, the batch counter
        // was desynchronized by a past return/void. Heal the counter to match physical truth.
        $batchIds = $batches->pluck('id')->filter()->all();
        if (! empty($batchIds)) {
            $serialCounts = DB::table('product_serials')
                ->where('product_id', $product->id)
                ->whereIn('batch_id', $batchIds)
                ->where('status', 'available')
                ->where(function ($q) use ($warehouse) {
                    $q->where('warehouse_id', $warehouse->id)->orWhereNull('warehouse_id');
                })
                ->groupBy('batch_id')
                ->selectRaw('batch_id, count(*) as total')
                ->pluck('total', 'batch_id');

            foreach ($batches as $batch) {
                $availableSerials = (int) ($serialCounts[$batch->id] ?? 0);
                if ($availableSerials > (float) $batch->quantity) {
                    Log::info("Auto-healing batch #{$batch->id} ({$batch->batch_number}) quantity from {$batch->quantity} to {$availableSerials} based on available serials count.");
                    $batch->quantity = $availableSerials;
                    $batch->total_cost = $availableSerials * (float) $batch->unit_cost;
                    $batch->save();
                }
            }
        }

        $totalAvailable = $batches->sum('quantity');
        if ($totalAvailable < $quantity) {
            return false;
        }

        $batchNumbers = [];
        $remaining = $quantity;
        foreach ($batches as $batch) {
            if ($remaining <= 0) {
                break;
            }
            $take = min($remaining, (float) $batch->quantity);
            $this->consumeFromBatch($batch, $take);
            $batchNumbers[] = $batch->batch_number;
            $remaining -= $take;
        }

        return $batchNumbers;
    }

    /**
     * Restore stock back into batches (for returns, voided orders, or cancellations).
     *
     * @param  array<int, string>|null  $batchNumbers  Optional batch numbers to match.
     * @param  array<int, string>|null  $serials  Optional serial numbers being returned/restored.
     */
    public function restoreBatchStock(
        Product $product,
        Warehouse $warehouse,
        float $quantity,
        ?int $batchId = null,
        ?array $batchNumbers = null,
        ?array $serials = null,
        ?int $variantId = null
    ): ?Batch {
        $qty = abs($quantity);
        if ($qty <= 0) {
            return null;
        }

        return DB::transaction(function () use ($product, $warehouse, $qty, $batchId, $batchNumbers, $serials, $variantId) {
            $targetBatch = null;

            // 1. Direct batch ID
            if ($batchId) {
                $targetBatch = Batch::where('id', $batchId)
                    ->where('product_id', $product->id)
                    ->lockForUpdate()
                    ->first();
            }

            // 2. Resolve via serial numbers
            if (! $targetBatch && ! empty($serials)) {
                $resolvedBatchId = DB::table('product_serials')
                    ->where('product_id', $product->id)
                    ->whereIn('serial_number', $serials)
                    ->whereNotNull('batch_id')
                    ->value('batch_id');

                if ($resolvedBatchId) {
                    $targetBatch = Batch::where('id', $resolvedBatchId)
                        ->where('product_id', $product->id)
                        ->lockForUpdate()
                        ->first();
                }
            }

            // 3. Resolve via batch numbers
            if (! $targetBatch && ! empty($batchNumbers)) {
                $cleanNumbers = array_values(array_filter(array_map('trim', $batchNumbers)));
                if (! empty($cleanNumbers)) {
                    $targetBatch = Batch::where('product_id', $product->id)
                        ->where('warehouse_id', $warehouse->id)
                        ->whereIn('batch_number', $cleanNumbers)
                        ->when($variantId, fn ($q) => $q->where('variant_id', $variantId))
                        ->orderBy('id', 'desc')
                        ->lockForUpdate()
                        ->first();
                }
            }

            // 4. Fallback to latest active batch for this product & warehouse if batch tracking is active
            if (! $targetBatch && $product->hasBatchTracking()) {
                $targetBatch = Batch::where('product_id', $product->id)
                    ->where('warehouse_id', $warehouse->id)
                    ->when($variantId, fn ($q) => $q->where('variant_id', $variantId))
                    ->orderBy('id', 'desc')
                    ->lockForUpdate()
                    ->first();
            }

            if ($targetBatch) {
                $targetBatch->increment('quantity', $qty);
                $targetBatch->total_cost = (float) $targetBatch->quantity * (float) $targetBatch->unit_cost;
                $targetBatch->save();

                return $targetBatch;
            }

            return null;
        });
    }

    /**
     * Preview which batch numbers would be consumed for a given quantity (FIFO/LIFO).
     * Does not consume stock; use for display only (e.g. in add-products popup).
     *
     * @param  string  $method  'fifo' or 'lifo'
     * @return array List of batch numbers that would be consumed
     */
    public function previewBatchNumbersForConsumption(Product $product, Warehouse $warehouse, float $quantity, string $method = 'fifo'): array
    {
        if ($quantity <= 0) {
            return [];
        }

        $batches = $this->getBatchesForConsumption($product, $warehouse, $method);
        if ($batches->isEmpty()) {
            return [];
        }

        $totalAvailable = $batches->sum('quantity');
        if ($totalAvailable < $quantity) {
            return [];
        }

        $batchNumbers = [];
        $remaining = $quantity;
        foreach ($batches as $batch) {
            if ($remaining <= 0) {
                break;
            }
            $take = min($remaining, (float) $batch->quantity);
            $batchNumbers[] = $batch->batch_number;
            $remaining -= $take;
        }

        return $batchNumbers;
    }

    /**
     * Calculate total cost for consuming a quantity in FIFO or LIFO order from batches.
     * Uses each batch's unit_cost (e.g. batch 1 = 10, batch 2 = 20 → cost comes from the batch).
     * Does not consume stock; only computes cost. Used for COGS when selling.
     *
     * @param  string  $method  'fifo' or 'lifo'
     * @return float Total cost for the quantity (0 if no batches or insufficient)
     */
    public function calculateCostFromBatches(Product $product, Warehouse $warehouse, float $quantity, string $method = 'fifo'): float
    {
        if ($quantity <= 0) {
            return 0.0;
        }

        $batches = $this->getBatchesForConsumption($product, $warehouse, $method);
        if ($batches->isEmpty()) {
            return 0.0;
        }

        $totalAvailable = $batches->sum('quantity');
        if ($totalAvailable < $quantity) {
            return 0.0;
        }

        $remaining = $quantity;
        $totalCost = 0.0;

        foreach ($batches as $batch) {
            if ($remaining <= 0) {
                break;
            }
            $take = min($remaining, (float) $batch->quantity);
            $totalCost += $take * (float) $batch->unit_cost;
            $remaining -= $take;
        }

        return round($totalCost, 2);
    }
}
