<?php

namespace App\Modules\Inventory\Commands;

use App\Modules\Crm\Models\Customer;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\BatchPricingService;
use App\Modules\Inventory\Services\BatchService;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductPriceTier;
use App\Modules\Product\Models\ProductSerial;
use App\Modules\Product\Models\ProductVariant;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Models\Supplier;
use App\Modules\Purchase\Services\PurchaseOrderReceiveService;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * End-to-end check that units keep the price and cost they were purchased at.
 *
 * Selling price used to live only on products.selling_price, so receiving a second purchase
 * order at a new price retroactively repriced stock already on the shelf. Price is now held on
 * the batch, beside the cost that was always there. This command drives real purchase orders
 * through the real receive service and asserts the outcomes.
 *
 * Everything runs inside a transaction that is always rolled back, so it is safe to run against
 * production immediately after deploying. Exits non-zero if any check fails.
 */
class VerifyBatchPricing extends Command
{
    protected $signature = 'pos:verify-batch-pricing {--tenant= : Tenant id to run against (defaults to the first tenant)}';

    protected $description = 'Verify batch-level selling price and COGS end to end (read-only; all changes are rolled back)';

    private int $passed = 0;

    private array $failures = [];

    private ?Warehouse $warehouse = null;

    private ?Supplier $supplier = null;

    private ?BatchPricingService $pricing = null;

    private ?PurchaseOrderReceiveService $receive = null;

    public function handle(): int
    {
        $tenant = $this->option('tenant')
            ? Tenant::find($this->option('tenant'))
            : Tenant::first();

        if (! $tenant) {
            $this->error('No tenant found to run against.');

            return self::FAILURE;
        }

        tenancy()->initialize($tenant);
        $this->line("Tenant: <info>{$tenant->id}</info>");

        if (! $this->schemaReady()) {
            return self::FAILURE;
        }

        $this->warehouse = Warehouse::first();
        $this->supplier = Supplier::first();

        if (! $this->warehouse || ! $this->supplier) {
            $this->error('A warehouse and a supplier are required to run this check.');

            return self::FAILURE;
        }

        $this->pricing = app(BatchPricingService::class);
        $this->receive = app(PurchaseOrderReceiveService::class);

        DB::beginTransaction();

        try {
            $this->checkReportedBug();
            $this->checkSameBatchNumber();
            $this->checkPartialReceive();
            $this->checkInventoryMethods();
            $this->checkQuantitySpanningBatches();
            $this->checkVariants();
            $this->checkFallbacks();
            $this->checkPriceTiers();
            $this->checkMergeArithmetic();
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->newLine();
            $this->error('Aborted: '.$e->getMessage());
            $this->line($e->getFile().':'.$e->getLine());

            return self::FAILURE;
        }

        DB::rollBack();

        return $this->report();
    }

    /**
     * The columns and indexes this behaviour depends on. Catches a half-applied deploy before
     * any of the behavioural checks produce confusing failures.
     */
    private function schemaReady(): bool
    {
        $missing = [];

        foreach (['selling_price', 'variant_id'] as $column) {
            if (! Schema::hasColumn('batches', $column)) {
                $missing[] = "batches.{$column}";
            }
        }

        if (! Schema::hasColumn('purchase_order_items', 'selling_price')) {
            $missing[] = 'purchase_order_items.selling_price';
        }

        if (! Schema::hasColumn('product_serials', 'variant_id')) {
            $missing[] = 'product_serials.variant_id';
        }

        foreach (['batches_unique_simple', 'batches_unique_variant'] as $index) {
            if (! DB::selectOne('SELECT 1 FROM pg_indexes WHERE indexname = ?', [$index])) {
                $missing[] = "index {$index}";
            }
        }

        if ($missing !== []) {
            $this->error('Migrations are not fully applied. Missing: '.implode(', ', $missing));
            $this->line('Run: php artisan tenants:migrate --force');

            return false;
        }

        $this->line('Schema: <info>all columns and indexes present</info>');

        return true;
    }

    // ---------------------------------------------------------------- scenarios

