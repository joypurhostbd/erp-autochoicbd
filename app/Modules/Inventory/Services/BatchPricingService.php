<?php

namespace App\Modules\Inventory\Services;

use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductSerial;
use App\Modules\Product\Models\ProductVariant;
use App\Modules\Purchase\Models\PurchaseOrderItem;
use Illuminate\Support\Collection;

/**
 * Resolves the selling price (and the matching cost) of the specific units being sold.
 *
 * Cost has always been batch-scoped — batches.unit_cost, and FIFO/LIFO layers replayed from
 * the stock ledger. Selling price was not: it lived only on products.selling_price, so
 * receiving a second batch at a new price retroactively repriced the units of the first.
 * This service gives price the same batch awareness cost already had.
 *
 * Two ways in, matching how a cashier works:
 *  - a scanned serial IS one exact unit, so it is priced from its own batch, whatever the
 *    product's inventory method says;
 *  - a product added without a serial has no batch yet, so the batch is chosen the same way
 *    the cost layers are chosen: FIFO / LIFO / Average, per the product's inventory_method.
 *
 * Every path ends at $product->getEffectiveSellingPrice(), so a product with no batches —
 * or with batches that carry no price — behaves exactly as it did before batch pricing.
 *
 * @see StockService::getUnitCostForQuantity() the cost-side counterpart this mirrors.
 */
class BatchPricingService
{
    /**
     * Price of one exact unit identified by its serial/IMEI.
     *
     * The inventory method is deliberately not consulted: the cashier scanned this unit, so
     * the batch it physically belongs to decides the price.
     */
    public function priceForSerial(ProductSerial $serial, ?Product $product = null): float
    {
        $product = $product ?: $serial->product;

        if (! $product) {
            return 0.0;
        }

        // A bundle's price is computed from its components, never from a batch.
        if ($product->isComposite()) {
            return $product->getEffectiveSellingPrice();
        }

        $serial->loadMissing(['batch', 'variant']);

        // A variable product sells at the variant's price, so that — not the parent product
        // price — is what an unpriced batch falls back to.
        $fallback = $serial->variant
            ? (float) $serial->variant->price
            : $product->getEffectiveSellingPrice();

        return $this->batchPrice($this->batchForUnit($product, $serial->batch, $serial->variant_id), $fallback);
    }

    /**
     * Price for a serial/IMEI given as a raw string (POS sends the scanned code, not a model).
     */
    public function priceForSerialNumber(Product $product, ?string $serialNumber, ?Warehouse $warehouse = null, float $quantity = 1, ?int $variantId = null): float
    {
        $serialNumber = trim((string) $serialNumber);

        if ($serialNumber === '') {
            return $this->priceForProduct($product, $warehouse, $quantity, $variantId);
        }

        // A cart line can carry several serials; they are the same product but may span
        // batches, so average what was actually picked rather than trusting the first one.
        $numbers = array_values(array_filter(array_map('trim', preg_split('/[\s,]+/', $serialNumber))));

        if (count($numbers) === 0) {
            return $this->priceForProduct($product, $warehouse, $quantity, $variantId);
        }

        $serials = ProductSerial::where('product_id', $product->id)
            ->whereIn('serial_number', $numbers)
            ->with(['batch', 'variant'])
            ->get();

        if ($serials->isEmpty()) {
            // Fallback: when serials are not in product_serials, resolve the price
            // from the purchase order item that originally brought them into stock.
            $poPrice = $this->priceFromPurchaseOrderItems($product, $numbers);
            if ($poPrice !== null) {
                return $poPrice;
            }

            return $this->priceForProduct($product, $warehouse, $quantity, $variantId);
        }

        $total = 0.0;
        foreach ($serials as $serial) {
            $total += $this->priceForSerial($serial, $product);
        }

        return round($total / $serials->count(), 2);
    }

    /**
     * Price for a quantity of a product with no serial chosen, following the product's
     * inventory method — the same rule that decides which cost layers are consumed.
     *
     * FIFO/LIFO walk the batches in order and weight by how much comes from each, so a
     * quantity spanning two batches is priced across both. Average weights every batch
     * currently in stock, matching StockService::calculateAverageCost().
     */
    public function priceForProduct(Product $product, ?Warehouse $warehouse = null, float $quantity = 1, ?int $variantId = null): float
    {
        if ($product->isComposite()) {
            return $product->getEffectiveSellingPrice();
        }

        $variant = $variantId ? ProductVariant::find($variantId) : null;

        // A variable product sells at the variant's price, so that is the fallback and the
        // batches consulted are only that variant's. With no variant chosen there is nothing
        // to price against yet — the caller resolves the variant first.
        if ($product->isVariable() && ! $variant) {
            return $product->getEffectiveSellingPrice();
        }

        $fallback = $variant ? (float) $variant->price : $product->getEffectiveSellingPrice();

        $method = $this->inventoryMethod($product);
        $batches = $this->batchesInStock($product, $warehouse, $method, $variant?->id);

        if ($batches->isEmpty()) {
            return $fallback;
        }

        if ($method === 'average') {
            return $this->weightedAverage($batches, $fallback);
        }

        return $this->weightedOverQuantity($batches, max($quantity, 0.0001), $fallback);
    }

