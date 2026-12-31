<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Tests\Feature;

use App\Models\Setting;
use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Modules\Purchase\Actions\CreateSupplierAction;
use App\Modules\Purchase\Actions\RecordPurchasePaymentAction;
use App\Modules\Purchase\Actions\UpdateSupplierAction;
use App\Modules\Purchase\Contracts\PurchaseRepositoryInterface;
use App\Modules\Purchase\Dtos\CreateSupplierDto;
use App\Modules\Purchase\Dtos\RecordPurchasePaymentDto;
use App\Modules\Purchase\Dtos\UpdateSupplierDto;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Models\Supplier;
use App\Modules\Purchase\Services\PurchaseAccountingService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Stancl\Tenancy\Events\TenantCreated;
use Stancl\Tenancy\Events\TenantDeleted;
use Tests\TestCase;

class SupplierBalanceCalculationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['tenancy.bootstrappers' => []]);
        Event::forget(TenantCreated::class);
        Event::forget(TenantDeleted::class);

        $create = function (string $table, \Closure $callback): void {
            if (! Schema::hasTable($table)) {
                Schema::create($table, $callback);
            }
        };

        $create('suppliers', function (Blueprint $t): void {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('name');
            $t->string('company_name')->nullable();
            $t->string('email')->nullable();
            $t->string('phone')->nullable();
            $t->string('address')->nullable();
            $t->string('city')->nullable();
            $t->string('state')->nullable();
            $t->string('zip_code')->nullable();
            $t->string('country')->nullable();
            $t->string('tax_id')->nullable();
            $t->decimal('credit_limit', 15, 2)->default(0);
            $t->decimal('opening_balance', 15, 2)->default(0);
            $t->decimal('balance_due', 15, 2)->default(0);
            $t->text('notes')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->softDeletes();
        });

        $create('purchase_order_items', function (Blueprint $t): void {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->unsignedBigInteger('purchase_order_id');
            $t->unsignedBigInteger('product_id')->nullable();
            $t->string('product_name')->nullable();
            $t->decimal('quantity', 15, 2)->default(1);
            $t->decimal('quantity_received', 15, 2)->default(0);
            $t->decimal('unit_cost', 15, 2)->default(0);
            $t->decimal('subtotal', 15, 2)->default(0);
            $t->decimal('total', 15, 2)->default(0);
            $t->timestamps();
        });

        $create('purchase_orders', function (Blueprint $t): void {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->unsignedBigInteger('supplier_id')->nullable();
            $t->unsignedBigInteger('warehouse_id')->nullable();
            $t->string('po_number')->unique();
            $t->dateTime('order_date');
            $t->date('expected_delivery_date')->nullable();
            $t->string('status')->default('received');
            $t->decimal('subtotal', 15, 2)->default(0);
            $t->decimal('tax_rate', 5, 2)->default(0);
            $t->decimal('tax_amount', 15, 2)->default(0);
            $t->string('discount_type')->default('flat');
            $t->decimal('discount_rate', 5, 2)->default(0);
            $t->decimal('discount_amount', 15, 2)->default(0);
            $t->decimal('shipping_cost', 15, 2)->default(0);
            $t->decimal('total_amount', 15, 2)->default(0);
            $t->decimal('paid_amount', 15, 2)->default(0);
            $t->decimal('due_amount', 15, 2)->default(0);
            $t->string('payment_status')->default('due');
            $t->text('notes')->nullable();
            $t->text('terms')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->unsignedInteger('version')->default(0);
            $t->timestamps();
            $t->softDeletes();
        });

        $create('purchase_order_payments', function (Blueprint $t): void {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->unsignedBigInteger('purchase_order_id');
            $t->string('payment_number')->nullable();
            $t->string('payment_method');
            $t->unsignedBigInteger('bank_id')->nullable();
            $t->decimal('amount', 15, 2);
            $t->string('status')->default('completed');
            $t->string('reference_number')->nullable();
            $t->text('notes')->nullable();
            $t->dateTime('paid_at')->nullable();
            $t->unsignedBigInteger('processed_by')->nullable();
            $t->timestamps();
        });

        $create('settings', function (Blueprint $t): void {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('key')->unique();
            $t->text('value')->nullable();
            $t->timestamps();
        });
    }

    public function test_supplier_balance_due_calculation_combines_opening_balance_and_purchase_orders(): void
    {
        $supplier = Supplier::query()->create([
            'name' => 'Supplier Alpha',
            'opening_balance' => 10000.00,
            'balance_due' => 10000.00,
        ]);

        $this->assertEquals(10000.00, $supplier->calculateTotalDue());

        // Create PO with 5,000 due
        PurchaseOrder::query()->create([
            'supplier_id' => $supplier->id,
            'po_number' => 'PO-001',
            'order_date' => now(),
            'status' => 'received',
            'total_amount' => 5000.00,
            'paid_amount' => 0.00,
            'due_amount' => 5000.00,
            'payment_status' => 'due',
        ]);

        // Create second PO with 3,000 total, 1,000 paid, 2,000 due
        PurchaseOrder::query()->create([
            'supplier_id' => $supplier->id,
            'po_number' => 'PO-002',
            'order_date' => now(),
            'status' => 'received',
            'total_amount' => 3000.00,
            'paid_amount' => 1000.00,
            'due_amount' => 2000.00,
            'payment_status' => 'partial',
        ]);

        // Cancelled PO should be excluded
        PurchaseOrder::query()->create([
            'supplier_id' => $supplier->id,
            'po_number' => 'PO-003',
            'order_date' => now(),
            'status' => 'cancelled',
            'total_amount' => 9999.00,
            'paid_amount' => 0.00,
            'due_amount' => 9999.00,
            'payment_status' => 'due',
        ]);

        // Total due should be: 10,000 (opening) + 5,000 + 2,000 = 17,000.00
        $this->assertEquals(17000.00, $supplier->calculateTotalDue());

        $supplier->syncBalanceDue();
        $this->assertEquals(17000.00, $supplier->fresh()->balance_due);
    }

    public function test_repository_get_supplier_total_due_and_balances(): void
    {
        $supplier = Supplier::query()->create([
            'name' => 'Supplier Beta',
            'opening_balance' => 500.00,
            'balance_due' => 500.00,
        ]);

        PurchaseOrder::query()->create([
            'supplier_id' => $supplier->id,
            'po_number' => 'PO-B1',
            'order_date' => now(),
            'status' => 'received',
            'total_amount' => 1500.00,
            'paid_amount' => 500.00,
            'due_amount' => 1000.00,
            'payment_status' => 'partial',
        ]);

        $repo = app(PurchaseRepositoryInterface::class);

        $totalDue = $repo->getSupplierTotalDue($supplier->id);
        $this->assertEquals(1500.00, $totalDue);

        $balances = $repo->getSupplierBalances([$supplier->id]);
        $this->assertTrue($balances->has($supplier->id));
        $this->assertEquals(1500.00, $balances->get($supplier->id)->balance_due);
    }

    public function test_create_and_update_supplier_actions_preserve_opening_balance_and_sync_balance(): void
    {
        $createAction = app(CreateSupplierAction::class);
        $dto = new CreateSupplierDto(
            name: 'Supplier Gamma',
            opening_balance: 2500.00,
        );

        $supplier = $createAction->run($dto);
        $this->assertEquals(2500.00, (float) $supplier->opening_balance);
        $this->assertEquals(2500.00, (float) $supplier->balance_due);

        // Add a PO
        PurchaseOrder::query()->create([
            'supplier_id' => $supplier->id,
            'po_number' => 'PO-G1',
            'order_date' => now(),
            'status' => 'received',
            'total_amount' => 4000.00,
            'paid_amount' => 0.00,
            'due_amount' => 4000.00,
            'payment_status' => 'due',
        ]);

        // Update supplier opening balance to 3,000
        $updateAction = app(UpdateSupplierAction::class);
        $updateDto = new UpdateSupplierDto(
            name: 'Supplier Gamma Updated',
            opening_balance: 3000.00,
        );

        $updated = $updateAction->run($supplier, $updateDto);
        $this->assertEquals(3000.00, (float) $updated->opening_balance);
        // Total due should now be: 3000 (opening) + 4000 (PO) = 7000.00
        $this->assertEquals(7000.00, (float) $updated->balance_due);
    }

    public function test_recording_purchase_payment_syncs_supplier_balance_due_accurately(): void
    {
        $mockAccountingRepo = $this->createMock(AccountingRepositoryInterface::class);
        $mockAccountingRepo->method('getWalletKpiData')->willReturn([
            'total_cash_balance' => 100000.00,
            'currency' => 'BDT',
        ]);
        $this->app->instance(AccountingRepositoryInterface::class, $mockAccountingRepo);

        $mockAccountingService = $this->createMock(PurchaseAccountingService::class);
        $this->app->instance(PurchaseAccountingService::class, $mockAccountingService);

        // Set store cash balance high enough
        Setting::query()->updateOrCreate(
            ['key' => 'store_cash_balance'],
            ['value' => '100000.00']
        );

        $supplier = Supplier::query()->create([
            'name' => 'Supplier Delta',
            'opening_balance' => 2000.00,
            'balance_due' => 2000.00,
        ]);

        $order = PurchaseOrder::query()->create([
            'supplier_id' => $supplier->id,
            'po_number' => 'PO-D1',
            'order_date' => now(),
            'status' => 'received',
            'total_amount' => 5000.00,
            'paid_amount' => 0.00,
            'due_amount' => 5000.00,
            'payment_status' => 'due',
        ]);

        DB::table('purchase_order_items')->insert([
            'purchase_order_id' => $order->id,
            'product_name' => 'Item 1',
            'quantity' => 1,
            'quantity_received' => 1,
            'unit_cost' => 5000.00,
            'subtotal' => 5000.00,
            'total' => 5000.00,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $supplier->syncBalanceDue();
        $this->assertEquals(7000.00, (float) $supplier->fresh()->balance_due);

        // Pay 3,000 towards the order
        $action = app(RecordPurchasePaymentAction::class);
        $paymentDto = new RecordPurchasePaymentDto(
            amount: 3000.00,
            payment_method: 'cash',
        );

        $action->run($order, $paymentDto);

        $order->refresh();
        $this->assertEquals(3000.00, (float) $order->paid_amount);
        $this->assertEquals(2000.00, (float) $order->due_amount);

        // Supplier total balance due should now be: 2000 (opening) + 2000 (remaining order due) = 4000.00
        // Notice it must NOT be 2000 * 2 or just 2000!
        $this->assertEquals(4000.00, (float) $supplier->fresh()->balance_due);
    }
}