    /**
     * The originally reported bug: buy 10 at cost 100 / sell 120, then 10 more at 105 / 125.
     * A serial from the first purchase must still sell at 120.
     */
    private function checkReportedBug(): void
    {
        $this->section('Reported bug: a later purchase must not reprice earlier stock');

        $product = $this->makeProduct('Reported Bug');
        $this->receivePo($product, [['cost' => 100, 'sell' => 120, 'qty' => 10]], 'RB-LOT-1');
        $this->receivePo($product, [['cost' => 105, 'sell' => 125, 'qty' => 10]], 'RB-LOT-2');

        [$first, $second] = $this->batchesOf($product);

        $this->assertSame('first batch keeps its price', $this->price($first), 120.0);
        $this->assertSame('second batch has its own price', $this->price($second), 125.0);

        $firstSerial = $this->serialIn($first);
        $secondSerial = $this->serialIn($second);

        $this->assertSame('serial from purchase 1 sells at 120',
            $this->pricing->priceForSerialNumber($product, $firstSerial, $this->warehouse), 120.0);
        $this->assertSame('serial from purchase 2 sells at 125',
            $this->pricing->priceForSerialNumber($product, $secondSerial, $this->warehouse), 125.0);
        $this->assertSame('COGS for purchase 1 is 100',
            $this->pricing->costForSerialNumber($product, $firstSerial), 100.0);
        $this->assertSame('COGS for purchase 2 is 105',
            $this->pricing->costForSerialNumber($product, $secondSerial), 105.0);

        // A third purchase must leave both earlier batches alone.
        $this->receivePo($product, [['cost' => 110, 'sell' => 130, 'qty' => 10]], 'RB-LOT-3');
        $this->assertSame('a third purchase leaves batch 1 alone',
            $this->pricing->priceForSerialNumber($product, $firstSerial, $this->warehouse), 120.0);

        $this->assertSame('product-level price tracks the newest receipt',
            (float) $product->fresh()->selling_price, 130.0);
        $this->assertSame('product-level cost tracks the newest receipt',
            (float) $product->fresh()->cost_price, 110.0);
    }

    /**
     * Two purchase orders under one batch number must stay separate, since the batch number is
     * typed by hand on the receive screen and nothing stops it repeating.
     */
    private function checkSameBatchNumber(): void
    {
        $this->section('Two purchases under the SAME batch number stay separate');

        $product = $this->makeProduct('Same Number');
        $this->receivePo($product, [['cost' => 100, 'sell' => 120, 'qty' => 10]], 'SHARED');
        $this->receivePo($product, [['cost' => 105, 'sell' => 125, 'qty' => 10]], 'SHARED');

        $batches = $this->batchesOf($product);
        $this->assertSame('two rows, not one merged row', count($batches), 2);
        $this->assertSame('both carry the same batch number',
            $batches[0]->batch_number === $batches[1]->batch_number ? 1 : 0, 1);
        $this->assertSame('first row keeps cost 100', (float) $batches[0]->unit_cost, 100.0);
        $this->assertSame('first row keeps price 120', $this->price($batches[0]), 120.0);
        $this->assertSame('serial from the first purchase sells at 120',
            $this->pricing->priceForSerialNumber($product, $this->serialIn($batches[0]), $this->warehouse), 120.0);
    }

    /**
     * Receiving one purchase order in two parts is still one batch — the split is in delivery,
     * not in what was bought.
     */
    private function checkPartialReceive(): void
    {
        $this->section('One purchase order received in two parts stays one batch');

        $product = $this->makeProduct('Partial');
        $po = $this->makePo($product, [['cost' => 100, 'sell' => 120, 'qty' => 10]]);
        $item = $po->items()->first();

        $this->runReceive($po, [['id' => $item->id, 'received_quantity' => 4, 'batch_number' => 'PARTIAL']]);
        $this->runReceive($po, [['id' => $item->id, 'received_quantity' => 6, 'batch_number' => 'PARTIAL']]);

        $batches = $this->batchesOf($product);
        $this->assertSame('one batch row', count($batches), 1);
        $this->assertSame('quantities added up', (float) $batches[0]->quantity, 10.0);
        $this->assertSame('cost unchanged', (float) $batches[0]->unit_cost, 100.0);
        $this->assertSame('price unchanged', $this->price($batches[0]), 120.0);
    }

    /**
     * With no serial scanned there is no batch yet, so the product's own FIFO/LIFO/Average
     * rule picks one — the same rule that decides which cost layer is consumed.
     */
    private function checkInventoryMethods(): void
    {
        $this->section('Adding without a serial follows the inventory method');

        $product = $this->makeProduct('Methods');
        $this->receivePo($product, [['cost' => 100, 'sell' => 120, 'qty' => 5]], 'M-1');
        $this->receivePo($product, [['cost' => 105, 'sell' => 125, 'qty' => 5]], 'M-2');
        $this->receivePo($product, [['cost' => 110, 'sell' => 130, 'qty' => 5]], 'M-3');

        Product::where('id', $product->id)->update(['inventory_method' => 'fifo']);
        $this->assertSame('FIFO picks the oldest batch',
            $this->pricing->priceForProduct($product->fresh(), $this->warehouse, 1), 120.0);

        Product::where('id', $product->id)->update(['inventory_method' => 'lifo']);
        $this->assertSame('LIFO picks the newest batch',
            $this->pricing->priceForProduct($product->fresh(), $this->warehouse, 1), 130.0);

        Product::where('id', $product->id)->update(['inventory_method' => 'average']);
        $this->assertSame('Average weights every batch in stock',
            $this->pricing->priceForProduct($product->fresh(), $this->warehouse, 1), 125.0);

        // The POS grid resolves every tile in one query; it must agree with the single lookup.
        Product::where('id', $product->id)->update(['inventory_method' => 'fifo']);
        $bulk = $this->pricing->pricesForProducts([$product->fresh()], $this->warehouse);
        $this->assertSame('grid bulk resolver agrees with the single lookup',
            (float) $bulk[$product->id], 120.0);
    }