    /**
     * Batch prices for a whole list of products in one query.
     *
     * The POS grid renders every product at once, so resolving each one separately would add
     * a query per tile. Same rules as priceForProduct(), applied in PHP over one fetch.
     *
     * @param  iterable<Product>  $products
     * @return array<int, float> product id => unit price
     */
    public function pricesForProducts(iterable $products, ?Warehouse $warehouse = null): array
    {
        $prices = [];
        $simple = [];

        foreach ($products as $product) {
            $prices[(int) $product->id] = $product->getEffectiveSellingPrice();

            if (! $product->isComposite() && ! $product->isVariable()) {
                $simple[(int) $product->id] = $product;
            }
        }

        if ($simple === []) {
            return $prices;
        }

        $batches = Batch::whereIn('product_id', array_keys($simple))
            ->where('quantity', '>', 0)
            ->whereNull('variant_id')
            ->when($warehouse, fn ($q) => $q->where('warehouse_id', $warehouse->id))
            ->orderBy('received_date')
            ->orderBy('id')
            ->get()
            ->groupBy('product_id');

        foreach ($simple as $productId => $product) {
            $group = $batches->get($productId);
            if (! $group || $group->isEmpty()) {
                continue;
            }

            $method = $this->inventoryMethod($product);
            $ordered = $method === 'lifo' ? $group->reverse()->values() : $group;

            $prices[$productId] = $method === 'average'
                ? $this->weightedAverage($ordered, $prices[$productId])
                : $this->weightedOverQuantity($ordered, 1, $prices[$productId]);
        }

        return $prices;
    }

    /**
     * Price for an explicitly chosen batch number (batch picker / batch scan).
     */
    public function priceForBatchNumber(Product $product, ?string $batchNumber, ?Warehouse $warehouse = null, ?int $variantId = null): float
    {
        $variant = $variantId ? ProductVariant::find($variantId) : null;
        $fallback = $variant ? (float) $variant->price : $product->getEffectiveSellingPrice();
        $batchNumber = trim((string) $batchNumber);

        if ($batchNumber === '' || $product->isComposite()) {
            return $fallback;
        }

        // Two variants can now legitimately share a lot number, so the variant narrows it
        // down; without one, only the unattributed (simple-product) row matches.
        $batch = Batch::where('product_id', $product->id)
            ->where('batch_number', $batchNumber)
            ->when($variant, fn ($q) => $q->where('variant_id', $variant->id))
            ->when(! $variant, fn ($q) => $q->whereNull('variant_id'))
            ->when($warehouse, fn ($q) => $q->where('warehouse_id', $warehouse->id))
            ->orderByDesc('quantity')
            ->first();

        return $this->batchPrice($batch, $fallback);
    }

    /**
     * The price a customer actually pays, with batch pricing slotted in underneath the
     * existing customer-group / quantity tiers rather than replacing them.
     *
     * A matching tier is a deliberate override and still wins. Batch pricing only replaces
     * the plain product price that Product::getPriceForCustomer() falls back to when no tier
     * applies, which is exactly the number that used to be wrong for older batches.
     */
    public function priceForCustomer(
        Product $product,
        ?string $customerGroup = null,
        float $quantity = 1,
        ?Warehouse $warehouse = null,
        ?string $serialNumber = null,
        ?int $variantId = null
    ): float {
        $tierPrice = (float) $product->getPriceForCustomer($customerGroup, $quantity);
        $base = $product->getEffectiveSellingPrice();

        // A tier matched — respect it and leave the batch out of it.
        if (abs($tierPrice - $base) > 0.005) {
            return $tierPrice;
        }

        return trim((string) $serialNumber) !== ''
            ? $this->priceForSerialNumber($product, $serialNumber, $warehouse, $quantity, $variantId)
            : $this->priceForProduct($product, $warehouse, $quantity, $variantId);
    }

