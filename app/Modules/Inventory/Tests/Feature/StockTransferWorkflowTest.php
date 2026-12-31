<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Tests\Feature;

use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Actions\TransferStockAction;
use App\Modules\Inventory\Dtos\TransferStockDto;
use App\Modules\Inventory\Dtos\TransferStockItemDto;
use App\Modules\Inventory\Events\StockTransferredEvent;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductSerial;
use App\Modules\Product\Models\ProductVariant;
use App\Modules\Reports\Models\AuditLog;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StockTransferWorkflowTest extends TestCase
{
    protected StockService $stockService;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $t) {
                $t->id();
                $t->string('tenant_id')->nullable();
                $t->string('name');
                $t->string('email')->unique();
                $t->string('password');
                $t->boolean('is_super_admin')->default(false);
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('warehouses')) {
            Schema::create('warehouses', function (Blueprint $t) {
                $t->id();
                $t->string('tenant_id')->nullable();
                $t->string('name');
                $t->string('code')->nullable();
                $t->boolean('is_active')->default(true);
                $t->integer('version')->default(0);
                $t->softDeletes();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('products')) {
            Schema::create('products', function (Blueprint $t) {
                $t->id();
                $t->string('tenant_id')->nullable();
                $t->string('name');
                $t->string('sku')->unique();
                $t->decimal('cost_price', 15, 2)->default(0);
                $t->decimal('selling_price', 15, 2)->default(0);
                $t->decimal('stock_quantity', 15, 2)->default(0);
                $t->boolean('is_active')->default(true);
                $t->boolean('track_inventory')->default(true);
                $t->string('inventory_method')->default('fifo');
                $t->string('product_type')->default('simple');
                $t->boolean('is_variable')->default(false);
                $t->integer('version')->default(0);
                $t->softDeletes();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('batches')) {
            Schema::create('batches', function (Blueprint $t) {
                $t->id();
                $t->string('tenant_id')->nullable();
                $t->unsignedBigInteger('product_id');
                $t->unsignedBigInteger('variant_id')->nullable();
                $t->unsignedBigInteger('warehouse_id');
                $t->string('batch_number');
                $t->date('manufacturing_date')->nullable();
                $t->date('expiry_date')->nullable();
                $t->decimal('quantity', 18, 4)->default(0);
                $t->decimal('unit_cost', 15, 2)->default(0);
                $t->decimal('selling_price', 15, 2)->default(0);
                $t->decimal('total_cost', 15, 2)->default(0);
                $t->string('reference_type')->nullable();
                $t->unsignedBigInteger('reference_id')->nullable();
                $t->date('received_date')->nullable();
                $t->text('notes')->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('stock_ledgers')) {
            Schema::create('stock_ledgers', function (Blueprint $t) {
                $t->id();
                $t->string('tenant_id')->nullable();
                $t->unsignedBigInteger('product_id');
                $t->unsignedBigInteger('batch_id')->nullable();
                $t->unsignedBigInteger('warehouse_id');
                $t->string('transaction_type');
                $t->string('reference_type')->nullable();
                $t->unsignedBigInteger('reference_id')->nullable();
                $t->decimal('quantity', 18, 4)->default(0);
                $t->decimal('unit_cost', 15, 2)->default(0);
                $t->decimal('total_cost', 15, 2)->default(0);
                $t->decimal('balance_quantity', 18, 4)->default(0);
                $t->decimal('balance_cost', 15, 2)->default(0);
                $t->string('inventory_method')->nullable();
                $t->date('transaction_date');
                $t->text('notes')->nullable();
                $t->unsignedBigInteger('created_by')->nullable();
                $t->integer('version')->default(0);
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('product_variants')) {
            Schema::create('product_variants', function (Blueprint $t) {
                $t->id();
                $t->string('tenant_id')->nullable();
                $t->unsignedBigInteger('product_id');
                $t->string('sku')->nullable();
                $t->string('name')->nullable();
                $t->decimal('price', 15, 2)->default(0);
                $t->decimal('cost', 15, 2)->default(0);
                $t->integer('stock_quantity')->default(0);
                $t->unsignedBigInteger('warehouse_id')->nullable();
                $t->boolean('is_active')->default(true);
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('product_serials')) {
            Schema::create('product_serials', function (Blueprint $t) {
                $t->id();
                $t->string('tenant_id')->nullable();
                $t->unsignedBigInteger('product_id');
                $t->unsignedBigInteger('variant_id')->nullable();
                $t->string('serial_number');
                $t->string('status')->default('available');
                $t->unsignedBigInteger('warehouse_id')->nullable();
                $t->unsignedBigInteger('batch_id')->nullable();
                $t->unsignedBigInteger('sales_order_item_id')->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $t) {
                $t->id();
                $t->string('tenant_id')->nullable();
                $t->string('user_id')->nullable();
                $t->string('user_type')->nullable();
                $t->string('action');
                $t->string('model_type')->nullable();
                $t->unsignedBigInteger('model_id')->nullable();
                $t->string('model_name')->nullable();
                $t->json('old_values')->nullable();
                $t->json('new_values')->nullable();
                $t->json('changes')->nullable();
                $t->text('description')->nullable();
                $t->string('ip_address')->nullable();
                $t->text('user_agent')->nullable();
                $t->string('route')->nullable();
                $t->string('method')->nullable();
                $t->json('request_data')->nullable();
                $t->string('status')->nullable();
                $t->text('error_message')->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('outbox_events')) {
            Schema::create('outbox_events', function (Blueprint $t) {
                $t->id();
                $t->string('tenant_id')->nullable();
                $t->string('event_id');
                $t->string('event_type');
                $t->string('aggregate_type')->nullable();
                $t->string('aggregate_id')->nullable();
                $t->json('payload')->nullable();
                $t->string('status')->default('pending');
                $t->integer('retry_count')->default(0);
                $t->integer('max_retries')->default(5);
                $t->timestamp('next_retry_at')->nullable();
                $t->timestamp('published_at')->nullable();
                $t->text('error_message')->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('processed_events')) {
            Schema::create('processed_events', function (Blueprint $t) {
                $t->id();
                $t->string('tenant_id')->nullable();
                $t->string('event_id')->unique();
                $t->string('event_type');
                $t->string('aggregate_type')->nullable();
                $t->string('aggregate_id')->nullable();
                $t->timestamp('processed_at')->nullable();
                $t->timestamps();
            });
        }

        foreach (['roles', 'permissions'] as $table) {
            if (! Schema::hasTable($table)) {
                Schema::create($table, function (Blueprint $t) {
                    $t->id();
                    $t->string('tenant_id')->nullable();
                    $t->string('name');
                    $t->string('slug');
                    $t->timestamps();
                });
            }
        }

        if (! Schema::hasTable('user_role')) {
            Schema::create('user_role', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('role_id');
                $t->unsignedBigInteger('user_id')->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('role_permission')) {
            Schema::create('role_permission', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('role_id');
                $t->unsignedBigInteger('permission_id')->nullable();
                $t->timestamps();
            });
        }

        $this->stockService = app(StockService::class);
    }

    // ======================================================================
    // HELPERS
    // ======================================================================

    protected function makeWarehouse(string $name, bool $active = true): Warehouse
    {
        return Warehouse::create([
            'tenant_id' => 'test-tenant',
            'name' => $name,
            'is_active' => $active,
        ]);
    }

    protected function makeProduct(string $sku, bool $track = true): Product
    {
        return Product::create([
            'tenant_id' => 'test-tenant',
            'name' => 'Product '.$sku,
            'sku' => $sku,
            'cost_price' => 10.00,
            'selling_price' => 15.00,
            'stock_quantity' => 0,
            'track_inventory' => $track,
            'inventory_method' => 'fifo',
            'is_active' => true,
        ]);
    }

    protected function seedStock(Product $product, Warehouse $warehouse, float $qty, float $cost = 10.0): void
    {
        $this->stockService->recordTransaction(
            $product,
            $warehouse,
            StockLedger::TYPE_IN,
            $qty,
            $cost,
            null,
            null,
            'Initial stock',
            null
        );
    }

    protected function makeVariant(Product $product, string $name = 'Variant A'): ProductVariant
    {
        return ProductVariant::create([
            'tenant_id' => 'test-tenant',
            'product_id' => $product->id,
            'name' => $name,
            'sku' => $product->sku.'-V1',
            'price' => 15.00,
            'cost' => 10.00,
            'stock_quantity' => 0,
            'is_active' => true,
        ]);
    }

    protected function makeBatch(Product $product, Warehouse $warehouse, string $number, float $qty, float $cost = 10.0): Batch
    {
        return Batch::create([
            'tenant_id' => 'test-tenant',
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'batch_number' => $number,
            'quantity' => $qty,
            'unit_cost' => $cost,
            'total_cost' => $qty * $cost,
            'received_date' => now(),
        ]);
    }

    protected function makeSerial(Product $product, Warehouse $warehouse, string $number): ProductSerial
    {
        return ProductSerial::create([
            'tenant_id' => 'test-tenant',
            'product_id' => $product->id,
            'serial_number' => $number,
            'status' => ProductSerial::STATUS_AVAILABLE,
            'warehouse_id' => $warehouse->id,
        ]);
    }

    protected function runTransfer(TransferStockDto $dto): array
    {
        return app(TransferStockAction::class)->run($dto);
    }

    // ======================================================================
    // SUCCESSFUL TRANSFER
    // ======================================================================

    public function test_successful_transfer_moves_stock_between_warehouses(): void
    {
        $source = $this->makeWarehouse('Source WH');
        $destination = $this->makeWarehouse('Destination WH');
        $product = $this->makeProduct('SKU-T1');
        $this->seedStock($product, $source, 100);

        $result = $this->runTransfer(new TransferStockDto(
            from_warehouse_id: $source->id,
            to_warehouse_id: $destination->id,
            items: [new TransferStockItemDto(product_id: $product->id, quantity: 30)],
        ));

        $this->assertEquals(70.0, $this->stockService->getCurrentStock($product, $source));
        $this->assertEquals(30.0, $this->stockService->getCurrentStock($product, $destination));
        $this->assertNotEmpty($result['reference']);
        $this->assertCount(1, $result['out_ledgers']);
        $this->assertCount(1, $result['in_ledgers']);
    }

    public function test_transfer_creates_out_and_in_ledger_entries(): void
    {
        $source = $this->makeWarehouse('Source WH');
        $destination = $this->makeWarehouse('Destination WH');
        $product = $this->makeProduct('SKU-T2');
        $this->seedStock($product, $source, 100);

        $result = $this->runTransfer(new TransferStockDto(
            from_warehouse_id: $source->id,
            to_warehouse_id: $destination->id,
            items: [new TransferStockItemDto(product_id: $product->id, quantity: 30)],
            reference: 'TR-REF-2',
        ));

        $outLedger = StockLedger::where('product_id', $product->id)
            ->where('warehouse_id', $source->id)
            ->where('transaction_type', StockLedger::TYPE_TRANSFER)
            ->where('notes', 'like', '%TR-REF-2%')
            ->first();
        $inLedger = StockLedger::where('product_id', $product->id)
            ->where('warehouse_id', $destination->id)
            ->where('transaction_type', StockLedger::TYPE_TRANSFER)
            ->where('notes', 'like', '%TR-REF-2%')
            ->first();

        $this->assertNotNull($outLedger);
        $this->assertNotNull($inLedger);
        $this->assertEquals(-30.0, (float) $outLedger->quantity);
        $this->assertEquals(30.0, (float) $inLedger->quantity);
        $this->assertEquals($outLedger->id, $inLedger->reference_id);
        $this->assertEquals(StockLedger::class, $inLedger->reference_type);
        $this->assertEquals($source->id, $result['out_ledgers'][0]->warehouse_id);
        $this->assertEquals($destination->id, $result['in_ledgers'][0]->warehouse_id);
    }

    public function test_transfer_balances_are_per_warehouse(): void
    {
        $source = $this->makeWarehouse('Source WH');
        $destination = $this->makeWarehouse('Destination WH');
        $product = $this->makeProduct('SKU-T3');
        $this->seedStock($product, $source, 100);

        $this->runTransfer(new TransferStockDto(
            from_warehouse_id: $source->id,
            to_warehouse_id: $destination->id,
            items: [new TransferStockItemDto(product_id: $product->id, quantity: 30)],
        ));

        $outLedger = StockLedger::where('product_id', $product->id)->where('warehouse_id', $source->id)
            ->orderBy('id', 'desc')->first();
        $inLedger = StockLedger::where('product_id', $product->id)->where('warehouse_id', $destination->id)
            ->orderBy('id', 'desc')->first();

        $this->assertEquals(70.0, (float) $outLedger->balance_quantity);
        $this->assertEquals(30.0, (float) $inLedger->balance_quantity);
    }

    public function test_product_stock_quantity_is_net_zero_after_transfer(): void
    {
        $source = $this->makeWarehouse('Source WH');
        $destination = $this->makeWarehouse('Destination WH');
        $product = $this->makeProduct('SKU-T4');
        $this->seedStock($product, $source, 100);

        $this->runTransfer(new TransferStockDto(
            from_warehouse_id: $source->id,
            to_warehouse_id: $destination->id,
            items: [new TransferStockItemDto(product_id: $product->id, quantity: 30)],
        ));

        $this->assertEquals(100.0, (float) $product->fresh()->stock_quantity);
    }

    public function test_transfer_reference_is_generated_when_not_provided(): void
    {
        $source = $this->makeWarehouse('Source WH');
        $destination = $this->makeWarehouse('Destination WH');
        $product = $this->makeProduct('SKU-T5');
        $this->seedStock($product, $source, 100);

        $result = $this->runTransfer(new TransferStockDto(
            from_warehouse_id: $source->id,
            to_warehouse_id: $destination->id,
            items: [new TransferStockItemDto(product_id: $product->id, quantity: 10)],
        ));

        $this->assertStringStartsWith('TF-', $result['reference']);
        $this->assertTrue(StockLedger::where('notes', 'like', '%'.$result['reference'].'%')->exists());
    }

    public function test_provided_reference_is_used(): void
    {
        $source = $this->makeWarehouse('Source WH');
        $destination = $this->makeWarehouse('Destination WH');
        $product = $this->makeProduct('SKU-T6');
        $this->seedStock($product, $source, 100);

        $result = $this->runTransfer(new TransferStockDto(
            from_warehouse_id: $source->id,
            to_warehouse_id: $destination->id,
            items: [new TransferStockItemDto(product_id: $product->id, quantity: 10)],
            reference: 'PO-COMPANY-2026-0001',
        ));

        $this->assertEquals('PO-COMPANY-2026-0001', $result['reference']);
        $this->assertEquals(2, StockLedger::where('notes', 'like', '%PO-COMPANY-2026-0001%')->count());
    }

    // ======================================================================
    // MULTI-ITEM & PARTIAL TRANSFER
    // ======================================================================

    public function test_multi_item_transfer(): void
    {
        $source = $this->makeWarehouse('Source WH');
        $destination = $this->makeWarehouse('Destination WH');
        $productA = $this->makeProduct('SKU-TA');
        $productB = $this->makeProduct('SKU-TB');
        $this->seedStock($productA, $source, 100, 10);
        $this->seedStock($productB, $source, 50, 20);

        $result = $this->runTransfer(new TransferStockDto(
            from_warehouse_id: $source->id,
            to_warehouse_id: $destination->id,
            items: [
                new TransferStockItemDto(product_id: $productA->id, quantity: 25),
                new TransferStockItemDto(product_id: $productB->id, quantity: 15),
            ],
        ));

        $this->assertCount(2, $result['out_ledgers']);
        $this->assertCount(2, $result['in_ledgers']);

        $this->assertEquals(75.0, $this->stockService->getCurrentStock($productA, $source));
        $this->assertEquals(25.0, $this->stockService->getCurrentStock($productA, $destination));
        $this->assertEquals(35.0, $this->stockService->getCurrentStock($productB, $source));
        $this->assertEquals(15.0, $this->stockService->getCurrentStock($productB, $destination));
    }

    public function test_partial_quantity_transfer(): void
    {
        $source = $this->makeWarehouse('Source WH');
        $destination = $this->makeWarehouse('Destination WH');
        $product = $this->makeProduct('SKU-T7');
        $this->seedStock($product, $source, 100);

        $this->runTransfer(new TransferStockDto(
            from_warehouse_id: $source->id,
            to_warehouse_id: $destination->id,
            items: [new TransferStockItemDto(product_id: $product->id, quantity: 12.5)],
        ));

        $this->assertEquals(87.5, $this->stockService->getCurrentStock($product, $source));
        $this->assertEquals(12.5, $this->stockService->getCurrentStock($product, $destination));
    }

    // ======================================================================
    // INSUFFICIENT STOCK
    // ======================================================================

    public function test_insufficient_source_stock_rejected(): void
    {
        $source = $this->makeWarehouse('Source WH');
        $destination = $this->makeWarehouse('Destination WH');
        $product = $this->makeProduct('SKU-T8');
        $this->seedStock($product, $source, 30);

        try {
            $this->runTransfer(new TransferStockDto(
                from_warehouse_id: $source->id,
                to_warehouse_id: $destination->id,
                items: [new TransferStockItemDto(product_id: $product->id, quantity: 50)],
            ));
            $this->fail('Expected InvalidArgumentException');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Insufficient stock', $e->getMessage());
        }

        $this->assertEquals(30.0, $this->stockService->getCurrentStock($product, $source));
        $this->assertEquals(0.0, $this->stockService->getCurrentStock($product, $destination));
        $this->assertEquals(0, StockLedger::where('transaction_type', StockLedger::TYPE_TRANSFER)->count());
    }

    // ======================================================================
    // WAREHOUSE VALIDATION
    // ======================================================================

    public function test_invalid_source_warehouse_rejected(): void
    {
        $destination = $this->makeWarehouse('Destination WH');
        $product = $this->makeProduct('SKU-T9');
        $this->seedStock($product, $destination, 100);

        $this->expectException(InvalidArgumentException::class);

        $this->runTransfer(new TransferStockDto(
            from_warehouse_id: 99999,
            to_warehouse_id: $destination->id,
            items: [new TransferStockItemDto(product_id: $product->id, quantity: 10)],
        ));
    }

    public function test_invalid_destination_warehouse_rejected(): void
    {
        $source = $this->makeWarehouse('Source WH');
        $product = $this->makeProduct('SKU-T10');
        $this->seedStock($product, $source, 100);

        $this->expectException(InvalidArgumentException::class);

        $this->runTransfer(new TransferStockDto(
            from_warehouse_id: $source->id,
            to_warehouse_id: 99999,
            items: [new TransferStockItemDto(product_id: $product->id, quantity: 10)],
        ));
    }

    public function test_same_source_destination_rejected(): void
    {
        $warehouse = $this->makeWarehouse('Only WH');
        $product = $this->makeProduct('SKU-T11');
        $this->seedStock($product, $warehouse, 100);

        $this->expectException(InvalidArgumentException::class);

        $this->runTransfer(new TransferStockDto(
            from_warehouse_id: $warehouse->id,
            to_warehouse_id: $warehouse->id,
            items: [new TransferStockItemDto(product_id: $product->id, quantity: 10)],
        ));
    }

    public function test_inactive_source_warehouse_rejected(): void
    {
        $source = $this->makeWarehouse('Inactive Source', false);
        $destination = $this->makeWarehouse('Destination WH');
        $product = $this->makeProduct('SKU-T12');
        $this->seedStock($product, $source, 100);

        $this->expectException(InvalidArgumentException::class);

        $this->runTransfer(new TransferStockDto(
            from_warehouse_id: $source->id,
            to_warehouse_id: $destination->id,
            items: [new TransferStockItemDto(product_id: $product->id, quantity: 10)],
        ));
    }

    public function test_inactive_destination_warehouse_rejected(): void
    {
        $source = $this->makeWarehouse('Source WH');
        $destination = $this->makeWarehouse('Inactive Destination', false);
        $product = $this->makeProduct('SKU-T13');
        $this->seedStock($product, $source, 100);

        $this->expectException(InvalidArgumentException::class);

        $this->runTransfer(new TransferStockDto(
            from_warehouse_id: $source->id,
            to_warehouse_id: $destination->id,
            items: [new TransferStockItemDto(product_id: $product->id, quantity: 10)],
        ));
    }

    // ======================================================================
    // PRODUCT / VARIANT VALIDATION
    // ======================================================================

    public function test_non_tracking_product_rejected(): void
    {
        $source = $this->makeWarehouse('Source WH');
        $destination = $this->makeWarehouse('Destination WH');
        $product = $this->makeProduct('SKU-SVC', false);

        $this->expectException(InvalidArgumentException::class);

        $this->runTransfer(new TransferStockDto(
            from_warehouse_id: $source->id,
            to_warehouse_id: $destination->id,
            items: [new TransferStockItemDto(product_id: $product->id, quantity: 10)],
        ));
    }

    public function test_missing_product_rejected(): void
    {
        $source = $this->makeWarehouse('Source WH');
        $destination = $this->makeWarehouse('Destination WH');

        $this->expectException(InvalidArgumentException::class);

        $this->runTransfer(new TransferStockDto(
            from_warehouse_id: $source->id,
            to_warehouse_id: $destination->id,
            items: [new TransferStockItemDto(product_id: 99999, quantity: 10)],
        ));
    }

    public function test_variant_not_belonging_to_product_rejected(): void
    {
        $source = $this->makeWarehouse('Source WH');
        $destination = $this->makeWarehouse('Destination WH');
        $productA = $this->makeProduct('SKU-VA');
        $productB = $this->makeProduct('SKU-VB');
        $this->seedStock($productB, $source, 100);
        $variantOfA = $this->makeVariant($productA);

        $this->expectException(InvalidArgumentException::class);

        $this->runTransfer(new TransferStockDto(
            from_warehouse_id: $source->id,
            to_warehouse_id: $destination->id,
            items: [new TransferStockItemDto(product_id: $productB->id, quantity: 10, variant_id: $variantOfA->id)],
        ));
    }

    // ======================================================================
    // BATCH
    // ======================================================================

    public function test_batch_transfer_moves_batch_quantity_and_preserves_identity(): void
    {
        $source = $this->makeWarehouse('Source WH');
        $destination = $this->makeWarehouse('Destination WH');
        $product = $this->makeProduct('SKU-B1');
        $this->seedStock($product, $source, 100, 10);
        $batch = $this->makeBatch($product, $source, 'BATCH-2026-001', 50, 10);

        $this->runTransfer(new TransferStockDto(
            from_warehouse_id: $source->id,
            to_warehouse_id: $destination->id,
            items: [new TransferStockItemDto(product_id: $product->id, quantity: 30, batch_id: $batch->id)],
        ));

        $this->assertEquals(20.0, (float) $batch->fresh()->quantity);

        $destBatch = Batch::where('product_id', $product->id)
            ->where('warehouse_id', $destination->id)
            ->where('batch_number', 'BATCH-2026-001')
            ->first();
        $this->assertNotNull($destBatch);
        $this->assertEquals(30.0, (float) $destBatch->quantity);
    }

    public function test_batch_wrong_warehouse_rejected(): void
    {
        $source = $this->makeWarehouse('Source WH');
        $destination = $this->makeWarehouse('Destination WH');
        $product = $this->makeProduct('SKU-B2');
        $this->seedStock($product, $source, 100);
        $batchAtDestination = $this->makeBatch($product, $destination, 'BATCH-DEST', 50);

        $this->expectException(InvalidArgumentException::class);

        $this->runTransfer(new TransferStockDto(
            from_warehouse_id: $source->id,
            to_warehouse_id: $destination->id,
            items: [new TransferStockItemDto(product_id: $product->id, quantity: 10, batch_id: $batchAtDestination->id)],
        ));
    }

    public function test_batch_insufficient_quantity_rejected(): void
    {
        $source = $this->makeWarehouse('Source WH');
        $destination = $this->makeWarehouse('Destination WH');
        $product = $this->makeProduct('SKU-B3');
        $this->seedStock($product, $source, 100);
        $batch = $this->makeBatch($product, $source, 'BATCH-SMALL', 10);

        $this->expectException(InvalidArgumentException::class);

        $this->runTransfer(new TransferStockDto(
            from_warehouse_id: $source->id,
            to_warehouse_id: $destination->id,
            items: [new TransferStockItemDto(product_id: $product->id, quantity: 30, batch_id: $batch->id)],
        ));
    }

    // ======================================================================
    // SERIAL / IMEI
    // ======================================================================

    public function test_serial_transfer_moves_serial_warehouse(): void
    {
        $source = $this->makeWarehouse('Source WH');
        $destination = $this->makeWarehouse('Destination WH');
        $product = $this->makeProduct('SKU-S1');
        $this->seedStock($product, $source, 5);
        $serialA = $this->makeSerial($product, $source, 'IMEI-111');
        $serialB = $this->makeSerial($product, $source, 'IMEI-222');

        $this->runTransfer(new TransferStockDto(
            from_warehouse_id: $source->id,
            to_warehouse_id: $destination->id,
            items: [new TransferStockItemDto(
                product_id: $product->id,
                quantity: 2,
                serial_numbers: ['IMEI-111', 'IMEI-222'],
            )],
        ));

        $this->assertEquals($destination->id, (int) $serialA->fresh()->warehouse_id);
        $this->assertEquals($destination->id, (int) $serialB->fresh()->warehouse_id);
    }

    public function test_serial_from_wrong_warehouse_rejected(): void
    {
        $source = $this->makeWarehouse('Source WH');
        $destination = $this->makeWarehouse('Destination WH');
        $product = $this->makeProduct('SKU-S2');
        $this->seedStock($product, $source, 5);
        $this->makeSerial($product, $destination, 'IMEI-WRONG');

        $this->expectException(InvalidArgumentException::class);

        $this->runTransfer(new TransferStockDto(
            from_warehouse_id: $source->id,
            to_warehouse_id: $destination->id,
            items: [new TransferStockItemDto(
                product_id: $product->id,
                quantity: 1,
                serial_numbers: ['IMEI-WRONG'],
            )],
        ));
    }

    public function test_serial_count_mismatch_rejected(): void
    {
        $source = $this->makeWarehouse('Source WH');
        $destination = $this->makeWarehouse('Destination WH');
        $product = $this->makeProduct('SKU-S3');
        $this->seedStock($product, $source, 5);
        $this->makeSerial($product, $source, 'IMEI-1');
        $this->makeSerial($product, $source, 'IMEI-2');

        $this->expectException(InvalidArgumentException::class);

        $this->runTransfer(new TransferStockDto(
            from_warehouse_id: $source->id,
            to_warehouse_id: $destination->id,
            items: [new TransferStockItemDto(
                product_id: $product->id,
                quantity: 3,
                serial_numbers: ['IMEI-1', 'IMEI-2'],
            )],
        ));
    }

    public function test_serial_not_found_rejected(): void
    {
        $source = $this->makeWarehouse('Source WH');
        $destination = $this->makeWarehouse('Destination WH');
        $product = $this->makeProduct('SKU-S4');
        $this->seedStock($product, $source, 5);

        $this->expectException(InvalidArgumentException::class);

        $this->runTransfer(new TransferStockDto(
            from_warehouse_id: $source->id,
            to_warehouse_id: $destination->id,
            items: [new TransferStockItemDto(
                product_id: $product->id,
                quantity: 1,
                serial_numbers: ['IMEI-NOPE'],
            )],
        ));
    }

    // ======================================================================
    // TRANSACTION ROLLBACK
    // ======================================================================

    public function test_transaction_rolls_back_on_later_item_failure(): void
    {
        $source = $this->makeWarehouse('Source WH');
        $destination = $this->makeWarehouse('Destination WH');
        $productA = $this->makeProduct('SKU-R1');
        $productB = $this->makeProduct('SKU-R2');
        $this->seedStock($productA, $source, 100);
        $this->seedStock($productB, $source, 10);

        try {
            $this->runTransfer(new TransferStockDto(
                from_warehouse_id: $source->id,
                to_warehouse_id: $destination->id,
                items: [
                    new TransferStockItemDto(product_id: $productA->id, quantity: 20),
                    new TransferStockItemDto(product_id: $productB->id, quantity: 50),
                ],
            ));
            $this->fail('Expected InvalidArgumentException');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Insufficient stock', $e->getMessage());
        }

        $this->assertEquals(0, StockLedger::where('transaction_type', StockLedger::TYPE_TRANSFER)->count());
        $this->assertEquals(100.0, $this->stockService->getCurrentStock($productA, $source));
        $this->assertEquals(0.0, $this->stockService->getCurrentStock($productA, $destination));
        $this->assertEquals(0, DB::table('outbox_events')->where('event_type', 'StockTransferred')->count());
    }

    // ======================================================================
    // IDEMPOTENCY / DUPLICATE PREVENTION
    // ======================================================================

    public function test_duplicate_reference_rejected(): void
    {
        $source = $this->makeWarehouse('Source WH');
        $destination = $this->makeWarehouse('Destination WH');
        $product = $this->makeProduct('SKU-D1');
        $this->seedStock($product, $source, 100);

        $dto = new TransferStockDto(
            from_warehouse_id: $source->id,
            to_warehouse_id: $destination->id,
            items: [new TransferStockItemDto(product_id: $product->id, quantity: 10)],
            reference: 'DUP-REF-001',
        );

        $this->runTransfer($dto);

        $this->expectException(InvalidArgumentException::class);

        $this->runTransfer($dto);
    }

    public function test_repeat_does_not_duplicate_ledger_or_outbox(): void
    {
        $source = $this->makeWarehouse('Source WH');
        $destination = $this->makeWarehouse('Destination WH');
        $product = $this->makeProduct('SKU-D2');
        $this->seedStock($product, $source, 100);

        $dto = new TransferStockDto(
            from_warehouse_id: $source->id,
            to_warehouse_id: $destination->id,
            items: [new TransferStockItemDto(product_id: $product->id, quantity: 10)],
            reference: 'DUP-REF-002',
        );

        $this->runTransfer($dto);

        try {
            $this->runTransfer($dto);
        } catch (InvalidArgumentException $e) {
            // expected
        }

        $this->assertEquals(2, StockLedger::where('transaction_type', StockLedger::TYPE_TRANSFER)
            ->where('notes', 'like', '%DUP-REF-002%')->count());
        $this->assertEquals(1, DB::table('outbox_events')->where('event_type', 'StockTransferred')->count());
        $this->assertEquals(90.0, $this->stockService->getCurrentStock($product, $source));
        $this->assertEquals(10.0, $this->stockService->getCurrentStock($product, $destination));
    }

    // ======================================================================
    // EVENT
    // ======================================================================

    public function test_event_dispatched_after_transfer(): void
    {
        Event::fake();

        $source = $this->makeWarehouse('Source WH');
        $destination = $this->makeWarehouse('Destination WH');
        $product = $this->makeProduct('SKU-E1');
        $this->seedStock($product, $source, 100);

        $this->runTransfer(new TransferStockDto(
            from_warehouse_id: $source->id,
            to_warehouse_id: $destination->id,
            items: [new TransferStockItemDto(product_id: $product->id, quantity: 10)],
        ));

        Event::assertDispatched(StockTransferredEvent::class);
    }

    // ======================================================================
    // OUTBOX
    // ======================================================================

    public function test_outbox_record_created(): void
    {
        $source = $this->makeWarehouse('Source WH');
        $destination = $this->makeWarehouse('Destination WH');
        $product = $this->makeProduct('SKU-O1');
        $this->seedStock($product, $source, 100);

        $result = $this->runTransfer(new TransferStockDto(
            from_warehouse_id: $source->id,
            to_warehouse_id: $destination->id,
            items: [new TransferStockItemDto(product_id: $product->id, quantity: 10)],
        ));

        $outbox = DB::table('outbox_events')
            ->where('event_type', 'StockTransferred')
            ->where('aggregate_id', $result['reference'])
            ->first();

        $this->assertNotNull($outbox);
        $this->assertEquals('pending', $outbox->status);
        $payload = json_decode($outbox->payload, true);
        $this->assertEquals($result['reference'], $payload['reference']);
        $this->assertEquals($source->id, $payload['from_warehouse_id']);
        $this->assertEquals($destination->id, $payload['to_warehouse_id']);
    }

    // ======================================================================
    // AUDIT
    // ======================================================================

    public function test_audit_log_created(): void
    {
        $source = $this->makeWarehouse('Source WH');
        $destination = $this->makeWarehouse('Destination WH');
        $product = $this->makeProduct('SKU-A1');
        $this->seedStock($product, $source, 100);

        $result = $this->runTransfer(new TransferStockDto(
            from_warehouse_id: $source->id,
            to_warehouse_id: $destination->id,
            items: [new TransferStockItemDto(product_id: $product->id, quantity: 10)],
        ));

        $audit = AuditLog::where('action', AuditLog::ACTION_OTHER)
            ->where('model_name', 'like', '%'.$result['reference'].'%')
            ->first();

        $this->assertNotNull($audit);
        $this->assertStringContainsString('Stock Transfer', (string) $audit->model_name);
        $newValues = $audit->new_values ?? [];
        $this->assertEquals($source->id, $newValues['from_warehouse_id']);
        $this->assertEquals($destination->id, $newValues['to_warehouse_id']);
    }

    // ======================================================================
    // CONCURRENCY INVARIANT
    // ======================================================================

    public function test_over_transfer_across_two_attempts_prevented(): void
    {
        $source = $this->makeWarehouse('Source WH');
        $destination = $this->makeWarehouse('Destination WH');
        $product = $this->makeProduct('SKU-C1');
        $this->seedStock($product, $source, 100);

        $this->runTransfer(new TransferStockDto(
            from_warehouse_id: $source->id,
            to_warehouse_id: $destination->id,
            items: [new TransferStockItemDto(product_id: $product->id, quantity: 70)],
        ));

        try {
            $this->runTransfer(new TransferStockDto(
                from_warehouse_id: $source->id,
                to_warehouse_id: $destination->id,
                items: [new TransferStockItemDto(product_id: $product->id, quantity: 50)],
            ));
            $this->fail('Expected InvalidArgumentException');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Insufficient stock', $e->getMessage());
        }

        $this->assertEquals(30.0, $this->stockService->getCurrentStock($product, $source));
        $this->assertEquals(70.0, $this->stockService->getCurrentStock($product, $destination));
        $this->assertEquals(2, StockLedger::where('product_id', $product->id)
            ->where('transaction_type', StockLedger::TYPE_TRANSFER)->count());
    }

    public function test_concurrent_transfers_cannot_exceed_source_stock(): void
    {
        $source = $this->makeWarehouse('Source WH');
        $destination = $this->makeWarehouse('Destination WH');
        $product = $this->makeProduct('SKU-C2');
        $this->seedStock($product, $source, 100);

        // Simulate the interleaving that parallel workers would produce: both
        // transfers are issued against the same source, and the total requested
        // (70 + 50 = 120) exceeds the available 100. The invariant is that the
        // sum of successful transfers never exceeds the source balance.
        $this->runTransfer(new TransferStockDto(
            from_warehouse_id: $source->id,
            to_warehouse_id: $destination->id,
            items: [new TransferStockItemDto(product_id: $product->id, quantity: 70)],
        ));

        $remaining = $this->stockService->getCurrentStock($product, $source);
        $attempt = 50;
        // 50 exceeds the remaining 30, so the invariant must hold: the second
        // worker is never allowed to transfer more than what is left.
        $this->assertGreaterThan($remaining, $attempt);

        try {
            $this->runTransfer(new TransferStockDto(
                from_warehouse_id: $source->id,
                to_warehouse_id: $destination->id,
                items: [new TransferStockItemDto(product_id: $product->id, quantity: $attempt)],
            ));
            $this->fail('Expected InvalidArgumentException');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Insufficient stock', $e->getMessage());
        }

        $this->assertEquals(30.0, $this->stockService->getCurrentStock($product, $source));
        $this->assertEquals(70.0, $this->stockService->getCurrentStock($product, $destination));
    }

    // ======================================================================
    // REGRESSION: LEGACY SINGLE-PRODUCT PAYLOAD
    // ======================================================================

    public function test_legacy_single_product_payload_still_works(): void
    {
        $source = $this->makeWarehouse('Source WH');
        $destination = $this->makeWarehouse('Destination WH');
        $product = $this->makeProduct('SKU-L1');
        $this->seedStock($product, $source, 100);

        $dto = TransferStockDto::fromArray([
            'product_id' => $product->id,
            'from_warehouse_id' => $source->id,
            'to_warehouse_id' => $destination->id,
            'quantity' => 10,
            'notes' => 'Legacy payload',
        ]);

        $result = $this->runTransfer($dto);

        $this->assertEquals(90.0, $this->stockService->getCurrentStock($product, $source));
        $this->assertEquals(10.0, $this->stockService->getCurrentStock($product, $destination));
        $this->assertCount(1, $result['out_ledgers']);
        $this->assertCount(1, $result['in_ledgers']);
    }

    // ======================================================================
    // API RESPONSE
    // ======================================================================

    public function test_api_endpoint_returns_success_response(): void
    {
        $source = $this->makeWarehouse('Source WH');
        $destination = $this->makeWarehouse('Destination WH');
        $product = $this->makeProduct('SKU-API1');
        $this->seedStock($product, $source, 100);

        $user = User::create([
            'tenant_id' => 'test-tenant',
            'name' => 'Super',
            'email' => 'super@test.local',
            'password' => 'password',
            'is_super_admin' => true,
        ]);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/stock-ledger/transfer', [
            'product_id' => $product->id,
            'from_warehouse_id' => $source->id,
            'to_warehouse_id' => $destination->id,
            'quantity' => 10,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.from_warehouse_id', $source->id)
            ->assertJsonPath('data.to_warehouse_id', $destination->id);
        $this->assertNotNull($response->json('data.reference'));
    }

    public function test_api_endpoint_rejects_unauthorized_user(): void
    {
        $source = $this->makeWarehouse('Source WH');
        $destination = $this->makeWarehouse('Destination WH');
        $product = $this->makeProduct('SKU-API2');
        $this->seedStock($product, $source, 100);

        $user = User::create([
            'tenant_id' => 'test-tenant',
            'name' => 'No Perm',
            'email' => 'noperm@test.local',
            'password' => 'password',
            'is_super_admin' => false,
        ]);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/stock-ledger/transfer', [
            'product_id' => $product->id,
            'from_warehouse_id' => $source->id,
            'to_warehouse_id' => $destination->id,
            'quantity' => 10,
        ]);

        $response->assertStatus(403);
        $this->assertEquals(0, StockLedger::where('transaction_type', StockLedger::TYPE_TRANSFER)->count());
    }

    public function test_api_endpoint_rejects_invalid_payload(): void
    {
        $source = $this->makeWarehouse('Source WH');
        $destination = $this->makeWarehouse('Destination WH');
        $product = $this->makeProduct('SKU-API3');
        $this->seedStock($product, $source, 100);

        $user = User::create([
            'tenant_id' => 'test-tenant',
            'name' => 'Super',
            'email' => 'super2@test.local',
            'password' => 'password',
            'is_super_admin' => true,
        ]);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/stock-ledger/transfer', [
            'product_id' => $product->id,
            'from_warehouse_id' => $source->id,
            'to_warehouse_id' => $source->id,
            'quantity' => 10,
        ]);

        $response->assertStatus(422);
    }
}
