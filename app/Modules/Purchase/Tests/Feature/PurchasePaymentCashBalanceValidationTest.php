<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Tests\Feature;

use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Modules\Purchase\Actions\RecordPurchasePaymentAction;
use App\Modules\Purchase\Dtos\RecordPurchasePaymentDto;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Models\PurchaseOrderPayment;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Stancl\Tenancy\Events\TenantCreated;
use Stancl\Tenancy\Events\TenantDeleted;
use Tests\TestCase;

class PurchasePaymentCashBalanceValidationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['tenancy.bootstrappers' => []]);
        Event::forget(TenantCreated::class);
        Event::forget(TenantDeleted::class);

        $create = function (string $table, \Closure $callback) {
            if (! Schema::hasTable($table)) {
                Schema::create($table, $callback);
            }
        };

        $create('purchase_orders', function (Blueprint $t) {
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

        $create('purchase_order_items', function (Blueprint $t) {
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

        $create('purchase_order_payments', function (Blueprint $t) {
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

        $create('suppliers', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('name');
            $t->decimal('balance_due', 15, 2)->default(0);
            $t->timestamps();
        });

        $create('account_groups', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('name');
            $t->string('code')->nullable();
            $t->string('type');
            $t->unsignedBigInteger('parent_id')->nullable();
            $t->boolean('is_system')->default(false);
            $t->boolean('is_active')->default(true);
            $t->integer('sort_order')->default(0);
            $t->timestamps();
            $t->softDeletes();
        });

        $create('ledger_accounts', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->unsignedBigInteger('account_group_id')->nullable();
            $t->string('name');
            $t->string('code')->nullable();
            $t->string('type');
            $t->string('balance_type')->default('debit');
            $t->decimal('opening_balance', 15, 2)->default(0);
            $t->decimal('current_balance', 15, 2)->default(0);
            $t->boolean('is_system')->default(false);
            $t->boolean('is_active')->default(true);
            $t->boolean('is_control_account')->default(false);
            $t->boolean('is_tax_related')->default(false);
            $t->integer('sort_order')->default(0);
            $t->timestamps();
            $t->softDeletes();
        });

        $create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('key');
            $t->text('value')->nullable();
            $t->string('type')->default('string');
            $t->string('group')->default('general');
            $t->string('description')->nullable();
            $t->timestamps();
        });
    }

    public function test_cash_payment_throws_exception_when_cash_balance_is_insufficient(): void
    {
        $po = PurchaseOrder::create([
            'tenant_id' => 'test_tenant',
            'po_number' => 'PO-TEST-001',
            'status' => PurchaseOrder::STATUS_RECEIVED,
            'order_date' => now(),
            'subtotal' => 10000.00,
            'total_amount' => 10000.00,
            'paid_amount' => 0.00,
            'due_amount' => 10000.00,
        ]);

        DB::table('purchase_order_items')->insert([
            'tenant_id' => 'test_tenant',
            'purchase_order_id' => $po->id,
            'quantity' => 1,
            'unit_cost' => 10000.00,
            'subtotal' => 10000.00,
            'total' => 10000.00,
        ]);

        $mockAccountingRepo = $this->createMock(AccountingRepositoryInterface::class);
        $mockAccountingRepo->method('getWalletKpiData')->willReturn([
            'total_cash_balance' => 2000.00,
            'currency' => 'BDT',
        ]);
        $this->app->instance(AccountingRepositoryInterface::class, $mockAccountingRepo);

        $action = $this->app->make(RecordPurchasePaymentAction::class);
        $dto = new RecordPurchasePaymentDto(
            amount: 5000.00,
            payment_method: 'cash',
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Insufficient cash balance in Store Cash on Hand');

        $action->run($po, $dto);
    }

    public function test_cash_payment_succeeds_when_cash_balance_is_sufficient(): void
    {
        $po = PurchaseOrder::create([
            'tenant_id' => 'test_tenant',
            'po_number' => 'PO-TEST-002',
            'status' => PurchaseOrder::STATUS_RECEIVED,
            'order_date' => now(),
            'subtotal' => 5000.00,
            'total_amount' => 5000.00,
            'paid_amount' => 0.00,
            'due_amount' => 5000.00,
        ]);

        DB::table('purchase_order_items')->insert([
            'tenant_id' => 'test_tenant',
            'purchase_order_id' => $po->id,
            'quantity' => 1,
            'unit_cost' => 5000.00,
            'subtotal' => 5000.00,
            'total' => 5000.00,
        ]);

        $mockAccountingRepo = $this->createMock(AccountingRepositoryInterface::class);
        $mockAccountingRepo->method('getWalletKpiData')->willReturn([
            'total_cash_balance' => 8000.00,
            'currency' => 'BDT',
        ]);
        $this->app->instance(AccountingRepositoryInterface::class, $mockAccountingRepo);

        $action = $this->app->make(RecordPurchasePaymentAction::class);
        $dto = new RecordPurchasePaymentDto(
            amount: 5000.00,
            payment_method: 'cash',
        );

        $payment = $action->run($po, $dto);

        $this->assertInstanceOf(PurchaseOrderPayment::class, $payment);
        $this->assertEquals(5000.00, (float) $payment->amount);
        $this->assertEquals(5000.00, (float) $po->fresh()->paid_amount);
    }
}
