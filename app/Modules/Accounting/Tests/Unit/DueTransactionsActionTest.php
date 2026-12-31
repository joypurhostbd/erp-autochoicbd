<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Tests\Unit;

use App\Modules\Accounting\Actions\GetDueTransactionsAction;
use App\Modules\Accounting\Dtos\DueTransactionFilterDto;
use App\Modules\Crm\Models\Customer;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Sales\Models\SalesOrder;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DueTransactionsActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('customers', function ($table) {
            $table->id();
            $table->string('tenant_id')->nullable();
            $table->string('name');
            $table->string('business_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('gender')->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('zip_code')->nullable();
            $table->string('country')->nullable();
            $table->decimal('loyalty_points', 15, 2)->default(0);
            $table->string('loyalty_level')->default('bronze');
            $table->string('customer_group')->default('retail');
            $table->unsignedBigInteger('assigned_user_id')->nullable();
            $table->unsignedBigInteger('assigned_employee_id')->nullable();
            $table->decimal('store_credit_balance', 15, 2)->default(0);
            $table->decimal('due_balance', 15, 2)->default(0);
            $table->decimal('credit_limit', 15, 2)->nullable();
            $table->string('payment_terms')->nullable();
            $table->string('tax_id')->nullable();
            $table->decimal('total_spent', 15, 2)->default(0);
            $table->integer('total_orders')->default(0);
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('sales_orders', function ($table) {
            $table->id();
            $table->string('tenant_id')->nullable();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('warehouse_id')->default(1);
            $table->string('order_number')->nullable();
            $table->date('order_date')->default(now());
            $table->string('status')->default('completed');
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->decimal('due_amount', 15, 2)->default(0);
            $table->string('payment_status')->default('partial');
            $table->string('payment_method')->default('cash');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('purchase_orders', function ($table) {
            $table->id();
            $table->string('tenant_id')->nullable();
            $table->unsignedBigInteger('supplier_id')->nullable();
            $table->unsignedBigInteger('warehouse_id')->default(1);
            $table->string('po_number')->nullable();
            $table->date('order_date')->default(now());
            $table->string('status')->default('ordered');
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->decimal('due_amount', 15, 2)->default(0);
            $table->string('payment_status')->default('partial');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('customer_due_transactions', function ($table) {
            $table->id();
            $table->string('tenant_id')->nullable();
            $table->unsignedBigInteger('customer_id');
            $table->decimal('amount', 15, 2)->default(0);
            $table->string('type')->default('debit');
            $table->string('note')->nullable();
            $table->string('payment_method')->nullable();
            $table->unsignedBigInteger('payment_bank_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('payments', function ($table) {
            $table->id();
            $table->string('tenant_id')->nullable();
            $table->unsignedBigInteger('sales_order_id');
            $table->string('payment_number')->nullable();
            $table->string('payment_method')->default('cash');
            $table->decimal('amount', 15, 2)->default(0);
            $table->string('status')->default('completed');
            $table->string('transaction_id')->nullable();
            $table->string('reference_number')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('purchase_order_payments', function ($table) {
            $table->id();
            $table->string('tenant_id')->nullable();
            $table->unsignedBigInteger('purchase_order_id');
            $table->string('payment_number')->nullable();
            $table->string('payment_method')->default('cash');
            $table->decimal('amount', 15, 2)->default(0);
            $table->string('status')->default('completed');
            $table->string('transaction_id')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('warehouses', function ($table) {
            $table->id();
            $table->string('tenant_id')->nullable();
            $table->string('name')->default('Main Warehouse');
            $table->string('code')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('suppliers', function ($table) {
            $table->id();
            $table->string('tenant_id')->nullable();
            $table->string('name');
            $table->string('company_name')->nullable();
            $table->string('phone')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('users', function ($table) {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable();
            $table->timestamps();
        });

        Schema::create('employees', function ($table) {
            $table->id();
            $table->string('first_name');
            $table->string('last_name')->nullable();
            $table->timestamps();
        });

        Schema::create('settings', function ($table) {
            $table->id();
            $table->string('tenant_id')->nullable();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('type')->default('string');
            $table->string('group')->default('general');
            $table->string('description')->nullable();
            $table->timestamps();
        });
    }

    public function test_get_due_transactions_includes_customer_opening_and_direct_due(): void
    {
        // 1. Create customer with opening due
        $customerWithOpeningDue = Customer::create([
            'name' => 'Alice Customer',
            'phone' => '01711111111',
            'due_balance' => 5000.00,
        ]);

        // 2. Create customer with sales order due
        $customerWithOrderDue = Customer::create([
            'name' => 'Bob Customer',
            'phone' => '01722222222',
            'due_balance' => 0.00,
        ]);

        SalesOrder::create([
            'customer_id' => $customerWithOrderDue->id,
            'order_number' => 'SO-1001',
            'order_date' => now(),
            'status' => 'completed',
            'total_amount' => 3000.00,
            'paid_amount' => 1000.00,
            'due_amount' => 2000.00,
            'payment_status' => 'partial',
        ]);

        // 3. Create purchase order with due
        PurchaseOrder::create([
            'po_number' => 'PO-5001',
            'order_date' => now(),
            'status' => 'received',
            'total_amount' => 4000.00,
            'paid_amount' => 1500.00,
            'due_amount' => 2500.00,
            'payment_status' => 'partial',
        ]);

        $dto = new DueTransactionFilterDto(type: 'all');
        $action = new GetDueTransactionsAction;
        $result = $action->run($dto);

        $this->assertEquals(2000.00, $result['totalSalesDue']);
        $this->assertEquals(5000.00, $result['totalCustomerDirectDue']);
        $this->assertEquals(7000.00, $result['totalCustomerReceivables']);
        $this->assertEquals(2500.00, $result['totalPurchaseDue']);
        $this->assertEquals(4500.00, $result['summary']['net_due_position']); // 7000 - 2500
        $this->assertEquals(2, $result['summary']['unique_due_customers_count']);

        $this->assertCount(1, $result['customerDirectDue']);
        $this->assertEquals('Alice Customer', $result['customerDirectDue']->first()->name);
        $this->assertEquals(5000.00, (float) $result['customerDirectDue']->first()->due_balance);

        $this->assertArrayHasKey('notificationConfig', $result);
        $this->assertArrayHasKey('sms_enabled', $result['notificationConfig']);
        $this->assertArrayHasKey('email_enabled', $result['notificationConfig']);
        $this->assertArrayHasKey('whatsapp_enabled', $result['notificationConfig']);
    }

    public function test_customer_direct_due_filter_and_search(): void
    {
        Customer::create([
            'name' => 'Joypur Telecom',
            'business_name' => 'Joypur Enterprise',
            'phone' => '01899999999',
            'due_balance' => 12000.00,
        ]);

        Customer::create([
            'name' => 'Dhaka Traders',
            'phone' => '01988888888',
            'due_balance' => 4000.00,
        ]);

        $action = new GetDueTransactionsAction;

        // Search for Joypur
        $dtoSearch = new DueTransactionFilterDto(type: 'customer_direct', search: 'Joypur');
        $resultSearch = $action->run($dtoSearch);

        $this->assertCount(1, $resultSearch['customerDirectDue']);
        $this->assertEquals('Joypur Telecom', $resultSearch['customerDirectDue']->first()->name);
        $this->assertEquals(12000.00, $resultSearch['totalCustomerDirectDue']);
    }
}
