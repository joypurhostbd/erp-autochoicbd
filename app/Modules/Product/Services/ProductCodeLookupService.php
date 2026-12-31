<?php

namespace App\Modules\Product\Services;

use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductSerial;

/**
 * Resolves a scanned/typed code to a sellable product line for POS and Sales Order create.
 *
 * Lookup order: Serial/IMEI -> Batch number -> Barcode -> SKU.
 * A serial identifies one exact unit; a batch holds many units, so a batch match picks the
 * next unit out of that batch following the product's own FIFO/LIFO inventory method.
 */
class ProductCodeLookupService
{
    /** Code matched a single unit by its serial/IMEI. */
    public const MATCH_SERIAL = 'serial';

    /** Code matched a batch; a unit was picked from it by FIFO/LIFO. */
    public const MATCH_BATCH = 'batch';

    public const MATCH_BARCODE = 'barcode';

    public const MATCH_SKU = 'sku';

    /**
     * Resolve a code to one product line.
     *
     * @param  string  $code  Serial/IMEI, batch number, barcode or SKU.
     * @param  Warehouse|null  $warehouse  Selling warehouse; scopes serial and batch availability.
     * @param  int|null  $productId  Set when the user picked a product from the batch-ambiguity dropdown.
     * @return array{status:string, match_type?:string, product?:Product, serial_imei?:string|null, batch_number?:string|null, candidates?:array, message?:string}
     */
    public function resolve(string $code, ?Warehouse $warehouse = null, ?int $productId = null): array
    {
        $code = trim($code);
        if ($code === '') {
            return ['status' => 'not_found'];
        }

        if ($resolved = $this->resolveBySerial($code, $warehouse, $productId)) {
            return $resolved;
        }

        if ($resolved = $this->resolveByBatch($code, $warehouse, $productId)) {
            return $resolved;
        }

        if ($resolved = $this->resolveByProductCode($code, $productId)) {
            return $resolved;
        }

        return ['status' => 'not_found'];
    }

    /**
     * Exact serial/IMEI match — identifies a single unit, so quantity is always 1.
     */
    protected function resolveBySerial(string $code, ?Warehouse $warehouse, ?int $productId): ?array
    {
        $serial = ProductSerial::where('serial_number', $code)
            ->where('status', ProductSerial::STATUS_AVAILABLE)
            ->when($productId, fn ($q) => $q->where('product_id', $productId))
            ->when($warehouse, function ($q) use ($warehouse) {
                $q->where(function ($q2) use ($warehouse) {
                    $q2->where('warehouse_id', $warehouse->id)->orWhereNull('warehouse_id');
                });
            })
            ->with(['product', 'batch'])
            ->first();

        if (! $serial) {
            // Serial exists but is not sellable here — say so instead of falling through to a batch/barcode match.
            $anywhere = ProductSerial::where('serial_number', $code)->with('warehouse')->first();
            if ($anywhere) {
                return [
                    'status' => 'error',
                    'message' => $anywhere->status === ProductSerial::STATUS_AVAILABLE && $anywhere->warehouse
                        ? "Serial/IMEI \"{$code}\" is in warehouse \"{$anywhere->warehouse->name}\". Select that warehouse to sell it."
                        : "Serial/IMEI \"{$code}\" has already been sold or is not available.",
                ];
            }

            return null;
        }

        if (! $serial->product || ! $serial->product->is_active) {
            return ['status' => 'error', 'message' => 'Product for this Serial/IMEI is not active.'];
        }

        return [
            'status' => 'found',
            'match_type' => self::MATCH_SERIAL,
            'product' => $serial->product,
            'serial_imei' => $serial->serial_number,
            'batch_number' => $serial->batch?->batch_number,
        ];
    }

    /**
     * Exact batch number match. The same batch number can exist on more than one product
     * (batches are unique per product + warehouse), so an ambiguous match is handed back
     * to the caller as a picker list rather than guessed at.
     */
    protected function resolveByBatch(string $code, ?Warehouse $warehouse, ?int $productId): ?array
    {
        $batches = Batch::where('batch_number', $code)
            ->where('quantity', '>', 0)
            ->when($productId, fn ($q) => $q->where('product_id', $productId))
            ->when($warehouse, fn ($q) => $q->where('warehouse_id', $warehouse->id))
            ->with('product')
            ->get()
            ->filter(fn ($batch) => $batch->product && $batch->product->is_active);

        if ($batches->isEmpty()) {
            return null;
        }

        $productIds = $batches->pluck('product_id')->unique();
        if ($productIds->count() > 1) {
            return [
                'status' => 'ambiguous_batch',
                'batch_number' => $code,
                'candidates' => $batches->groupBy('product_id')->map(function ($group) {
                    $product = $group->first()->product;

                    return [
                        'product_id' => (int) $product->id,
                        'name' => $product->name,
                        'sku' => $product->sku,
                        'quantity' => (float) $group->sum('quantity'),
                    ];
                })->values()->all(),
            ];
        }

        $product = $batches->first()->product;
        $method = $this->inventoryMethod($product);

        // Since variants own their batches, two variants of one product can legitimately share
        // a lot number. Scanning the lot means "a unit from this lot", so FIFO/LIFO picks one
        // and the serial it returns settles which variant that is — the price and cost then
        // follow that serial rather than the lot as a whole.
        // More than one batch row can share a number across warehouses — take them in FIFO/LIFO order.
        $ordered = $batches->values()->all();
        usort($ordered, function ($a, $b) {
            return [$a->created_at?->getTimestamp() ?? 0, $a->id] <=> [$b->created_at?->getTimestamp() ?? 0, $b->id];
        });
        $batch = $method === 'lifo' ? end($ordered) : reset($ordered);

        $serialImei = null;
        if ($this->hasSerialTracking($product)) {
            $serialImei = $this->pickSerialFromBatch($product, $batch, $warehouse, $method);
            if ($serialImei === null) {
                return [
                    'status' => 'error',
                    'message' => "No units left in batch \"{$code}\" for {$product->name}.",
                ];
            }
        }

        return [
            'status' => 'found',
            'match_type' => self::MATCH_BATCH,
            'product' => $product,
            'serial_imei' => $serialImei,
            'batch_number' => $batch->batch_number,
        ];
    }