    /**
     * A quantity larger than the first batch is priced across the batches it actually consumes.
     */
    private function checkQuantitySpanningBatches(): void
    {
        $this->section('A quantity spanning batches is weighted across them');

        $product = $this->makeProduct('Spanning');
        $this->receivePo($product, [['cost' => 100, 'sell' => 120, 'qty' => 5]], 'S-1');
        $this->receivePo($product, [['cost' => 105, 'sell' => 125, 'qty' => 5]], 'S-2');

        $this->assertSame('qty 5 comes entirely from the first batch',
            $this->pricing->priceForProduct($product->fresh(), $this->warehouse, 5), 120.0);
        $this->assertSame('qty 8 is 5 at 120 plus 3 at 125',
            $this->pricing->priceForProduct($product->fresh(), $this->warehouse, 8), 121.88);
        $this->assertSame('qty 10 is two full batches',
            $this->pricing->priceForProduct($product->fresh(), $this->warehouse, 10), 122.5);
    }

    /**
     * Variants own their batches. Two variants received under one batch number must not merge,
     * and a scanned serial must say which variant it is.
     */
    private function checkVariants(): void
    {
        $this->section('Variants keep their own batches, prices and costs');

        $product = $this->makeProduct('Variants', true, 500.00);
        $red = $this->makeVariant($product, 'RED', 200.00);
        $blue = $this->makeVariant($product, 'BLUE', 300.00);

        $this->receivePo($product, [
            ['cost' => 100, 'sell' => 220, 'qty' => 5, 'variant' => $red],
            ['cost' => 150, 'sell' => 330, 'qty' => 5, 'variant' => $blue],
        ], 'V-SHARED');

        $batches = $this->batchesOf($product);
        $this->assertSame('one batch per variant, not one merged row', count($batches), 2);

        $redBatch = collect($batches)->firstWhere('variant_id', $red->id);
        $blueBatch = collect($batches)->firstWhere('variant_id', $blue->id);

        $this->assertSame('red batch keeps cost 100', (float) $redBatch?->unit_cost, 100.0);
        $this->assertSame('blue batch keeps cost 150', (float) $blueBatch?->unit_cost, 150.0);
        $this->assertSame('red batch keeps price 220', $this->price($redBatch), 220.0);
        $this->assertSame('blue batch keeps price 330', $this->price($blueBatch), 330.0);

        $redSerial = $this->serialIn($redBatch);
        $blueSerial = $this->serialIn($blueBatch);

        $this->assertSame('a scanned serial names its own variant',
            (int) $this->pricing->variantIdForSerialNumber($product, $redSerial), (int) $red->id);
        $this->assertSame('red serial prices as red',
            $this->pricing->priceForSerialNumber($product, $redSerial, $this->warehouse), 220.0);
        $this->assertSame('blue serial prices as blue',
            $this->pricing->priceForSerialNumber($product, $blueSerial, $this->warehouse), 330.0);
        $this->assertSame('red COGS is red cost',
            $this->pricing->costForSerialNumber($product, $redSerial), 100.0);
        $this->assertSame('blue COGS is blue cost',
            $this->pricing->costForSerialNumber($product, $blueSerial), 150.0);

        $this->assertSame('the variant price now syncs from the purchase order',
            (float) $red->fresh()->price, 220.0);
        $this->assertSame('the variant cost syncs from the purchase order',
            (float) $red->fresh()->cost, 100.0);

        // A later purchase of one variant must not disturb either variant's existing stock.
        $this->receivePo($product, [['cost' => 130, 'sell' => 260, 'qty' => 5, 'variant' => $red]], 'V-RED-2');
        $this->assertSame('red batch 1 untouched by a later purchase',
            $this->pricing->priceForSerialNumber($product, $redSerial, $this->warehouse), 220.0);
        $this->assertSame('blue untouched by a red purchase',
            $this->pricing->priceForSerialNumber($product, $blueSerial, $this->warehouse), 330.0);
        $this->assertSame('red FIFO without a serial picks its oldest batch',
            $this->pricing->priceForProduct($product->fresh(), $this->warehouse, 1, $red->id), 220.0);

        // A batch with no variant may be a pre-migration merge holding several variants, so it
        // must never price one of them.
        Batch::create([
            'tenant_id' => tenant('id'), 'product_id' => $product->id, 'variant_id' => null,
            'warehouse_id' => $this->warehouse->id, 'batch_number' => 'V-LEGACY',
            'quantity' => 10, 'unit_cost' => 999, 'selling_price' => 999,
            'received_date' => now()->subYear(),
        ]);
        $this->assertSame('an unattributed legacy batch never prices a variant',
            $this->pricing->priceForProduct($product->fresh(), $this->warehouse, 1, $red->id), 220.0);
    }