    /**
     * The variant a scanned serial belongs to, when it is known.
     *
     * A serial names one physical unit, so for a variable product it settles which variant is
     * being sold instead of leaving it to whatever the cashier happened to pick. Null for
     * simple products and for serials created before variants were recorded.
     */
    public function variantIdForSerialNumber(Product $product, ?string $serialNumber): ?int
    {
        $serialNumber = trim((string) $serialNumber);

        if ($serialNumber === '' || ! $product->isVariable()) {
            return null;
        }

        $numbers = array_values(array_filter(array_map('trim', preg_split('/[\s,]+/', $serialNumber))));

        if ($numbers === []) {
            return null;
        }

        $variantIds = ProductSerial::where('product_id', $product->id)
            ->whereIn('serial_number', $numbers)
            ->whereNotNull('variant_id')
            ->distinct()
            ->pluck('variant_id');

        // Only answer when every scanned serial agrees; a mixed line has no single variant.
        return $variantIds->count() === 1 ? (int) $variantIds->first() : null;
    }

    /**
     * Cost of one exact unit identified by its serial, from the same batch row that priced it.
     *
     * Keeping cost and price on one join is the point: it is how the two stay consistent.
     * Returns null when the serial has no batch, so callers keep their existing fallback.
     */
    public function costForSerial(ProductSerial $serial, ?Product $product = null): ?float
    {
        $serial->loadMissing(['batch', 'product']);
        $product = $product ?: $serial->product;

        // Same attribution rule as the price: a merged batch's blended cost is no more
        // trustworthy than its blended price, so callers fall back to the variant cost.
        $batch = $product
            ? $this->batchForUnit($product, $serial->batch, $serial->variant_id)
            : $serial->batch;

        if (! $batch || $batch->unit_cost === null) {
            return null;
        }

        return (float) $batch->unit_cost;
    }

    /**
     * Cost for one or more serials given as a raw string, averaged over those found.
     */
    public function costForSerialNumber(Product $product, ?string $serialNumber): ?float
    {
        $serialNumber = trim((string) $serialNumber);

        if ($serialNumber === '' || ! $product->id) {
            return null;
        }

        $numbers = array_values(array_filter(array_map('trim', preg_split('/[\s,]+/', $serialNumber))));

        if (count($numbers) === 0) {
            return null;
        }

        $serials = ProductSerial::where('product_id', $product->id)
            ->whereIn('serial_number', $numbers)
            ->with('batch')
            ->get();

        $costs = [];
        foreach ($serials as $serial) {
            $cost = $this->costForSerial($serial, $product);
            if ($cost !== null) {
                $costs[] = $cost;
            }
        }

        // Fallback: when a serial is not in product_serials (e.g. PO receive skipped
        // creating the record), resolve the cost from the purchase order item that
        // originally brought this serial into stock.
        if ($costs === []) {
            $costs = $this->costsFromPurchaseOrderItems($product, $numbers);
        }

        if ($costs === []) {
            return null;
        }

        return round(array_sum($costs) / count($costs), 2);
    }

    /**
     * Cost for an explicitly chosen batch number (batch picker / batch scan).
     * Returns null when the batch is not found or has no cost, so callers keep their fallback.
     */
    public function costForBatchNumber(Product $product, ?string $batchNumber, ?Warehouse $warehouse = null, ?int $variantId = null): ?float
    {
        $batchNumber = trim((string) $batchNumber);

        if ($batchNumber === '' || ! $product->id || $product->isComposite()) {
            return null;
        }

        $variant = $variantId ? ProductVariant::find($variantId) : null;

        $batch = Batch::where('product_id', $product->id)
            ->where('batch_number', $batchNumber)
            ->when($variant, fn ($q) => $q->where('variant_id', $variant->id))
            ->when(! $variant, fn ($q) => $q->whereNull('variant_id'))
            ->when($warehouse, fn ($q) => $q->where('warehouse_id', $warehouse->id))
            ->orderByDesc('quantity')
            ->first();

        if (! $batch || $batch->unit_cost === null) {
            return null;
        }

        return (float) $batch->unit_cost;
    }

    /**
     * Resolve unit costs from purchase_order_items when product_serials has no record.
     *
     * Searches the serial_imei column (comma/newline separated) for matching serials
     * and returns the unit_cost from the PO item that brought them in.
     *
     * @return list<float>
     */
    protected function costsFromPurchaseOrderItems(Product $product, array $serialNumbers): array
    {
        $costs = [];

        foreach ($serialNumbers as $sn) {
            $item = PurchaseOrderItem::where('product_id', $product->id)
                ->whereRaw("string_to_array(serial_imei, E'\\n')::text[] @> ARRAY[?]::text[]", [$sn])
                ->orderByDesc('id')
                ->first();

            if ($item && $item->unit_cost !== null) {
                $costs[] = (float) $item->unit_cost;
            }
        }

        return $costs;
    }

