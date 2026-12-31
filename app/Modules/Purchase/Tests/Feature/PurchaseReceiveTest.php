<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Tests\Feature;

use App\Modules\Inventory\Contracts\InventoryRepositoryInterface;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductSerial;
use App\Modules\Purchase\Actions\ReceivePurchaseOrderAction;
use App\Modules\Purchase\Dtos\PurchaseReceiveDto;
use App\Modules\Purchase\Events\PurchaseReceivedEvent;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Models\PurchaseOrderItem;
use App\Modules\Purchase\Models\Supplier;
use App\Modules\Purchase\Services\PurchaseReceiveService;
use App\Ship\Services\OutboxService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class PurchaseReceiveTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::connection('central')->hasTable('tenants')) {
            Schema::connection('central')->create('tenants', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->json('data')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tenants')) {
            Schema::create('tenants', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->json('data')->nullable();
                $table->timestamps();
            });
        }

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
                $table->decimal('profit_margin', 10, 2)->nullable();
                $table->decimal('stock_quantity', 15, 2)->default(0);
                $table->boolean('is_active')->default(true);
                $table->boolean('track_inventory')->default(true);
                $table->string('inventory_method')->default('fifo');
                $table->string('product_type')->nullable();
                $table->boolean('is_variable')->default(false);
                $table->json('attributes')->nullable();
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
                $table->decimal('profit_margin', 10, 2)->nullable();
                $table->decimal('selling_price', 15, 2)->nullable();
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
                $table->string('payment_number')->nullable();
                $table->string('payment_method')->default('cash');
                $table->decimal('amount', 15, 2)->default(0);
                $table->string('status')->default('completed');
                $table->string('transaction_id')->nullable();
                $table->text('notes')->nullable();
                $table->string('reference_number')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->string('processed_by')->nullable();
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
                $table->string('user_id')->nullable();
                $table->string('user_type')->nullable();
                $table->string('action');
                $table->string('model_type')->nullable();
                $table->unsignedBigInteger('model_id')->nullable();
                $table->string('model_name')->nullable();
                $table->json('old_values')->nullable();
                $table->json('new_values')->nullable();
                $table->json('changes')->nullable();
                $table->text('description')->nullable();
                $table->string('ip_address')->nullable();
                $table->text('user_agent')->nullable();
                $table->string('route')->nullable();
                $table->string('method')->nullable();
                $table->json('request_data')->nullable();
                $table->string('status')->nullable();
                $table->text('error_message')->nullable();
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
                $table->string('event_id')->unique();
                $table->string('event_type');
                $table->string('aggregate_type')->nullable();
                $table->string('aggregate_id')->nullable();
                $table->timestamp('processed_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('batches')) {
            Schema::create('batches', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('product_id');
                $table->unsignedBigInteger('variant_id')->nullable();
                $table->unsignedBigInteger('warehouse_id')->nullable();
                $table->string('batch_number');
                $table->date('manufacturing_date')->nullable();
                $table->date('expiry_date')->nullable();
                $table->decimal('quantity', 18, 4)->default(0);
                $table->decimal('unit_cost', 15, 2)->default(0);
                $table->decimal('selling_price', 15, 2)->default(0);
                $table->decimal('profit_margin', 10, 2)->nullable();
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
                $table->boolean('require_batch_on_purchase')->nullable();
                $table->boolean('require_batch_on_sale')->nullable();
                $table->timestamps();
            });
        }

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
                $table->unsignedBigInteger('sales_order_item_id')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('purchase_order_receive_runs')) {
            Schema::create('purchase_order_receive_runs', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('purchase_order_id');
                $table->string('status', 32)->default('pending');
                $table->json('payload')->nullable();
                $table->unsignedBigInteger('total_serial_units')->default(0);
                $table->unsignedBigInteger('processed_serial_units')->default(0);
                $table->unsignedInteger('pending_chunks')->default(0);
                $table->unsignedInteger('completed_chunks')->default(0);
                $table->text('error_message')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * @return array{po: PurchaseOrder, items: array<int, PurchaseOrderItem>, warehouse: Warehouse, products: array<int, Product>}
     */
    private function createOrderWithItems(array $itemsData, string $status = PurchaseOrder::STATUS_APPROVED): array
    {
        $warehouse = Warehouse::create(['name' => 'Test Warehouse', 'code' => 'WH-001']);
        $supplier = Supplier::create(['name' => 'Test Supplier']);

        $po = PurchaseOrder::create([
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'po_number' => 'PO-'.strtoupper(uniqid()),
            'status' => $status,
            'order_date' => now(),
            'total_amount' => 0,
            'paid_amount' => 0,
        ]);

        $createdItems = [];
        $createdProducts = [];

        foreach ($itemsData as $itemData) {
            $product = Product::create([
                'name' => $itemData['name'] ?? 'Product '.rand(1, 99999),
                'sku' => $itemData['sku'] ?? 'SKU-'.strtoupper(uniqid()),
                'cost_price' => $itemData['unit_cost'] ?? 100,
                'selling_price' => $itemData['selling_price'] ?? 0,
                'stock_quantity' => $itemData['stock_quantity'] ?? 0,
                'track_inventory' => $itemData['track_inventory'] ?? true,
                'inventory_method' => $itemData['inventory_method'] ?? 'fifo',
                'attributes' => $itemData['attributes'] ?? null,
            ]);

            $qty = $itemData['quantity'] ?? 10;
            $unitCost = $itemData['unit_cost'] ?? 100.00;

            $poItem = PurchaseOrderItem::create([
                'purchase_order_id' => $po->id,
                'product_id' => $product->id,
                'quantity' => $qty,
                'received_quantity' => $itemData['received_quantity'] ?? 0,
                'unit_cost' => $unitCost,
                'selling_price' => $itemData['selling_price'] ?? null,
                'subtotal' => $qty * $unitCost,
                'total_amount' => $qty * $unitCost,
            ]);

            $createdItems[] = $poItem;
            $createdProducts[] = $product;
        }

        return ['po' => $po, 'items' => $createdItems, 'warehouse' => $warehouse, 'products' => $createdProducts];
    }

    private function dtoFor(array $items): PurchaseReceiveDto
    {
        return new PurchaseReceiveDto(items: $items);
    }

    public function test_successful_full_receive(): void
    {
        $service = app(PurchaseReceiveService::class);
        $created = $this->createOrderWithItems([
            ['name' => 'Widget A', 'quantity' => 10, 'unit_cost' => 100.00],
        ]);

        $order = $service->receive($created['po']->id, $this->dtoFor([
            ['id' => $created['items'][0]->id, 'received_quantity' => 10],
        ]));

        $this->assertEquals(PurchaseOrder::STATUS_RECEIVED, $order->status);
        $this->assertEquals(10, $order->items->first()->received_quantity);
    }

    public function test_successful_partial_receive(): void
    {
        $service = app(PurchaseReceiveService::class);
        $created = $this->createOrderWithItems([
            ['name' => 'Widget B', 'quantity' => 100, 'unit_cost' => 50.00],
        ]);

        $order = $service->receive($created['po']->id, $this->dtoFor([
            ['id' => $created['items'][0]->id, 'received_quantity' => 40],
        ]));

        $this->assertEquals(PurchaseOrder::STATUS_PARTIALLY_RECEIVED, $order->status);
        $this->assertEquals(40, $order->items->first()->received_quantity);
    }

    public function test_multiple_partial_receives(): void
    {
        $service = app(PurchaseReceiveService::class);
        $created = $this->createOrderWithItems([
            ['name' => 'Widget C', 'quantity' => 100, 'unit_cost' => 50.00],
        ]);

        $service->receive($created['po']->id, $this->dtoFor([
            ['id' => $created['items'][0]->id, 'received_quantity' => 30],
        ]));

        $service->receive($created['po']->id, $this->dtoFor([
            ['id' => $created['items'][0]->id, 'received_quantity' => 30],
        ]));

        $order = $service->receive($created['po']->id, $this->dtoFor([
            ['id' => $created['items'][0]->id, 'received_quantity' => 40],
        ]));

        $this->assertEquals(PurchaseOrder::STATUS_RECEIVED, $order->status);
        $this->assertEquals(100, $order->items->first()->received_quantity);
    }

    public function test_over_receive_rejection(): void
    {
        $service = app(PurchaseReceiveService::class);
        $created = $this->createOrderWithItems([
            ['name' => 'Widget D', 'quantity' => 10, 'unit_cost' => 100.00],
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('exceeds remaining quantity');

        $service->receive($created['po']->id, $this->dtoFor([
            ['id' => $created['items'][0]->id, 'received_quantity' => 15],
        ]));
    }

    public function test_zero_quantity_rejection(): void
    {
        $service = app(PurchaseReceiveService::class);
        $created = $this->createOrderWithItems([
            ['name' => 'Widget E', 'quantity' => 10, 'unit_cost' => 100.00],
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('greater than zero');

        $service->receive($created['po']->id, $this->dtoFor([
            ['id' => $created['items'][0]->id, 'received_quantity' => 0],
        ]));
    }

    public function test_negative_quantity_rejection(): void
    {
        $service = app(PurchaseReceiveService::class);
        $created = $this->createOrderWithItems([
            ['name' => 'Widget F', 'quantity' => 10, 'unit_cost' => 100.00],
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('cannot be negative');

        $service->receive($created['po']->id, $this->dtoFor([
            ['id' => $created['items'][0]->id, 'received_quantity' => -5],
        ]));
    }

    public function test_invalid_purchase_order(): void
    {
        $service = app(PurchaseReceiveService::class);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Purchase order not found');

        $service->receive(999999, $this->dtoFor([
            ['id' => 1, 'received_quantity' => 1],
        ]));
    }

    public function test_draft_order_rejection(): void
    {
        $service = app(PurchaseReceiveService::class);
        $created = $this->createOrderWithItems([
            ['name' => 'Widget G', 'quantity' => 10, 'unit_cost' => 100.00],
        ], PurchaseOrder::STATUS_DRAFT);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Only approved or partially received');

        $service->receive($created['po']->id, $this->dtoFor([
            ['id' => $created['items'][0]->id, 'received_quantity' => 5],
        ]));
    }

    public function test_cancelled_order_rejection(): void
    {
        $service = app(PurchaseReceiveService::class);
        $created = $this->createOrderWithItems([
            ['name' => 'Widget H', 'quantity' => 10, 'unit_cost' => 100.00],
        ], PurchaseOrder::STATUS_CANCELLED);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Only approved or partially received');

        $service->receive($created['po']->id, $this->dtoFor([
            ['id' => $created['items'][0]->id, 'received_quantity' => 5],
        ]));
    }

    public function test_fully_received_order_rejection(): void
    {
        $service = app(PurchaseReceiveService::class);
        $created = $this->createOrderWithItems([
            ['name' => 'Widget I', 'quantity' => 10, 'unit_cost' => 100.00, 'received_quantity' => 10],
        ], PurchaseOrder::STATUS_RECEIVED);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Only approved or partially received');

        $service->receive($created['po']->id, $this->dtoFor([
            ['id' => $created['items'][0]->id, 'received_quantity' => 5],
        ]));
    }

    public function test_stock_increase(): void
    {
        $service = app(PurchaseReceiveService::class);
        $created = $this->createOrderWithItems([
            ['name' => 'Widget J', 'quantity' => 10, 'unit_cost' => 100.00, 'stock_quantity' => 5],
        ]);

        $product = $created['products'][0];
        $stockBefore = $product->stock_quantity;

        $service->receive($created['po']->id, $this->dtoFor([
            ['id' => $created['items'][0]->id, 'received_quantity' => 4],
        ]));

        $stockAfter = Product::find($product->id)->stock_quantity;
        $this->assertEquals((float) $stockBefore + 4, (float) $stockAfter);
    }

    public function test_stock_ledger_recorded(): void
    {
        $service = app(PurchaseReceiveService::class);
        $created = $this->createOrderWithItems([
            ['name' => 'Widget K', 'quantity' => 10, 'unit_cost' => 100.00],
        ]);

        $service->receive($created['po']->id, $this->dtoFor([
            ['id' => $created['items'][0]->id, 'received_quantity' => 5],
        ]));

        $this->assertDatabaseHas('stock_ledgers', [
            'transaction_type' => StockLedger::TYPE_IN,
            'reference_type' => PurchaseOrder::class,
            'reference_id' => $created['po']->id,
            'product_id' => $created['products'][0]->id,
        ]);
    }

    public function test_received_date_set_on_full_receive(): void
    {
        $service = app(PurchaseReceiveService::class);
        $created = $this->createOrderWithItems([
            ['name' => 'Widget L', 'quantity' => 10, 'unit_cost' => 100.00],
        ]);

        $order = $service->receive($created['po']->id, new PurchaseReceiveDto(
            items: [['id' => $created['items'][0]->id, 'received_quantity' => 10]],
            received_date: '2026-01-15',
        ));

        $this->assertNotNull($order->received_date);
    }

    public function test_transaction_rollback_on_stock_failure(): void
    {
        $created = $this->createOrderWithItems([
            ['name' => 'Widget M', 'quantity' => 10, 'unit_cost' => 100.00],
        ]);

        $mockInventory = $this->createMock(InventoryRepositoryInterface::class);
        $mockInventory->method('recordStockMovement')->willThrowException(new RuntimeException('Stock update failed'));

        $this->app->instance(InventoryRepositoryInterface::class, $mockInventory);

        $service = app(PurchaseReceiveService::class);
        $action = new ReceivePurchaseOrderAction($service, app(OutboxService::class));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Stock update failed');

        $action->run($created['po'], $this->dtoFor([
            ['id' => $created['items'][0]->id, 'received_quantity' => 5],
        ]));

        $this->assertDatabaseHas('purchase_order_items', [
            'id' => $created['items'][0]->id,
            'received_quantity' => 0,
        ]);
        $this->assertDatabaseMissing('stock_ledgers', ['reference_type' => PurchaseOrder::class]);
    }

    public function test_duplicate_receive_prevented_after_full_receive(): void
    {
        $service = app(PurchaseReceiveService::class);
        $created = $this->createOrderWithItems([
            ['name' => 'Widget N', 'quantity' => 10, 'unit_cost' => 100.00],
        ]);

        $service->receive($created['po']->id, $this->dtoFor([
            ['id' => $created['items'][0]->id, 'received_quantity' => 10],
        ]));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Only approved or partially received');

        $service->receive($created['po']->id, $this->dtoFor([
            ['id' => $created['items'][0]->id, 'received_quantity' => 5],
        ]));
    }

    public function test_idempotency_token_prevents_duplicate(): void
    {
        $service = app(PurchaseReceiveService::class);
        $created = $this->createOrderWithItems([
            ['name' => 'Widget O', 'quantity' => 10, 'unit_cost' => 100.00],
        ]);

        $token = 'idem-receive-123';

        $service->receive($created['po']->id, new PurchaseReceiveDto(
            items: [['id' => $created['items'][0]->id, 'received_quantity' => 10]],
            idempotency_token: $token,
        ));

        $order = $service->receive($created['po']->id, new PurchaseReceiveDto(
            items: [['id' => $created['items'][0]->id, 'received_quantity' => 10]],
            idempotency_token: $token,
        ));

        $this->assertEquals(10, $order->items->first()->received_quantity);
        $this->assertEquals(1, DB::table('stock_ledgers')->where('reference_type', PurchaseOrder::class)->count());
    }

    public function test_event_dispatched(): void
    {
        Event::fake();

        $service = app(PurchaseReceiveService::class);
        $action = new ReceivePurchaseOrderAction($service, app(OutboxService::class));

        $created = $this->createOrderWithItems([
            ['name' => 'Widget P', 'quantity' => 10, 'unit_cost' => 100.00],
        ]);

        $action->run($created['po'], $this->dtoFor([
            ['id' => $created['items'][0]->id, 'received_quantity' => 5],
        ]));

        Event::assertDispatched(PurchaseReceivedEvent::class);
    }

    public function test_outbox_record_created(): void
    {
        $service = app(PurchaseReceiveService::class);
        $action = new ReceivePurchaseOrderAction($service, app(OutboxService::class));

        $created = $this->createOrderWithItems([
            ['name' => 'Widget Q', 'quantity' => 10, 'unit_cost' => 100.00],
        ]);

        $action->run($created['po'], $this->dtoFor([
            ['id' => $created['items'][0]->id, 'received_quantity' => 5],
        ]));

        $this->assertDatabaseHas('outbox_events', [
            'event_type' => 'PurchaseReceived',
            'aggregate_type' => 'PurchaseOrder',
            'aggregate_id' => (string) $created['po']->id,
        ]);
    }

    public function test_audit_log_created(): void
    {
        $service = app(PurchaseReceiveService::class);
        $created = $this->createOrderWithItems([
            ['name' => 'Widget R', 'quantity' => 10, 'unit_cost' => 100.00],
        ]);

        $service->receive($created['po']->id, $this->dtoFor([
            ['id' => $created['items'][0]->id, 'received_quantity' => 5],
        ]));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'PURCHASE_RECEIVED',
            'model_type' => PurchaseOrder::class,
            'model_id' => $created['po']->id,
        ]);
    }

    public function test_cost_price_updated(): void
    {
        $service = app(PurchaseReceiveService::class);
        $created = $this->createOrderWithItems([
            ['name' => 'Widget S', 'quantity' => 10, 'unit_cost' => 250.00, 'selling_price' => 300.00],
        ]);

        $service->receive($created['po']->id, $this->dtoFor([
            ['id' => $created['items'][0]->id, 'received_quantity' => 5],
        ]));

        $product = Product::find($created['products'][0]->id);
        $this->assertEquals(250.00, $product->cost_price);
        $this->assertEquals(300.00, $product->selling_price);
    }

    public function test_serial_auto_generated_for_non_batch_product(): void
    {
        $service = app(PurchaseReceiveService::class);
        $created = $this->createOrderWithItems([
            ['name' => 'Widget T', 'quantity' => 3, 'unit_cost' => 100.00],
        ]);

        $service->receive($created['po']->id, $this->dtoFor([
            ['id' => $created['items'][0]->id, 'received_quantity' => 3],
        ]));

        $this->assertEquals(3, ProductSerial::where('product_id', $created['products'][0]->id)->count());
    }

    public function test_batch_created_for_batch_tracked_product(): void
    {
        $service = app(PurchaseReceiveService::class);
        $created = $this->createOrderWithItems([
            [
                'name' => 'Widget U',
                'quantity' => 5,
                'unit_cost' => 100.00,
                'attributes' => ['batch_tracking' => ['enabled' => true, 'batch_number_prefix' => 'LOT', 'batch_number_format' => 'sequential']],
            ],
        ]);

        $service->receive($created['po']->id, $this->dtoFor([
            ['id' => $created['items'][0]->id, 'received_quantity' => 5],
        ]));

        $batch = Batch::where('product_id', $created['products'][0]->id)
            ->where('reference_type', PurchaseOrder::class)
            ->where('reference_id', $created['po']->id)
            ->first();

        $this->assertNotNull($batch);
        $this->assertEquals(5, $batch->quantity);
    }

    public function test_concurrent_receive_protection_sequential(): void
    {
        $service = app(PurchaseReceiveService::class);
        $created = $this->createOrderWithItems([
            ['name' => 'Widget V', 'quantity' => 100, 'unit_cost' => 50.00],
        ]);

        $service->receive($created['po']->id, $this->dtoFor([
            ['id' => $created['items'][0]->id, 'received_quantity' => 80],
        ]));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('exceeds remaining quantity');

        $service->receive($created['po']->id, $this->dtoFor([
            ['id' => $created['items'][0]->id, 'received_quantity' => 50],
        ]));

        $this->assertEquals(80, PurchaseOrderItem::find($created['items'][0]->id)->received_quantity);
    }

    public function test_html_response_is_redirect(): void
    {
        $service = app(PurchaseReceiveService::class);
        $action = new ReceivePurchaseOrderAction($service, app(OutboxService::class));

        $created = $this->createOrderWithItems([
            ['name' => 'Widget W', 'quantity' => 10, 'unit_cost' => 100.00],
        ]);

        $order = $service->receive($created['po']->id, $this->dtoFor([
            ['id' => $created['items'][0]->id, 'received_quantity' => 5],
        ]));

        $response = $action->htmlResponse($order);
        $this->assertInstanceOf(RedirectResponse::class, $response);
    }

    public function test_json_response_contract(): void
    {
        $service = app(PurchaseReceiveService::class);
        $action = new ReceivePurchaseOrderAction($service, app(OutboxService::class));

        $created = $this->createOrderWithItems([
            ['name' => 'Widget X', 'quantity' => 10, 'unit_cost' => 100.00],
        ]);

        $order = $service->receive($created['po']->id, $this->dtoFor([
            ['id' => $created['items'][0]->id, 'received_quantity' => 5],
        ]));

        $response = $action->jsonResponse($order);
        $data = $response->getData(true);

        $this->assertTrue($data['success']);
        $this->assertArrayHasKey('data', $data);
        $this->assertArrayHasKey('message', $data);
    }

    public function test_chunked_serial_generation_for_large_quantity(): void
    {
        $service = app(PurchaseReceiveService::class);

        $created = $this->createOrderWithItems([
            ['name' => 'Chunked Widget', 'quantity' => 4500, 'unit_cost' => 10.00],
        ]);

        $order = $service->receive($created['po']->id, $this->dtoFor([
            ['id' => $created['items'][0]->id, 'received_quantity' => 4500],
        ]));

        $this->assertEquals(PurchaseOrder::STATUS_RECEIVED, $order->status);
        $this->assertEquals(4500, ProductSerial::where('product_id', $created['products'][0]->id)->count());
    }

    public function test_multiple_products_simultaneous_receive_with_chunks(): void
    {
        $service = app(PurchaseReceiveService::class);

        $created = $this->createOrderWithItems([
            ['name' => 'Product Alpha', 'quantity' => 2500, 'unit_cost' => 20.00],
            ['name' => 'Product Beta', 'quantity' => 3000, 'unit_cost' => 35.00],
            ['name' => 'Product Gamma', 'quantity' => 1200, 'unit_cost' => 50.00],
        ]);

        $order = $service->receive($created['po']->id, $this->dtoFor([
            ['id' => $created['items'][0]->id, 'received_quantity' => 2500],
            ['id' => $created['items'][1]->id, 'received_quantity' => 3000],
            ['id' => $created['items'][2]->id, 'received_quantity' => 1200],
        ]));

        $this->assertEquals(PurchaseOrder::STATUS_RECEIVED, $order->status);
        $this->assertEquals(2500, ProductSerial::where('product_id', $created['products'][0]->id)->count());
        $this->assertEquals(3000, ProductSerial::where('product_id', $created['products'][1]->id)->count());
        $this->assertEquals(1200, ProductSerial::where('product_id', $created['products'][2]->id)->count());
    }

    public function test_profit_margin_propagates_to_batch_and_product_on_receive(): void
    {
        $service = app(PurchaseReceiveService::class);

        $created = $this->createOrderWithItems([
            [
                'name' => 'Margin Tracked Product',
                'quantity' => 5,
                'unit_cost' => 10.00,
                'attributes' => ['batch_tracking' => ['enable_batch_tracking' => true]],
            ],
        ]);

        $item = $created['items'][0];
        $item->update(['selling_price' => 12.00, 'profit_margin' => 20.00]);

        $order = $service->receive($created['po']->id, $this->dtoFor([
            ['id' => $item->id, 'received_quantity' => 5, 'batch_number' => 'LOT-MARGIN-01'],
        ]));

        $this->assertEquals(PurchaseOrder::STATUS_RECEIVED, $order->status);

        $batch = Batch::where('batch_number', 'LOT-MARGIN-01')->first();
        $this->assertNotNull($batch);
        $this->assertEquals(12.00, (float) $batch->selling_price);
        $this->assertEquals(20.00, (float) $batch->profit_margin);

        $product = Product::find($created['products'][0]->id);
        $this->assertNotNull($product);
        $this->assertEquals(12.00, (float) $product->selling_price);
        $this->assertEquals(20.00, (float) $product->profit_margin);
    }
}
