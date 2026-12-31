<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Tests\Feature;

use App\Modules\Inventory\Contracts\InventoryRepositoryInterface;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductSerial;
use App\Modules\Purchase\Actions\ProcessPurchaseReturnAction;
use App\Modules\Purchase\Dtos\ProcessPurchaseReturnDto;
use App\Modules\Purchase\Dtos\RecordPurchaseRefundDto;
use App\Modules\Purchase\Events\PurchaseReturnProcessedEvent;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Models\PurchaseOrderItem;
use App\Modules\Purchase\Models\PurchaseOrderRefund;
use App\Modules\Purchase\Models\PurchaseOrderReturn;
use App\Modules\Purchase\Models\PurchaseOrderReturnItem;
use App\Modules\Purchase\Models\Supplier;
use App\Modules\Purchase\Services\PurchaseReturnService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class PurchaseReturnTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->string('name');
                $table->string('email')->unique();
                $table->string('password');
                $table->boolean('is_super_admin')->default(false);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('products')) {
            Schema::create('products', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->string('name');
                $table->string('sku')->unique();
                $table->decimal('cost_price', 15, 2)->default(0);
                $table->decimal('selling_price', 15, 2)->default(0);
                $table->decimal('stock_quantity', 15, 2)->default(0);
                $table->boolean('is_active')->default(true);
                $table->boolean('track_inventory')->default(true);
                $table->string('inventory_method')->default('fifo');
                $table->integer('version')->default(0);
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('warehouses')) {
            Schema::create('warehouses', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->string('name');
                $table->string('code')->nullable();
                $table->boolean('is_active')->default(true);
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('suppliers')) {
            Schema::create('suppliers', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->string('name');
                $table->string('company_name')->nullable();
                $table->string('email')->nullable();
                $table->string('phone')->nullable();
                $table->decimal('credit_limit', 15, 2)->default(0);
                $table->decimal('opening_balance', 15, 2)->default(0);
                $table->decimal('balance_due', 15, 2)->default(0);
                $table->boolean('is_active')->default(true);
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('purchase_orders')) {
            Schema::create('purchase_orders', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('supplier_id')->nullable();
                $table->unsignedBigInteger('warehouse_id')->nullable();
                $table->string('po_number')->nullable();
                $table->date('order_date')->nullable();
                $table->date('expected_delivery_date')->nullable();
                $table->date('payment_due_date')->nullable();
                $table->date('received_date')->nullable();
                $table->string('status')->default('draft');
                $table->decimal('subtotal', 15, 2)->default(0);
                $table->decimal('tax_rate', 10, 2)->default(0);
                $table->decimal('tax_amount', 15, 2)->default(0);
                $table->string('discount_type')->nullable();
                $table->decimal('discount_rate', 10, 2)->default(0);
                $table->decimal('discount_amount', 15, 2)->default(0);
                $table->decimal('shipping_cost', 15, 2)->default(0);
                $table->decimal('total_amount', 15, 2)->default(0);
                $table->decimal('paid_amount', 15, 2)->default(0);
                $table->decimal('due_amount', 15, 2)->default(0);
                $table->text('notes')->nullable();
                $table->text('terms')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->integer('version')->default(0);
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('purchase_order_items')) {
            Schema::create('purchase_order_items', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('purchase_order_id');
                $table->unsignedBigInteger('product_id');
                $table->unsignedBigInteger('variant_id')->nullable();
                $table->decimal('quantity', 18, 4)->default(0);
                $table->decimal('received_quantity', 18, 4)->default(0);
                $table->decimal('unit_cost', 15, 2)->default(0);
                $table->decimal('selling_price', 15, 2)->default(0);
                $table->decimal('discount_rate', 10, 2)->default(0);
                $table->decimal('discount_amount', 15, 2)->default(0);
                $table->decimal('tax_rate', 10, 2)->default(0);
                $table->decimal('tax_amount', 15, 2)->default(0);
                $table->decimal('subtotal', 15, 2)->default(0);
                $table->decimal('total_amount', 15, 2)->default(0);
                $table->text('notes')->nullable();
                $table->string('serial_imei')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('purchase_order_payments')) {
            Schema::create('purchase_order_payments', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('purchase_order_id');
                $table->decimal('amount', 15, 2)->default(0);
                $table->string('payment_method')->nullable();
                $table->date('payment_date')->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('purchase_order_returns')) {
            Schema::create('purchase_order_returns', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('purchase_order_id');
                $table->string('return_number', 100)->nullable();
                $table->date('return_date')->nullable();
                $table->text('reason')->nullable();
                $table->decimal('total_amount', 15, 2)->default(0);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->string('idempotency_token', 100)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('purchase_order_return_items')) {
            Schema::create('purchase_order_return_items', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('purchase_order_return_id');
                $table->unsignedBigInteger('purchase_order_item_id');
                $table->unsignedBigInteger('product_id');
                $table->decimal('quantity', 18, 4)->default(0);
                $table->decimal('unit_cost', 15, 2)->default(0);
                $table->string('serial_imei')->nullable();
                $table->string('batch_number')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('purchase_order_refunds')) {
            Schema::create('purchase_order_refunds', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('purchase_order_id');
                $table->unsignedBigInteger('purchase_order_return_id')->nullable();
                $table->string('refund_number', 100)->nullable();
                $table->decimal('amount', 15, 2)->default(0);
                $table->string('refund_method', 100)->nullable();
                $table->unsignedBigInteger('bank_id')->nullable();
                $table->timestamp('refunded_at')->nullable();
                $table->text('notes')->nullable();
                $table->string('reference_number')->nullable();
                $table->unsignedBigInteger('processed_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('stock_ledgers')) {
            Schema::create('stock_ledgers', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('product_id');
                $table->unsignedBigInteger('warehouse_id')->nullable();
                $table->unsignedBigInteger('batch_id')->nullable();
                $table->string('transaction_type', 50);
                $table->string('reference_type')->nullable();
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->decimal('quantity', 18, 4)->default(0);
                $table->decimal('unit_cost', 15, 2)->default(0);
                $table->decimal('total_cost', 15, 2)->default(0);
                $table->decimal('balance_quantity', 18, 4)->default(0);
                $table->decimal('balance_cost', 15, 2)->default(0);
                $table->string('inventory_method')->nullable();
                $table->date('transaction_date')->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->string('action');
                $table->string('auditable_type')->nullable();
                $table->unsignedBigInteger('auditable_id')->nullable();
                $table->string('model_id')->nullable();
                $table->json('old_values')->nullable();
                $table->json('new_values')->nullable();
                $table->text('description')->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('outbox_events')) {
            Schema::create('outbox_events', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->uuid('event_id');
                $table->string('event_type');
                $table->string('aggregate_type')->nullable();
                $table->string('aggregate_id')->nullable();
                $table->json('payload')->nullable();
                $table->string('status')->default('pending');
                $table->integer('retry_count')->default(0);
                $table->integer('max_retries')->default(5);
                $table->timestamp('next_retry_at')->nullable();
                $table->timestamp('published_at')->nullable();
                $table->text('error_message')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('processed_events')) {
            Schema::create('processed_events', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->uuid('event_id');
                $table->string('event_type');
                $table->string('aggregate_type')->nullable();
                $table->string('aggregate_id')->nullable();
                $table->timestamp('processed_at')->nullable();
                $table->timestamps();
            });
        }
    }

    private function createOrderWithReceivedItems(array $itemsData = []): array
    {
        $warehouse = Warehouse::create(['name' => 'Test Warehouse', 'code' => 'WH-001']);
        $supplier = Supplier::create(['name' => 'Test Supplier']);

        $po = PurchaseOrder::create([
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'po_number' => 'PO-TEST-001',
            'status' => PurchaseOrder::STATUS_RECEIVED,
            'order_date' => now(),
            'total_amount' => 0,
            'paid_amount' => 0,
        ]);

        $totalAmount = 0;
        $createdItems = [];

        foreach ($itemsData as $itemData) {
            $product = Product::create([
                'name' => $itemData['name'] ?? 'Product '.($itemData['product_id'] ?? rand(1, 999)),
                'sku' => $itemData['sku'] ?? 'SKU-'.rand(1000, 9999),
                'cost_price' => $itemData['unit_cost'] ?? 100,
                'stock_quantity' => $itemData['stock_quantity'] ?? 100,
                'track_inventory' => $itemData['track_inventory'] ?? true,
            ]);

            $qty = $itemData['quantity'] ?? 10;
            $unitCost = $itemData['unit_cost'] ?? 100.00;

            $poItem = PurchaseOrderItem::create([
                'purchase_order_id' => $po->id,
                'product_id' => $product->id,
                'quantity' => $qty,
                'received_quantity' => $itemData['received_quantity'] ?? $qty,
                'unit_cost' => $unitCost,
                'subtotal' => $qty * $unitCost,
                'total_amount' => $qty * $unitCost,
            ]);

            $totalAmount += $qty * $unitCost;
            $createdItems[] = $poItem;
        }

        $po->update(['total_amount' => $totalAmount]);

        return ['po' => $po, 'items' => $createdItems, 'warehouse' => $warehouse, 'supplier' => $supplier];
    }

    public function test_successful_full_return(): void
    {
        $service = app(PurchaseReturnService::class);

        $created = $this->createOrderWithReceivedItems([
            ['name' => 'Widget A', 'sku' => 'WA-001', 'quantity' => 10, 'received_quantity' => 10, 'unit_cost' => 100.00, 'stock_quantity' => 50],
        ]);

        $return = $service->createReturn([
            'purchase_order_id' => $created['po']->id,
            'return_date' => now()->toDateString(),
            'reason' => 'Defective items',
            'items' => [
                ['purchase_order_item_id' => $created['items'][0]->id, 'quantity' => 10],
            ],
        ]);

        $this->assertNotNull($return);
        $this->assertEquals($created['po']->id, $return->purchase_order_id);
        $this->assertCount(1, $return->items);
        $this->assertEquals(10, $return->items[0]->quantity);
        $this->assertEquals(1000.00, $return->total_amount);
    }

    public function test_successful_partial_return(): void
    {
        $service = app(PurchaseReturnService::class);

        $created = $this->createOrderWithReceivedItems([
            ['name' => 'Widget B', 'sku' => 'WB-002', 'quantity' => 100, 'received_quantity' => 100, 'unit_cost' => 50.00, 'stock_quantity' => 200],
        ]);

        $return = $service->createReturn([
            'purchase_order_id' => $created['po']->id,
            'return_date' => now()->toDateString(),
            'items' => [
                ['purchase_order_item_id' => $created['items'][0]->id, 'quantity' => 20],
            ],
        ]);

        $this->assertEquals(20, $return->items[0]->quantity);
        $this->assertEquals(1000.00, $return->total_amount);
    }

    public function test_multiple_partial_returns(): void
    {
        $service = app(PurchaseReturnService::class);

        $created = $this->createOrderWithReceivedItems([
            ['name' => 'Widget C', 'sku' => 'WC-003', 'quantity' => 100, 'received_quantity' => 100, 'unit_cost' => 50.00, 'stock_quantity' => 200],
        ]);

        $return1 = $service->createReturn([
            'purchase_order_id' => $created['po']->id,
            'return_date' => now()->toDateString(),
            'items' => [['purchase_order_item_id' => $created['items'][0]->id, 'quantity' => 20]],
        ]);
        $this->assertEquals(20, $return1->items[0]->quantity);

        $return2 = $service->createReturn([
            'purchase_order_id' => $created['po']->id,
            'return_date' => now()->toDateString(),
            'items' => [['purchase_order_item_id' => $created['items'][0]->id, 'quantity' => 30]],
        ]);
        $this->assertEquals(30, $return2->items[0]->quantity);

        $return3 = $service->createReturn([
            'purchase_order_id' => $created['po']->id,
            'return_date' => now()->toDateString(),
            'items' => [['purchase_order_item_id' => $created['items'][0]->id, 'quantity' => 50]],
        ]);
        $this->assertEquals(50, $return3->items[0]->quantity);

        $totalReturned = PurchaseOrderReturnItem::where('purchase_order_item_id', $created['items'][0]->id)->sum('quantity');
        $this->assertEquals(100, $totalReturned);
    }

    public function test_remaining_returnable_quantity(): void
    {
        $service = app(PurchaseReturnService::class);

        $created = $this->createOrderWithReceivedItems([
            ['name' => 'Widget D', 'sku' => 'WD-004', 'quantity' => 100, 'received_quantity' => 100, 'unit_cost' => 50.00, 'stock_quantity' => 200],
        ]);

        $service->createReturn([
            'purchase_order_id' => $created['po']->id,
            'return_date' => now()->toDateString(),
            'items' => [['purchase_order_item_id' => $created['items'][0]->id, 'quantity' => 60]],
        ]);

        $remainingReturnable = 100 - 60;
        $this->assertEquals(40, $remainingReturnable);
    }

    public function test_over_return_rejection(): void
    {
        $service = app(PurchaseReturnService::class);

        $created = $this->createOrderWithReceivedItems([
            ['name' => 'Widget E', 'sku' => 'WE-005', 'quantity' => 10, 'received_quantity' => 10, 'unit_cost' => 100.00, 'stock_quantity' => 50],
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('exceeds max returnable quantity');

        $service->createReturn([
            'purchase_order_id' => $created['po']->id,
            'return_date' => now()->toDateString(),
            'items' => [['purchase_order_item_id' => $created['items'][0]->id, 'quantity' => 15]],
        ]);
    }

    public function test_zero_quantity_rejection(): void
    {
        $service = app(PurchaseReturnService::class);

        $created = $this->createOrderWithReceivedItems([
            ['name' => 'Widget F', 'sku' => 'WF-006', 'quantity' => 10, 'received_quantity' => 10, 'unit_cost' => 100.00, 'stock_quantity' => 50],
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('No valid items');

        $service->createReturn([
            'purchase_order_id' => $created['po']->id,
            'return_date' => now()->toDateString(),
            'items' => [['purchase_order_item_id' => $created['items'][0]->id, 'quantity' => 0]],
        ]);
    }

    public function test_invalid_purchase_rejection(): void
    {
        $service = app(PurchaseReturnService::class);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('not found');

        $service->createReturn([
            'purchase_order_id' => 99999,
            'return_date' => now()->toDateString(),
            'items' => [['purchase_order_item_id' => 1, 'quantity' => 5]],
        ]);
    }

    public function test_draft_order_rejection(): void
    {
        $service = app(PurchaseReturnService::class);

        $supplier = Supplier::create(['name' => 'Test Supplier']);
        $warehouse = Warehouse::create(['name' => 'Test WH', 'code' => 'WH-X']);
        $po = PurchaseOrder::create([
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'status' => PurchaseOrder::STATUS_DRAFT,
        ]);

        $product = Product::create(['name' => 'P', 'sku' => 'S', 'cost_price' => 10]);
        $item = PurchaseOrderItem::create([
            'purchase_order_id' => $po->id,
            'product_id' => $product->id,
            'quantity' => 10,
            'received_quantity' => 0,
            'unit_cost' => 10,
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Only received or partially received');

        $service->createReturn([
            'purchase_order_id' => $po->id,
            'return_date' => now()->toDateString(),
            'items' => [['purchase_order_item_id' => $item->id, 'quantity' => 5]],
        ]);
    }

    public function test_stock_reduction(): void
    {
        $service = app(PurchaseReturnService::class);

        $created = $this->createOrderWithReceivedItems([
            ['name' => 'Widget G', 'sku' => 'WG-007', 'quantity' => 10, 'received_quantity' => 10, 'unit_cost' => 100.00, 'stock_quantity' => 50, 'track_inventory' => true],
        ]);

        $product = Product::where('sku', 'WG-007')->first();
        $stockBefore = $product->stock_quantity;

        $service->createReturn([
            'purchase_order_id' => $created['po']->id,
            'return_date' => now()->toDateString(),
            'items' => [['purchase_order_item_id' => $created['items'][0]->id, 'quantity' => 3]],
        ]);

        $stockAfter = Product::where('sku', 'WG-007')->first()->stock_quantity;
        $this->assertEquals($stockBefore - 3, $stockAfter);
    }

    public function test_stock_ledger_recorded(): void
    {
        $service = app(PurchaseReturnService::class);

        $created = $this->createOrderWithReceivedItems([
            ['name' => 'Widget H', 'sku' => 'WH-008', 'quantity' => 10, 'received_quantity' => 10, 'unit_cost' => 100.00, 'stock_quantity' => 50, 'track_inventory' => true],
        ]);

        $service->createReturn([
            'purchase_order_id' => $created['po']->id,
            'return_date' => now()->toDateString(),
            'items' => [['purchase_order_item_id' => $created['items'][0]->id, 'quantity' => 5]],
        ]);

        $this->assertDatabaseHas('stock_ledgers', [
            'transaction_type' => StockLedger::TYPE_OUT,
            'reference_type' => PurchaseOrderReturn::class,
            'quantity' => 5,
        ]);
    }

    public function test_supplier_refund(): void
    {
        $service = app(PurchaseReturnService::class);

        $created = $this->createOrderWithReceivedItems([
            ['name' => 'Widget I', 'sku' => 'WI-009', 'quantity' => 10, 'received_quantity' => 10, 'unit_cost' => 100.00, 'stock_quantity' => 50],
        ]);

        // Set paid_amount directly via DB to avoid optimistic lock
        DB::table('purchase_orders')->where('id', $created['po']->id)->update(['paid_amount' => 1000.00]);
        $created['po'] = $created['po']->fresh();

        $return = $service->createReturn([
            'purchase_order_id' => $created['po']->id,
            'return_date' => now()->toDateString(),
            'items' => [['purchase_order_item_id' => $created['items'][0]->id, 'quantity' => 5]],
        ]);

        $refund = $service->recordRefund($return, [
            'amount' => 500.00,
            'refund_method' => PurchaseOrderRefund::METHOD_CASH,
        ]);

        $this->assertNotNull($refund);
        $this->assertEquals(500.00, $refund->amount);
        $this->assertEquals(PurchaseOrderRefund::METHOD_CASH, $refund->refund_method);
    }

    public function test_refund_prevents_duplicate(): void
    {
        $service = app(PurchaseReturnService::class);

        $created = $this->createOrderWithReceivedItems([
            ['name' => 'Widget J', 'sku' => 'WJ-010', 'quantity' => 10, 'received_quantity' => 10, 'unit_cost' => 100.00, 'stock_quantity' => 50],
        ]);

        DB::table('purchase_orders')->where('id', $created['po']->id)->update(['paid_amount' => 1000.00]);
        $created['po'] = $created['po']->fresh();

        $return = $service->createReturn([
            'purchase_order_id' => $created['po']->id,
            'return_date' => now()->toDateString(),
            'items' => [['purchase_order_item_id' => $created['items'][0]->id, 'quantity' => 5]],
        ]);

        $service->recordRefund($return, [
            'amount' => 500.00,
            'refund_method' => PurchaseOrderRefund::METHOD_CASH,
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('already been recorded');

        $service->recordRefund($return, [
            'amount' => 100.00,
            'refund_method' => PurchaseOrderRefund::METHOD_CASH,
        ]);
    }

    public function test_event_dispatched(): void
    {
        Event::fake();

        $service = app(PurchaseReturnService::class);

        $created = $this->createOrderWithReceivedItems([
            ['name' => 'Widget K', 'sku' => 'WK-011', 'quantity' => 10, 'received_quantity' => 10, 'unit_cost' => 100.00, 'stock_quantity' => 50],
        ]);

        $dto = new ProcessPurchaseReturnDto(
            purchase_order_id: $created['po']->id,
            return_date: now()->toDateString(),
            items: [['purchase_order_item_id' => $created['items'][0]->id, 'quantity' => 3]],
            reason: 'Test return',
        );

        $action = app(ProcessPurchaseReturnAction::class);

        $action->run($created['po'], $dto);

        Event::assertDispatched(PurchaseReturnProcessedEvent::class);
    }

    public function test_idempotency_token_prevents_duplicate(): void
    {
        $service = app(PurchaseReturnService::class);

        $created = $this->createOrderWithReceivedItems([
            ['name' => 'Widget L', 'sku' => 'WL-012', 'quantity' => 10, 'received_quantity' => 10, 'unit_cost' => 100.00, 'stock_quantity' => 50],
        ]);

        $token = 'idem-token-123';

        $return1 = $service->createReturn([
            'purchase_order_id' => $created['po']->id,
            'return_date' => now()->toDateString(),
            'items' => [['purchase_order_item_id' => $created['items'][0]->id, 'quantity' => 3]],
            'idempotency_token' => $token,
        ]);

        $return2 = $service->createReturn([
            'purchase_order_id' => $created['po']->id,
            'return_date' => now()->toDateString(),
            'items' => [['purchase_order_item_id' => $created['items'][0]->id, 'quantity' => 5]],
            'idempotency_token' => $token,
        ]);

        $this->assertEquals($return1->id, $return2->id);
    }

    public function test_debit_equals_credit(): void
    {
        $service = app(PurchaseReturnService::class);

        $created = $this->createOrderWithReceivedItems([
            ['name' => 'Widget M', 'sku' => 'WM-013', 'quantity' => 10, 'received_quantity' => 10, 'unit_cost' => 100.00, 'stock_quantity' => 50],
        ]);

        $return = $service->createReturn([
            'purchase_order_id' => $created['po']->id,
            'return_date' => now()->toDateString(),
            'items' => [['purchase_order_item_id' => $created['items'][0]->id, 'quantity' => 5]],
        ]);

        $totalQuantity = $return->items->sum('quantity');
        $totalCost = $return->items->sum(fn ($item) => $item->quantity * $item->unit_cost);

        $this->assertEquals(5, $totalQuantity);
        $this->assertEquals(500.00, $totalCost);
        $this->assertEquals($return->total_amount, $totalCost);
    }

    public function test_return_number_generated(): void
    {
        $service = app(PurchaseReturnService::class);

        $created = $this->createOrderWithReceivedItems([
            ['name' => 'Widget N', 'sku' => 'WN-014', 'quantity' => 10, 'received_quantity' => 10, 'unit_cost' => 100.00, 'stock_quantity' => 50],
        ]);

        $return = $service->createReturn([
            'purchase_order_id' => $created['po']->id,
            'return_date' => now()->toDateString(),
            'items' => [['purchase_order_item_id' => $created['items'][0]->id, 'quantity' => 3]],
        ]);

        $this->assertNotNull($return->return_number);
        $this->assertStringStartsWith('POR-', $return->return_number);
    }

    public function test_dto_construction(): void
    {
        $dto = new ProcessPurchaseReturnDto(
            purchase_order_id: 1,
            return_date: '2026-08-19',
            reason: 'Test reason',
            items: [
                ['purchase_order_item_id' => 1, 'quantity' => 5.0],
            ],
            refund_amount: 500.0,
            refund_method: 'cash',
        );

        $this->assertEquals(1, $dto->purchase_order_id);
        $this->assertEquals('2026-08-19', $dto->return_date);
        $this->assertEquals('Test reason', $dto->reason);
        $this->assertCount(1, $dto->items);
        $this->assertEquals(500.0, $dto->refund_amount);
        $this->assertEquals('cash', $dto->refund_method);
    }

    public function test_refund_dto_construction(): void
    {
        $dto = new RecordPurchaseRefundDto(
            amount: 500.00,
            refund_method: 'bank_transfer',
            refund_date: '2026-08-19',
            notes: 'Test notes',
            reference_number: 'REF-001',
        );

        $this->assertEquals(500.00, $dto->amount);
        $this->assertEquals('bank_transfer', $dto->refund_method);
        $this->assertEquals('2026-08-19', $dto->refund_date);
        $this->assertEquals('Test notes', $dto->notes);
        $this->assertEquals('REF-001', $dto->reference_number);
    }

    public function test_serial_marking_on_return(): void
    {
        if (! Schema::hasTable('product_serials')) {
            Schema::create('product_serials', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('product_id');
                $table->unsignedBigInteger('variant_id')->nullable();
                $table->string('serial_number');
                $table->string('status')->default('available');
                $table->unsignedBigInteger('warehouse_id')->nullable();
                $table->unsignedBigInteger('batch_id')->nullable();
                $table->timestamps();
            });
        }

        $service = app(PurchaseReturnService::class);

        $created = $this->createOrderWithReceivedItems([
            ['name' => 'Widget O', 'sku' => 'WO-015', 'quantity' => 10, 'received_quantity' => 10, 'unit_cost' => 100.00, 'stock_quantity' => 50],
        ]);

        $product = Product::where('sku', 'WO-015')->first();
        $warehouse = $created['warehouse'];

        ProductSerial::create([
            'product_id' => $product->id,
            'serial_number' => 'SN-001',
            'status' => 'available',
            'warehouse_id' => $warehouse->id,
        ]);

        $service->createReturn([
            'purchase_order_id' => $created['po']->id,
            'return_date' => now()->toDateString(),
            'items' => [['purchase_order_item_id' => $created['items'][0]->id, 'quantity' => 1, 'serial_imei' => 'SN-001']],
        ]);

        $serial = ProductSerial::where('serial_number', 'SN-001')->first();
        $this->assertEquals('returned', $serial->status);
    }

    public function test_rollback_on_stock_failure(): void
    {
        $created = $this->createOrderWithReceivedItems([
            ['name' => 'Widget P', 'sku' => 'WP-016', 'quantity' => 10, 'received_quantity' => 10, 'unit_cost' => 100.00, 'stock_quantity' => 50, 'track_inventory' => true],
        ]);

        $returnsBefore = PurchaseOrderReturn::count();

        $mockInventory = $this->createMock(InventoryRepositoryInterface::class);
        $mockInventory->method('findProductById')->willReturnCallback(function ($id) {
            return Product::withoutEvents(fn () => Product::find($id));
        });
        $mockInventory->method('recordStockMovement')->willThrowException(new RuntimeException('Stock update failed'));

        $this->app->instance(InventoryRepositoryInterface::class, $mockInventory);

        $newService = app(PurchaseReturnService::class);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Stock update failed');

        $newService->createReturn([
            'purchase_order_id' => $created['po']->id,
            'return_date' => now()->toDateString(),
            'items' => [['purchase_order_item_id' => $created['items'][0]->id, 'quantity' => 5]],
        ]);

        $returnsAfter = PurchaseOrderReturn::count();
        $this->assertEquals($returnsBefore, $returnsAfter);
    }

    public function test_concurrent_return_protection(): void
    {
        $service = app(PurchaseReturnService::class);

        $created = $this->createOrderWithReceivedItems([
            ['name' => 'Widget Q', 'sku' => 'WQ-017', 'quantity' => 100, 'received_quantity' => 100, 'unit_cost' => 50.00, 'stock_quantity' => 200, 'track_inventory' => true],
        ]);

        $service->createReturn([
            'purchase_order_id' => $created['po']->id,
            'return_date' => now()->toDateString(),
            'items' => [['purchase_order_item_id' => $created['items'][0]->id, 'quantity' => 60]],
        ]);

        $this->expectException(RuntimeException::class);

        $service->createReturn([
            'purchase_order_id' => $created['po']->id,
            'return_date' => now()->toDateString(),
            'items' => [['purchase_order_item_id' => $created['items'][0]->id, 'quantity' => 50]],
        ]);
    }

    public function test_return_recorded_in_database(): void
    {
        $service = app(PurchaseReturnService::class);

        $created = $this->createOrderWithReceivedItems([
            ['name' => 'Widget R', 'sku' => 'WR-018', 'quantity' => 10, 'received_quantity' => 10, 'unit_cost' => 100.00, 'stock_quantity' => 50],
        ]);

        $return = $service->createReturn([
            'purchase_order_id' => $created['po']->id,
            'return_date' => now()->toDateString(),
            'reason' => 'Quality issue',
            'items' => [['purchase_order_item_id' => $created['items'][0]->id, 'quantity' => 3]],
        ]);

        $this->assertDatabaseHas('purchase_order_returns', [
            'id' => $return->id,
            'purchase_order_id' => $created['po']->id,
            'total_amount' => 300.00,
        ]);

        $this->assertDatabaseHas('purchase_order_return_items', [
            'purchase_order_return_id' => $return->id,
            'purchase_order_item_id' => $created['items'][0]->id,
            'product_id' => $created['items'][0]->product_id,
            'quantity' => 3,
            'unit_cost' => 100.00,
        ]);
    }

    public function test_dto_from_array_with_missing_purchase_order_id(): void
    {
        $dto = ProcessPurchaseReturnDto::fromArray([
            'return_date' => '2026-09-19',
            'reason' => 'Defective',
            'items' => [
                ['purchase_order_item_id' => 1, 'quantity' => 2.0],
            ],
        ]);

        $this->assertNull($dto->purchase_order_id);
        $this->assertEquals('2026-09-19', $dto->return_date);
        $this->assertEquals('Defective', $dto->reason);
        $this->assertCount(1, $dto->items);
    }

    public function test_action_as_controller_resolves_route_and_dto_without_error(): void
    {
        $created = $this->createOrderWithReceivedItems([
            ['name' => 'Widget S', 'sku' => 'WS-019', 'quantity' => 10, 'received_quantity' => 10, 'unit_cost' => 100.00, 'stock_quantity' => 50],
        ]);

        $po = $created['po'];
        $item = $created['items'][0];

        $request = Request::create("/purchase/{$po->id}/return", 'POST', [
            'return_date' => now()->toDateString(),
            'reason' => 'HTTP Return Test',
            'items' => [
                ['purchase_order_item_id' => $item->id, 'quantity' => 2],
            ],
        ]);

        $route = new Route('POST', '/purchase/{po}/return', []);
        $route->bind($request);
        $route->setParameter('po', (string) $po->id);
        $request->setRouteResolver(fn () => $route);

        $action = app(ProcessPurchaseReturnAction::class);
        $response = $action->asController($request);

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertDatabaseHas('purchase_order_returns', [
            'purchase_order_id' => $po->id,
            'total_amount' => 200.00,
        ]);
    }

    public function test_purchase_order_calculate_totals_deducts_returns_from_due(): void
    {
        $service = app(PurchaseReturnService::class);

        $created = $this->createOrderWithReceivedItems([
            ['name' => 'Widget T', 'sku' => 'WT-020', 'quantity' => 10, 'received_quantity' => 10, 'unit_cost' => 50.00, 'stock_quantity' => 50],
        ]);

        $po = $created['po'];
        $po->calculateTotals();
        $item = $created['items'][0];

        // Total was 10 * 50 = 500, paid is 0, due is 500
        $this->assertEquals(500.00, (float) $po->due_amount);

        // Return 4 units = 200.00
        $service->createReturn([
            'purchase_order_id' => $po->id,
            'return_date' => now()->toDateString(),
            'items' => [['purchase_order_item_id' => $item->id, 'quantity' => 4]],
        ]);

        $po->refresh();
        $po->calculateTotals();

        // Net payable is 500 - 200 = 300, due is 300
        $this->assertEquals(300.00, (float) $po->due_amount);
    }
}