    /**
     * Resolve selling price from purchase_order_items when product_serials has no record.
     */
    protected function priceFromPurchaseOrderItems(Product $product, array $serialNumbers): ?float
    {
        foreach ($serialNumbers as $sn) {
            $item = PurchaseOrderItem::where('product_id', $product->id)
                ->whereRaw("string_to_array(serial_imei, E'\\n')::text[] @> ARRAY[?]::text[]", [$sn])
                ->whereNotNull('selling_price')
                ->orderByDesc('id')
                ->first();

            if ($item && $item->selling_price !== null) {
                return (float) $item->selling_price;
            }
        }

        return null;
    }

    /**
     * Batches holding stock, ordered the way the inventory method consumes them.
     *
     * @return Collection<int, Batch>
     */
    protected function batchesInStock(Product $product, ?Warehouse $warehouse, string $method, ?int $variantId = null)
    {
        $direction = $method === 'lifo' ? 'desc' : 'asc';

        return Batch::where('product_id', $product->id)
            ->where('quantity', '>', 0)
            // A variant draws only on batches that name it. Older unattributed rows are left
            // out on purpose: one of them may be a pre-migration merge holding two variants,
            // so its blended price and cost cannot be trusted for either.
            ->when($variantId, fn ($q) => $q->where('variant_id', $variantId))
            ->when(! $variantId, fn ($q) => $q->whereNull('variant_id'))
            ->when($warehouse, fn ($q) => $q->where('warehouse_id', $warehouse->id))
            ->orderBy('received_date', $direction)
            ->orderBy('id', $direction)
            ->get();
    }

    /**
     * Weighted price over the first $quantity units, in batch order.
     *
     * Any quantity beyond what the batches hold is priced at the fallback rather than
     * dropped, so overselling still returns a sensible number instead of skewing the average.
     */
    protected function weightedOverQuantity($batches, float $quantity, float $fallback): float
    {
        $remaining = $quantity;
        $total = 0.0;
        $taken = 0.0;

        foreach ($batches as $batch) {
            if ($remaining <= 0) {
                break;
            }

            $available = (float) $batch->quantity;
            if ($available <= 0) {
                continue;
            }

            $take = min($remaining, $available);
            $total += $take * $this->batchPrice($batch, $fallback);
            $taken += $take;
            $remaining -= $take;
        }

        if ($taken <= 0) {
            return $fallback;
        }

        if ($remaining > 0) {
            $total += $remaining * $fallback;
            $taken += $remaining;
        }

        return round($total / $taken, 2);
    }

    /**
     * Quantity-weighted price across every batch in stock (Average inventory method).
     */
    protected function weightedAverage($batches, float $fallback): float
    {
        $total = 0.0;
        $qty = 0.0;

        foreach ($batches as $batch) {
            $available = (float) $batch->quantity;
            if ($available <= 0) {
                continue;
            }

            $total += $available * $this->batchPrice($batch, $fallback);
            $qty += $available;
        }

        if ($qty <= 0) {
            return $fallback;
        }

        return round($total / $qty, 2);
    }

    /**
     * The batch, but only when it genuinely speaks for this unit.
     *
     * For a variable product an unattributed batch is ambiguous by construction: before
     * variants were tracked, two variants received under one lot number merged into a single
     * row holding both. Reading a price off such a row is exactly the bug being fixed, so a
     * variant is priced only by a batch that names it. Simple products are unaffected — their
     * batches and units are both unattributed, which matches.
     */
    protected function batchForUnit(Product $product, ?Batch $batch, ?int $unitVariantId): ?Batch
    {
        if (! $batch) {
            return null;
        }

        if (! $product->isVariable()) {
            return $batch;
        }

        $batchVariantId = $batch->variant_id ? (int) $batch->variant_id : null;
        $unitVariantId = $unitVariantId ? (int) $unitVariantId : null;

        if ($batchVariantId === null || $batchVariantId !== $unitVariantId) {
            return null;
        }

        return $batch;
    }

    /**
     * A batch's own price, or the product price when the batch predates batch pricing.
     */
    protected function batchPrice(?Batch $batch, float $fallback): float
    {
        if (! $batch || $batch->selling_price === null) {
            return $fallback;
        }

        return (float) $batch->selling_price;
    }

    /**
     * FIFO / LIFO / Average as configured on the product, defaulting to FIFO.
     */
    public function inventoryMethod(Product $product): string
    {
        $method = strtolower((string) ($product->inventory_method ?? 'fifo'));

        return in_array($method, ['fifo', 'lifo', 'average'], true) ? $method : 'fifo';
    }
}