    /**
     * Exact barcode then exact SKU — the existing scanner behaviour.
     */
    protected function resolveByProductCode(string $code, ?int $productId): ?array
    {
        $lower = mb_strtolower($code);

        foreach ([['barcode', self::MATCH_BARCODE], ['sku', self::MATCH_SKU]] as [$column, $matchType]) {
            $product = Product::where('is_active', true)
                ->when($productId, fn ($q) => $q->where('id', $productId))
                ->whereRaw("LOWER({$column}) = ?", [$lower])
                ->first();

            if ($product) {
                return [
                    'status' => 'found',
                    'match_type' => $matchType,
                    'product' => $product,
                    'serial_imei' => null,
                    'batch_number' => null,
                ];
            }
        }

        return null;
    }

    /**
     * Next available serial belonging to a batch, in the product's FIFO/LIFO order.
     * Serials created before batch linking existed carry no batch_id, so those are used
     * as a fallback rather than reporting the batch as empty.
     */
    protected function pickSerialFromBatch(Product $product, Batch $batch, ?Warehouse $warehouse, string $method): ?string
    {
        $base = fn () => ProductSerial::where('product_id', $product->id)
            ->where('status', ProductSerial::STATUS_AVAILABLE)
            ->when($warehouse, function ($q) use ($warehouse) {
                $q->where(function ($q2) use ($warehouse) {
                    $q2->where('warehouse_id', $warehouse->id)->orWhereNull('warehouse_id');
                });
            })
            ->orderBy('id', $method === 'lifo' ? 'desc' : 'asc');

        $serial = $base()->where('batch_id', $batch->id)->value('serial_number');
        if ($serial) {
            return $serial;
        }

        // Legacy serials carry no batch. When the batch names a variant, only that variant's
        // units may stand in — otherwise a lot scan could hand back a different variant.
        return $base()
            ->whereNull('batch_id')
            ->when($batch->variant_id, fn ($q) => $q->where('variant_id', $batch->variant_id))
            ->value('serial_number');
    }

    /**
     * Partial matches on serial and batch, to enrich the type-ahead dropdown.
     *
     * @return array<int, array{product_id:int, match_type:string, serial_imei:string|null, batch_number:string|null}>
     */
    public function suggest(string $term, ?Warehouse $warehouse = null, int $limit = 10): array
    {
        $term = trim($term);
        if ($term === '') {
            return [];
        }

        $prefix = mb_strtolower($term).'%';
        $suggestions = [];

        $serials = ProductSerial::where('status', ProductSerial::STATUS_AVAILABLE)
            ->where('serial_number', 'LIKE', $prefix)
            ->when($warehouse, function ($q) use ($warehouse) {
                $q->where(function ($q2) use ($warehouse) {
                    $q2->where('warehouse_id', $warehouse->id)->orWhereNull('warehouse_id');
                });
            })
            ->limit($limit)
            ->get(['product_id', 'serial_number']);

        foreach ($serials as $serial) {
            $suggestions[] = [
                'product_id' => (int) $serial->product_id,
                'match_type' => self::MATCH_SERIAL,
                'serial_imei' => $serial->serial_number,
                'batch_number' => null,
            ];
        }

        $batches = Batch::where('quantity', '>', 0)
            ->whereRaw('LOWER(batch_number) LIKE ?', [$prefix])
            ->when($warehouse, fn ($q) => $q->where('warehouse_id', $warehouse->id))
            ->limit($limit)
            ->get(['product_id', 'batch_number']);

        foreach ($batches as $batch) {
            $suggestions[] = [
                'product_id' => (int) $batch->product_id,
                'match_type' => self::MATCH_BATCH,
                'serial_imei' => null,
                'batch_number' => $batch->batch_number,
            ];
        }

        return array_slice($suggestions, 0, $limit);
    }

    public function hasSerialTracking(Product $product): bool
    {
        return ProductSerial::where('product_id', $product->id)->exists();
    }

    /**
     * FIFO/LIFO as configured on the product, defaulting to FIFO.
     */
    public function inventoryMethod(Product $product): string
    {
        $method = strtolower((string) ($product->inventory_method ?? 'fifo'));

        return $method === 'lifo' ? 'lifo' : 'fifo';
    }
}
