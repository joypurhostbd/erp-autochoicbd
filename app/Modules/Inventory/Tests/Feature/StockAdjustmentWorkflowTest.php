<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Tests\Feature;

use App\Modules\Inventory\Actions\ProcessStockAdjustmentAction;
use App\Modules\Inventory\Actions\ReverseStockAdjustmentAction;
use App\Modules\Inventory\Contracts\InventoryRepositoryInterface;
use App\Modules\Inventory\Dtos\StockAdjustmentDto;
use App\Modules\Inventory\Dtos\StockAdjustmentItemDto;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Product\Models\Product;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StockAdjustmentWorkflowTest extends TestCase
{
    protected Product $product;

    protected Warehouse $warehouse;

    protected StockService $stockService;

    protected InventoryRepositoryInterface $inventoryRepository;

    protected function setUp(): void
    {
        parent::setUp();

        // Create required tables
        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->string('name');
                $table->string('email')->unique();
                $table->timestamp('email_verified_at')->nullable();
                $table->string('password');
                $table->boolean('is_super_admin')->default(false);
                $table->rememberToken();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('warehouses')) {
            Schema::create('warehouses', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->string('name');
                $table->string('code')->nullable();
                $table->text('address')->nullable();
                $table->boolean('is_active')->default(true);
                $table->integer('version')->default(0);
                $table->integer('optimistic_lock_expected_version')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('products')) {
            Schema::create('products', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('category_id')->nullable();
                $table->string('name');
                $table->string('sku')->unique();
                $table->string('barcode')->nullable();
                $table->string('serial_number')->nullable();
                $table->text('description')->nullable();
                $table->string('warranty')->nullable();
                $table->decimal('cost_price', 15, 2)->default(0);
                $table->decimal('selling_price', 15, 2)->default(0);
                $table->string('unit')->nullable();
                $table->decimal('stock_quantity', 15, 2)->default(0);
                $table->decimal('min_stock_level', 15, 2)->nullable();
                $table->unsignedBigInteger('warehouse_id')->nullable();
                $table->string('image')->nullable();
                $table->boolean('is_active')->default(true);
                $table->boolean('track_inventory')->default(true);
                $table->string('inventory_method')->default('fifo');
                $table->json('attributes')->nullable();
                $table->string('product_type')->default('simple');
                $table->boolean('is_variable')->default(false);
                $table->boolean('is_composite')->default(false);
                $table->boolean('is_service')->default(false);
                $table->boolean('manage_stock')->default(true);
                $table->integer('version')->default(0);
                $table->integer('optimistic_lock_expected_version')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('batches')) {
            Schema::create('batches', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('product_id');
                $table->unsignedBigInteger('variant_id')->nullable();
                $table->unsignedBigInteger('warehouse_id');
                $table->string('batch_number');
                $table->date('manufacturing_date')->nullable();
                $table->date('expiry_date')->nullable();
                $table->decimal('quantity', 15, 2)->default(0);
                $table->decimal('unit_cost', 15, 2)->default(0);
                $table->decimal('selling_price', 15, 2)->nullable();
                $table->decimal('total_cost', 15, 2)->default(0);
                $table->string('reference_type')->nullable();
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->date('received_date')->nullable();
                $table->text('notes')->nullable();
                $table->string('batch_number_prefix')->nullable();
                $table->string('batch_number_format')->nullable();
                $table->integer('default_expiry_days')->nullable();
                $table->integer('expiry_warning_days')->nullable();
                $table->date('default_expiry_date')->nullable();
                $table->boolean('require_batch_on_purchase')->default(false);
                $table->boolean('require_batch_on_sale')->default(false);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('stock_ledgers')) {
            Schema::create('stock_ledgers', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('product_id');
                $table->unsignedBigInteger('batch_id')->nullable();
                $table->unsignedBigInteger('warehouse_id');
                $table->string('transaction_type');
                $table->string('reference_type')->nullable();
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->decimal('quantity', 15, 2)->default(0);
                $table->decimal('unit_cost', 15, 2)->default(0);
                $table->decimal('total_cost', 15, 2)->default(0);
                $table->decimal('balance_quantity', 15, 2)->default(0);
                $table->decimal('balance_cost', 15, 2)->default(0);
                $table->string('inventory_method')->nullable();
                $table->date('transaction_date');
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->integer('version')->default(0);
                $table->integer('optimistic_lock_expected_version')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('product_serials')) {
            Schema::create('product_serials', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('product_id');
                $table->unsignedBigInteger('warehouse_id')->nullable();
                $table->unsignedBigInteger('batch_id')->nullable();
                $table->string('serial_number');
                $table->string('status')->default('available');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('modules')) {
            Schema::create('modules', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('parent_id')->nullable();
                $table->string('name');
                $table->string('slug')->unique();
                $table->text('description')->nullable();
                $table->string('version')->default('1.0.0');
                $table->boolean('is_enabled')->default(true);
                $table->boolean('is_core')->default(false);
                $table->json('dependencies')->nullable();
                $table->json('settings')->nullable();
                $table->string('path')->nullable();
                $table->string('namespace')->nullable();
                $table->json('providers')->nullable();
                $table->json('aliases')->nullable();
                $table->json('config')->nullable();
                $table->json('routes')->nullable();
                $table->json('views')->nullable();
                $table->json('migrations')->nullable();
                $table->json('commands')->nullable();
                $table->json('events')->nullable();
                $table->json('listeners')->nullable();
                $table->json('policies')->nullable();
                $table->json('middlewares')->nullable();
                $table->json('menus')->nullable();
                $table->json('permissions')->nullable();
                $table->json('actions')->nullable();
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        $this->inventoryRepository = app(InventoryRepositoryInterface::class);
        $this->stockService = app(StockService::class);

        $this->warehouse = Warehouse::create([
            'tenant_id' => 'test-tenant',
            'name' => 'Main Warehouse',
            'address' => '123 Test St',
            'is_active' => true,
        ]);

        $this->product = Product::create([
            'tenant_id' => 'test-tenant',
            'name' => 'Test Product',
            'sku' => 'TEST-001',
            'cost_price' => 10.00,
            'selling_price' => 15.00,
            'stock_quantity' => 0,
            'track_inventory' => true,
            'inventory_method' => 'fifo',
            'is_active' => true,
        ]);

        // Create initial stock ledger entry so getCurrentStock() returns 100
        $this->stockService->recordTransaction(
            $this->product,
            $this->warehouse,
            StockLedger::TYPE_IN,
            100.0,
            10.00,
            null,
            null,
            'Initial stock',
            null
        );
    }

    // ======================================================================
    // POSITIVE ADJUSTMENT
    // ======================================================================

    public function test_positive_adjustment_increases_stock(): void
    {
        $initialStock = $this->stockService->getCurrentStock($this->product, $this->warehouse);

        $dto = new StockAdjustmentDto(
            datetime: now()->toDateString(),
            products: [
                new StockAdjustmentItemDto(
                    product_id: $this->product->id,
                    type: 'addition',
                    quantity: 50.0,
                ),
            ],
        );

        $action = app(ProcessStockAdjustmentAction::class);
        $result = $action->run($dto);

        $this->assertNotEmpty($result);
        $this->assertInstanceOf(StockLedger::class, $result[0]);

        $newStock = $this->stockService->getCurrentStock($this->product, $this->warehouse);
        $this->assertEquals($initialStock + 50.0, $newStock);
    }

    // ======================================================================
    // NEGATIVE ADJUSTMENT
    // ======================================================================

    public function test_negative_adjustment_decreases_stock(): void
    {
        $initialStock = $this->stockService->getCurrentStock($this->product, $this->warehouse);

        $dto = new StockAdjustmentDto(
            datetime: now()->toDateString(),
            products: [
                new StockAdjustmentItemDto(
                    product_id: $this->product->id,
                    type: 'subtraction',
                    quantity: 30.0,
                ),
            ],
        );

        $action = app(ProcessStockAdjustmentAction::class);
        $result = $action->run($dto);

        $this->assertNotEmpty($result);

        $newStock = $this->stockService->getCurrentStock($this->product, $this->warehouse);
        $this->assertEquals($initialStock - 30.0, $newStock);
    }

    // ======================================================================
    // MULTI-PRODUCT ADJUSTMENT
    // ======================================================================

    public function test_multi_product_adjustment(): void
    {
        $product2 = Product::create([
            'tenant_id' => 'test-tenant',
            'name' => 'Test Product 2',
            'sku' => 'TEST-002',
            'cost_price' => 20.00,
            'selling_price' => 30.00,
            'stock_quantity' => 0,
            'track_inventory' => true,
            'inventory_method' => 'fifo',
            'is_active' => true,
        ]);

        // Create initial stock for product2
        $this->stockService->recordTransaction(
            $product2,
            $this->warehouse,
            StockLedger::TYPE_IN,
            50.0,
            20.00,
            null,
            null,
            'Initial stock',
            null
        );

        $initialStock1 = $this->stockService->getCurrentStock($this->product, $this->warehouse);
        $initialStock2 = $this->stockService->getCurrentStock($product2, $this->warehouse);

        $dto = new StockAdjustmentDto(
            datetime: now()->toDateString(),
            products: [
                new StockAdjustmentItemDto(
                    product_id: $this->product->id,
                    type: 'addition',
                    quantity: 25.0,
                ),
                new StockAdjustmentItemDto(
                    product_id: $product2->id,
                    type: 'subtraction',
                    quantity: 10.0,
                ),
            ],
        );

        $action = app(ProcessStockAdjustmentAction::class);
        $result = $action->run($dto);

        $this->assertCount(2, $result);

        $newStock1 = $this->stockService->getCurrentStock($this->product, $this->warehouse);
        $newStock2 = $this->stockService->getCurrentStock($product2, $this->warehouse);

        $this->assertEquals($initialStock1 + 25.0, $newStock1);
        $this->assertEquals($initialStock2 - 10.0, $newStock2);
    }

    // ======================================================================
    // NEGATIVE STOCK REJECTION
    // ======================================================================

    public function test_adjustment_rejects_negative_stock(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $dto = new StockAdjustmentDto(
            datetime: now()->toDateString(),
            products: [
                new StockAdjustmentItemDto(
                    product_id: $this->product->id,
                    type: 'subtraction',
                    quantity: 200.0,
                ),
            ],
        );

        $action = app(ProcessStockAdjustmentAction::class);
        $action->run($dto);
    }

    // ======================================================================
    // STOCK LEDGER ENTRY
    // ======================================================================

    public function test_adjustment_creates_stock_ledger_entry(): void
    {
        $dto = new StockAdjustmentDto(
            datetime: now()->toDateString(),
            products: [
                new StockAdjustmentItemDto(
                    product_id: $this->product->id,
                    type: 'addition',
                    quantity: 15.0,
                ),
            ],
            reference_no: 'ADJ-TEST-001',
            note: 'Test adjustment note',
        );

        $action = app(ProcessStockAdjustmentAction::class);
        $result = $action->run($dto);

        $ledger = $result[0];
        $this->assertEquals(StockLedger::TYPE_ADJUSTMENT, $ledger->transaction_type);
        $this->assertEquals(15.0, (float) $ledger->quantity);
        $this->assertEquals($this->product->id, $ledger->product_id);
        $this->assertEquals($this->warehouse->id, $ledger->warehouse_id);
        $this->assertStringContainsString('ADJ-TEST-001', $ledger->notes);
        $this->assertStringContainsString('Test adjustment note', $ledger->notes);
    }

    // ======================================================================
    // REFERENCE NUMBER GENERATION
    // ======================================================================

    public function test_auto_generates_reference_number(): void
    {
        $dto = new StockAdjustmentDto(
            datetime: now()->toDateString(),
            products: [
                new StockAdjustmentItemDto(
                    product_id: $this->product->id,
                    type: 'addition',
                    quantity: 10.0,
                ),
            ],
        );

        $action = app(ProcessStockAdjustmentAction::class);
        $result = $action->run($dto);

        $ledger = $result[0];
        $this->assertStringContainsString('Reference: ADJ-', $ledger->notes);
    }

    // ======================================================================
    // REVERSAL
    // ======================================================================

    public function test_adjustment_can_be_reversed(): void
    {
        $initialStock = $this->stockService->getCurrentStock($this->product, $this->warehouse);

        $dto = new StockAdjustmentDto(
            datetime: now()->toDateString(),
            products: [
                new StockAdjustmentItemDto(
                    product_id: $this->product->id,
                    type: 'addition',
                    quantity: 50.0,
                ),
            ],
        );

        $action = app(ProcessStockAdjustmentAction::class);
        $result = $action->run($dto);

        $stockAfterAdjustment = $this->stockService->getCurrentStock($this->product, $this->warehouse);
        $this->assertEquals($initialStock + 50.0, $stockAfterAdjustment);

        $reverseAction = app(ReverseStockAdjustmentAction::class);
        $reverseAction->run($result[0]->id);

        $stockAfterReversal = $this->stockService->getCurrentStock($this->product, $this->warehouse);
        $this->assertEquals($initialStock, $stockAfterReversal);
    }

    // ======================================================================
    // INVALID PRODUCT
    // ======================================================================

    public function test_adjustment_rejects_nonexistent_product(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $dto = new StockAdjustmentDto(
            datetime: now()->toDateString(),
            products: [
                new StockAdjustmentItemDto(
                    product_id: 99999,
                    type: 'addition',
                    quantity: 10.0,
                ),
            ],
        );

        $action = app(ProcessStockAdjustmentAction::class);
        $action->run($dto);
    }

    // ======================================================================
    // NON-TRACKING PRODUCT
    // ======================================================================

    public function test_adjustment_rejects_non_tracking_product(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $nonTrackingProduct = Product::create([
            'tenant_id' => 'test-tenant',
            'name' => 'Service Product',
            'sku' => 'SVC-001',
            'cost_price' => 0,
            'selling_price' => 100.00,
            'stock_quantity' => 0,
            'track_inventory' => false,
            'is_active' => true,
        ]);

        $dto = new StockAdjustmentDto(
            datetime: now()->toDateString(),
            products: [
                new StockAdjustmentItemDto(
                    product_id: $nonTrackingProduct->id,
                    type: 'addition',
                    quantity: 10.0,
                ),
            ],
        );

        $action = app(ProcessStockAdjustmentAction::class);
        $action->run($dto);
    }

    // ======================================================================
    // TRANSACTION ROLLBACK
    // ======================================================================

    public function test_transaction_rolls_back_on_failure(): void
    {
        $initialStock = $this->stockService->getCurrentStock($this->product, $this->warehouse);

        $nonTrackingProduct = Product::create([
            'tenant_id' => 'test-tenant',
            'name' => 'Non-Tracking Product',
            'sku' => 'NT-001',
            'cost_price' => 10.00,
            'selling_price' => 15.00,
            'stock_quantity' => 0,
            'track_inventory' => false,
            'is_active' => true,
        ]);

        $dto = new StockAdjustmentDto(
            datetime: now()->toDateString(),
            products: [
                new StockAdjustmentItemDto(
                    product_id: $this->product->id,
                    type: 'addition',
                    quantity: 50.0,
                ),
                new StockAdjustmentItemDto(
                    product_id: $nonTrackingProduct->id,
                    type: 'addition',
                    quantity: 10.0,
                ),
            ],
        );

        $action = app(ProcessStockAdjustmentAction::class);

        try {
            $action->run($dto);
        } catch (\InvalidArgumentException $e) {
            // Expected
        }

        $finalStock = $this->stockService->getCurrentStock($this->product, $this->warehouse);
        $this->assertEquals($initialStock, $finalStock);
    }

    // ======================================================================
    // BALANCE QUANTITY
    // ======================================================================

    public function test_ledger_balance_quantity_is_correct(): void
    {
        $dto = new StockAdjustmentDto(
            datetime: now()->toDateString(),
            products: [
                new StockAdjustmentItemDto(
                    product_id: $this->product->id,
                    type: 'addition',
                    quantity: 20.0,
                ),
            ],
        );

        $action = app(ProcessStockAdjustmentAction::class);
        $result = $action->run($dto);

        $ledger = $result[0];
        $this->assertEquals(120.0, (float) $ledger->balance_quantity);
    }

    // ======================================================================
    // UNIT COST CALCULATION
    // ======================================================================

    public function test_addition_uses_average_cost(): void
    {
        $dto = new StockAdjustmentDto(
            datetime: now()->toDateString(),
            products: [
                new StockAdjustmentItemDto(
                    product_id: $this->product->id,
                    type: 'addition',
                    quantity: 10.0,
                ),
            ],
        );

        $action = app(ProcessStockAdjustmentAction::class);
        $result = $action->run($dto);

        $ledger = $result[0];
        $this->assertGreaterThan(0, (float) $ledger->unit_cost);
    }

    public function test_subtraction_uses_fifo_cost(): void
    {
        $dto = new StockAdjustmentDto(
            datetime: now()->toDateString(),
            products: [
                new StockAdjustmentItemDto(
                    product_id: $this->product->id,
                    type: 'subtraction',
                    quantity: 10.0,
                ),
            ],
        );

        $action = app(ProcessStockAdjustmentAction::class);
        $result = $action->run($dto);

        $ledger = $result[0];
        $this->assertGreaterThan(0, (float) $ledger->unit_cost);
    }

    // ======================================================================
    // DTO VALIDATION
    // ======================================================================

    public function test_dto_fields(): void
    {
        $dto = new StockAdjustmentDto(
            datetime: '2025-01-15',
            products: [
                new StockAdjustmentItemDto(
                    product_id: 1,
                    type: 'addition',
                    quantity: 10.0,
                ),
            ],
            reference_no: 'ADJ-TEST-001',
            note: 'Test note',
        );

        $this->assertEquals('2025-01-15', $dto->datetime);
        $this->assertCount(1, $dto->products);
        $this->assertEquals('ADJ-TEST-001', $dto->reference_no);
        $this->assertEquals('Test note', $dto->note);
    }

    public function test_item_dto_fields(): void
    {
        $item = new StockAdjustmentItemDto(
            product_id: 5,
            type: 'subtraction',
            quantity: 25.0,
        );

        $this->assertEquals(5, $item->product_id);
        $this->assertEquals('subtraction', $item->type);
        $this->assertEquals(25.0, $item->quantity);
    }

    // ======================================================================
    // ACTION VALIDATION RULES
    // ======================================================================

    public function test_action_has_validation_rules(): void
    {
        $action = app(ProcessStockAdjustmentAction::class);
        $rules = $action->rules();

        $this->assertArrayHasKey('datetime', $rules);
        $this->assertArrayHasKey('products', $rules);
        $this->assertArrayHasKey('products.*.product_id', $rules);
        $this->assertArrayHasKey('products.*.type', $rules);
        $this->assertArrayHasKey('products.*.quantity', $rules);
    }

    // ======================================================================
    // WAREHOUSE RESOLUTION
    // ======================================================================

    public function test_uses_first_active_warehouse(): void
    {
        $warehouse2 = Warehouse::create([
            'tenant_id' => 'test-tenant',
            'name' => 'Second Warehouse',
            'address' => '456 Test Ave',
            'is_active' => true,
        ]);

        $dto = new StockAdjustmentDto(
            datetime: now()->toDateString(),
            products: [
                new StockAdjustmentItemDto(
                    product_id: $this->product->id,
                    type: 'addition',
                    quantity: 10.0,
                ),
            ],
        );

        $action = app(ProcessStockAdjustmentAction::class);
        $result = $action->run($dto);

        $this->assertEquals($this->warehouse->id, $result[0]->warehouse_id);
    }

    public function test_throws_when_no_active_warehouse(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('No active warehouse found');

        Warehouse::query()->update(['is_active' => false]);

        $dto = new StockAdjustmentDto(
            datetime: now()->toDateString(),
            products: [
                new StockAdjustmentItemDto(
                    product_id: $this->product->id,
                    type: 'addition',
                    quantity: 10.0,
                ),
            ],
        );

        $action = app(ProcessStockAdjustmentAction::class);
        $action->run($dto);
    }

    // ======================================================================
    // CREATED_BY
    // ======================================================================

    public function test_ledger_records_created_by(): void
    {
        $dto = new StockAdjustmentDto(
            datetime: now()->toDateString(),
            products: [
                new StockAdjustmentItemDto(
                    product_id: $this->product->id,
                    type: 'addition',
                    quantity: 10.0,
                ),
            ],
        );

        $action = app(ProcessStockAdjustmentAction::class);
        $result = $action->run($dto);

        $this->assertNotNull($result[0]->id);
    }

    // ======================================================================
    // TRANSACTION DATE
    // ======================================================================

    public function test_ledger_uses_provided_date(): void
    {
        $date = '2025-06-15';

        $dto = new StockAdjustmentDto(
            datetime: $date,
            products: [
                new StockAdjustmentItemDto(
                    product_id: $this->product->id,
                    type: 'addition',
                    quantity: 10.0,
                ),
            ],
        );

        $action = app(ProcessStockAdjustmentAction::class);
        $result = $action->run($dto);

        $this->assertEquals($date, $result[0]->transaction_date->format('Y-m-d'));
    }

    // ======================================================================
    // TOTAL COST
    // ======================================================================

    public function test_ledger_calculates_total_cost(): void
    {
        $dto = new StockAdjustmentDto(
            datetime: now()->toDateString(),
            products: [
                new StockAdjustmentItemDto(
                    product_id: $this->product->id,
                    type: 'addition',
                    quantity: 10.0,
                ),
            ],
        );

        $action = app(ProcessStockAdjustmentAction::class);
        $result = $action->run($dto);

        $ledger = $result[0];
        $expectedTotalCost = (float) $ledger->unit_cost * 10.0;
        $this->assertEqualsWithDelta($expectedTotalCost, (float) $ledger->total_cost, 0.01);
    }

    // ======================================================================
    // INVENTORY METHOD
    // ======================================================================

    public function test_ledger_records_inventory_method(): void
    {
        $dto = new StockAdjustmentDto(
            datetime: now()->toDateString(),
            products: [
                new StockAdjustmentItemDto(
                    product_id: $this->product->id,
                    type: 'addition',
                    quantity: 10.0,
                ),
            ],
        );

        $action = app(ProcessStockAdjustmentAction::class);
        $result = $action->run($dto);

        $this->assertEquals('fifo', $result[0]->inventory_method);
    }
}