    /**
     * Anything without a priced batch must behave exactly as it did before batch pricing.
     */
    private function checkFallbacks(): void
    {
        $this->section('Fallbacks preserve the previous behaviour');

        $noBatches = $this->makeProduct('No Batches');
        Product::where('id', $noBatches->id)->update(['selling_price' => 77.00]);
        $this->assertSame('a product with no batches uses the product price',
            $this->pricing->priceForProduct($noBatches->fresh(), $this->warehouse, 1), 77.0);

        $unpriced = $this->makeProduct('Unpriced Batch');
        $this->receivePo($unpriced, [['cost' => 50, 'sell' => 60, 'qty' => 5]], 'U-1');
        Batch::where('product_id', $unpriced->id)->update(['selling_price' => null]);
        Product::where('id', $unpriced->id)->update(['selling_price' => 88.00]);
        $this->assertSame('a batch with no price uses the product price',
            $this->pricing->priceForProduct($unpriced->fresh(), $this->warehouse, 1), 88.0);
        $this->assertSame('a serial on an unpriced batch uses the product price',
            $this->pricing->priceForSerialNumber($unpriced->fresh(), $this->serialIn($this->batchesOf($unpriced)[0]), $this->warehouse), 88.0);

        $composite = $this->makeProduct('Composite Guard');
        Product::where('id', $composite->id)->update(['is_composite' => true, 'product_type' => 'composite', 'selling_price' => 42.00]);
        $this->assertSame('a bundle is priced from its components, never a batch',
            $this->pricing->priceForProduct($composite->fresh(), $this->warehouse, 1),
            $composite->fresh()->getEffectiveSellingPrice());
    }

    /**
     * Customer group pricing is a deliberate override and must still win.
     */
    private function checkPriceTiers(): void
    {
        $this->section('Customer price tiers still override batch pricing');

        $product = $this->makeProduct('Tiers');
        $this->receivePo($product, [['cost' => 100, 'sell' => 120, 'qty' => 5]], 'T-1');

        $this->assertSame('with no tier, the batch price applies',
            $this->pricing->priceForCustomer($product->fresh(), 'retail', 1, $this->warehouse), 120.0);

        ProductPriceTier::create([
            'tenant_id' => tenant('id'), 'product_id' => $product->id,
            'tier_type' => ProductPriceTier::TYPE_CUSTOMER_GROUP,
            'tier_name' => 'wholesale', 'tier_key' => 'wholesale',
            'price' => 90.00, 'min_quantity' => 1, 'is_active' => true,
        ]);

        $this->assertSame('a matching tier beats the batch price',
            $this->pricing->priceForCustomer($product->fresh(), 'wholesale', 1, $this->warehouse), 90.0);
    }

    /**
     * Quantity was incremented before being used in the weighted average, which counted the
     * incoming units at the old cost and inflated every merged batch.
     */
    private function checkMergeArithmetic(): void
    {
        $this->section('Merging into one batch averages cost correctly');

        $product = $this->makeProduct('Merge Maths');
        $batchService = app(BatchService::class);

        $batchService->createOrUpdateBatch($product, $this->warehouse, 5, 100.00, 'MERGE',
            null, null, PurchaseOrder::class, 987654, null, null, 120.00, null);
        $batch = $batchService->createOrUpdateBatch($product, $this->warehouse, 5, 150.00, 'MERGE',
            null, null, PurchaseOrder::class, 987654, null, null, 120.00, null);

        $this->assertSame('quantity accumulated', (float) $batch->fresh()->quantity, 10.0);
        $this->assertSame('cost is the true weighted average', (float) $batch->fresh()->unit_cost, 125.0);
    }

    // ---------------------------------------------------------------- fixtures

    private function makeProduct(string $name, bool $variable = false, float $sellingPrice = 0.0): Product
    {
        return Product::create([
            'tenant_id' => tenant('id'),
            'name' => "[verify] {$name}",
            'sku' => 'VERIFY-'.strtoupper(bin2hex(random_bytes(5))),
            'product_type' => $variable ? 'variable' : 'simple',
            'is_variable' => $variable,
            'is_composite' => false,
            'is_active' => true,
            'track_inventory' => true,
            'inventory_method' => 'fifo',
            'cost_price' => 0,
            'selling_price' => $sellingPrice,
            'stock_quantity' => 0,
            'min_stock_level' => 0,
            'unit' => 'pcs',
            'attributes' => ['batch_tracking' => ['enabled' => true]],
        ]);
    }

    private function makeVariant(Product $product, string $tag, float $price): ProductVariant
    {
        return ProductVariant::create([
            'tenant_id' => tenant('id'),
            'product_id' => $product->id,
            'sku' => "VERIFY-{$tag}-".strtoupper(bin2hex(random_bytes(4))),
            'price' => $price,
            'cost' => 0,
            'stock_quantity' => 0,
            'is_active' => true,
        ]);
    }

    /**
     * @param  array<int, array{cost:float|int, sell:float|int, qty:int, variant?:ProductVariant}>  $lines
     */
    private function makePo(Product $product, array $lines): PurchaseOrder
    {
        $po = PurchaseOrder::create([
            'tenant_id' => tenant('id'),
            'po_number' => 'VERIFY-'.strtoupper(bin2hex(random_bytes(5))),
            'supplier_id' => $this->supplier->id,
            'warehouse_id' => $this->warehouse->id,
            'order_date' => now(),
            'status' => 'pending',
            'tax_rate' => 0,
        ]);

        foreach ($lines as $line) {
            $po->items()->create([
                'tenant_id' => tenant('id'),
                'product_id' => $product->id,
                'variant_id' => isset($line['variant']) ? $line['variant']->id : null,
                'quantity' => $line['qty'],
                'unit_cost' => $line['cost'],
                'selling_price' => $line['sell'],
                'discount_rate' => 0,
                'tax_rate' => 0,
            ]);
        }

        $po->calculateTotals();

        return $po;
    }

    /**
     * @param  array<int, array{cost:float|int, sell:float|int, qty:int, variant?:ProductVariant}>  $lines
     */
    private function receivePo(Product $product, array $lines, string $batchNumber): void
    {
        $po = $this->makePo($product, $lines);
        $payload = [];

        foreach ($po->items as $index => $item) {
            $payload[] = [
                'id' => $item->id,
                'received_quantity' => $lines[$index]['qty'],
                'batch_number' => $batchNumber,
            ];
        }

        $this->runReceive($po, $payload);
    }

    private function runReceive(PurchaseOrder $po, array $items): void
    {
        $this->receive->processSynchronously($po->fresh('items'), ['items' => $items]);
    }

    /** @return array<int, Batch> */
    private function batchesOf(Product $product): array
    {
        return Batch::where('product_id', $product->id)->orderBy('id')->get()->all();
    }

    private function serialIn(?Batch $batch): ?string
    {
        return $batch
            ? ProductSerial::where('batch_id', $batch->id)->orderBy('id')->value('serial_number')
            : null;
    }

    private function price(?Batch $batch): float
    {
        return $batch && $batch->selling_price !== null ? (float) $batch->selling_price : -1.0;
    }

    // ---------------------------------------------------------------- output

    private function section(string $title): void
    {
        $this->newLine();
        $this->line("<comment>{$title}</comment>");
    }

    private function assertSame(string $label, $actual, $expected): void
    {
        $ok = is_float($expected) || is_float($actual)
            ? abs((float) $actual - (float) $expected) < 0.005
            : $actual === $expected;

        if ($ok) {
            $this->passed++;
            $this->line(sprintf('  <info>PASS</info>  %s', $label));

            return;
        }

        $this->failures[] = $label;
        $this->line(sprintf('  <error>FAIL</error>  %s (got %s, expected %s)',
            $label, var_export($actual, true), var_export($expected, true)));
    }

    private function report(): int
    {
        $this->newLine();

        if ($this->failures === []) {
            $this->info("All {$this->passed} checks passed. Nothing was written — the transaction was rolled back.");

            return self::SUCCESS;
        }

        $this->error(sprintf('%d passed, %d FAILED:', $this->passed, count($this->failures)));

        foreach ($this->failures as $failure) {
            $this->line("  - {$failure}");
        }

        return self::FAILURE;
    }
}
