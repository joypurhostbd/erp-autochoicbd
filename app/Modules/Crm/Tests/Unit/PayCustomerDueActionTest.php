<?php

declare(strict_types=1);

namespace App\Modules\Crm\Tests\Unit;

use App\Modules\Crm\Actions\PayCustomerDueAction;
use App\Modules\Crm\Dtos\PayCustomerDueDto;
use App\Modules\Crm\Models\Customer;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesReturn;
use App\Modules\Sales\Models\SalesReturnRefund;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PayCustomerDueActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('customer_communication_logs');
        Schema::dropIfExists('payment_differences');
        Schema::dropIfExists('customer_adjustment_pools');
        Schema::dropIfExists('sales_return_refunds');
        Schema::dropIfExists('sales_returns');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('sales_order_items');
        Schema::dropIfExists('sales_orders');
        Schema::dropIfExists('customer_due_transactions');
        Schema::dropIfExists('customers');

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

        Schema::create('customer_due_transactions', function ($table) {
            $table->id();
            $table->string('tenant_id')->nullable();
            $table->unsignedBigInteger('customer_id');
            $table->decimal('amount', 15, 2);
            $table->string('type')->default('payment');
            $table->string('payment_method')->nullable();
            $table->unsignedBigInteger('payment_bank_id')->nullable();
            $table->text('note')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('sales_orders', function ($table) {
            $table->id();
            $table->string('tenant_id')->nullable();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->string('order_number')->unique();
            $table->dateTime('order_date')->nullable();
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('coupon_discount', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('round_off_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->decimal('due_amount', 15, 2)->default(0);
            $table->string('payment_status')->default('pending');
            $table->string('payment_method')->nullable();
            $table->string('status')->default('completed');
            $table->integer('version')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('sales_order_items', function ($table) {
            $table->id();
            $table->string('tenant_id')->nullable();
            $table->unsignedBigInteger('sales_order_id');
            $table->unsignedBigInteger('product_id')->nullable();
            $table->string('product_name')->default('Test Item');
            $table->decimal('quantity', 15, 2)->default(1);
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('payments', function ($table) {
            $table->id();
            $table->string('tenant_id')->nullable();
            $table->unsignedBigInteger('sales_order_id')->nullable();
            $table->unsignedBigInteger('bank_id')->nullable();
            $table->string('payment_number')->nullable();
            $table->string('payment_method');
            $table->decimal('amount', 18, 2);
            $table->decimal('settlement_adjustment', 18, 2)->default(0.00);
            $table->string('settlement_type', 20)->nullable();
            $table->unsignedBigInteger('customer_adjustment_id')->nullable();
            $table->string('status')->default('completed');
            $table->string('transaction_id')->nullable();
            $table->string('reference_number')->nullable();
            $table->text('notes')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->unsignedBigInteger('processed_by')->nullable();
            $table->integer('version')->default(0);
            $table->timestamps();
        });

        if (! Schema::hasTable('customer_adjustment_pools')) {
            Schema::create('customer_adjustment_pools', function ($table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('customer_id');
                $table->decimal('total_amount', 18, 2)->default(0.00);
                $table->decimal('consumed_amount', 18, 2)->default(0.00);
                $table->decimal('available_amount', 18, 2)->default(0.00);
                $table->string('status', 20)->default('active');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('payment_differences')) {
            Schema::create('payment_differences', function ($table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('payment_id')->nullable();
                $table->unsignedBigInteger('customer_id');
                $table->decimal('amount', 18, 2);
                $table->string('type', 20)->default('under_paid');
                $table->unsignedBigInteger('invoice_id')->nullable();
                $table->unsignedBigInteger('ledger_account_id')->nullable();
                $table->string('status', 20)->default('pending');
                $table->decimal('consumed_amount', 18, 2)->default(0.00);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('sales_returns')) {
            Schema::create('sales_returns', function ($table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->string('return_number', 64)->nullable();
                $table->unsignedBigInteger('sales_order_id');
                $table->unsignedBigInteger('customer_id')->nullable();
                $table->unsignedBigInteger('warehouse_id')->nullable();
                $table->string('status', 32)->default('completed');
                $table->string('return_mode', 32)->default('adjust_due');
                $table->decimal('net_return_amount', 15, 2)->default(0);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('sales_return_refunds')) {
            Schema::create('sales_return_refunds', function ($table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('sales_return_id');
                $table->string('payment_method', 32)->default('adjust_due');
                $table->decimal('amount', 15, 2)->default(0);
                $table->string('status', 32)->default('completed');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('customer_communication_logs')) {
            Schema::create('customer_communication_logs', function ($table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('customer_id');
                $table->string('channel', 32);
                $table->string('subject', 500)->nullable();
                $table->text('body')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->string('status', 32)->default('sent');
                $table->string('recipient', 255)->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function test_it_records_customer_due_payment(): void
    {
        $customer = Customer::create([
            'name' => 'Kibria',
            'phone' => '01869588647',
            'due_balance' => 100.00,
        ]);

        $dto = PayCustomerDueDto::fromArray([
            'amount' => 50.00,
            'payment_method' => 'cash',
            'due_type' => 'opening_due',
            'note' => 'Partial opening due payment',
        ]);

        $action = app(PayCustomerDueAction::class);
        $updatedCustomer = $action->run($customer, $dto);

        $this->assertEquals(50.00, (float) $updatedCustomer->due_balance);
        $this->assertDatabaseHas('customer_due_transactions', [
            'customer_id' => $customer->id,
            'amount' => '50.00',
            'type' => 'payment',
            'payment_method' => 'cash',
        ]);
    }

    public function test_it_settles_invoice_due_with_payment_difference(): void
    {
        $customer = Customer::create([
            'name' => 'John Doe',
            'phone' => '01711111111',
            'due_balance' => 0.00,
        ]);

        $order = SalesOrder::create([
            'customer_id' => $customer->id,
            'order_number' => 'SO-UNIT-001',
            'total_amount' => 500.00,
            'paid_amount' => 0.00,
            'due_amount' => 500.00,
            'status' => 'completed',
            'payment_status' => 'pending',
        ]);

        $dto = PayCustomerDueDto::fromArray([
            'amount' => 480.00,
            'payment_method' => 'cash',
            'due_type' => 'invoice_due',
            'settlement_adjustment' => 20.00,
            'note' => 'Paid with 20 BDT difference',
        ]);

        $action = app(PayCustomerDueAction::class);
        $updatedCustomer = $action->run($customer, $dto);

        $order->refresh();
        $this->assertEquals(0.00, (float) $order->due_amount);
        $this->assertEquals('paid', $order->payment_status);

        $this->assertDatabaseHas('payments', [
            'sales_order_id' => $order->id,
            'amount' => '480.00',
            'settlement_adjustment' => '20.00',
            'settlement_type' => 'under_paid',
        ]);

        $this->assertDatabaseHas('customer_adjustment_pools', [
            'customer_id' => $customer->id,
            'total_amount' => '20.00',
            'available_amount' => '20.00',
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('payment_differences', [
            'customer_id' => $customer->id,
            'amount' => '20.00',
            'type' => 'under_paid',
            'status' => 'pending',
        ]);

        $receipt = $action->getLastReceipt();
        $this->assertNotNull($receipt);
        $this->assertEquals(20.00, (float) ($receipt['settlement_adjustment'] ?? 0));
    }

    public function test_it_settles_invoice_due_with_mixed_payments_and_payment_difference(): void
    {
        $customer = Customer::create([
            'name' => 'Jane Mixed',
            'phone' => '01722222222',
            'due_balance' => 0.00,
        ]);

        $order = SalesOrder::create([
            'customer_id' => $customer->id,
            'order_number' => 'SO-UNIT-002',
            'total_amount' => 1000.00,
            'paid_amount' => 0.00,
            'due_amount' => 1000.00,
            'status' => 'completed',
            'payment_status' => 'pending',
        ]);

        $dto = PayCustomerDueDto::fromArray([
            'amount' => 950.00,
            'payment_method' => 'mixed',
            'due_type' => 'invoice_due',
            'settlement_adjustment' => 50.00,
            'payments' => [
                ['method' => 'cash', 'amount' => 500.00],
                ['method' => 'bkash', 'amount' => 450.00],
            ],
            'note' => 'Mixed payment with 50 difference',
        ]);

        $action = app(PayCustomerDueAction::class);
        $updatedCustomer = $action->run($customer, $dto);

        $order->refresh();
        $this->assertEquals(0.00, (float) $order->due_amount);
        $this->assertEquals('paid', $order->payment_status);

        $this->assertDatabaseHas('customer_adjustment_pools', [
            'customer_id' => $customer->id,
            'total_amount' => '50.00',
            'available_amount' => '50.00',
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('payment_differences', [
            'customer_id' => $customer->id,
            'amount' => '50.00',
            'type' => 'under_paid',
            'status' => 'pending',
        ]);

        $receipt = $action->getLastReceipt();
        $this->assertNotNull($receipt);
        $this->assertEquals(50.00, (float) ($receipt['settlement_adjustment'] ?? 0));
    }

    public function test_it_preserves_sales_return_due_adjustments_during_subsequent_due_payment(): void
    {
        $customer = Customer::create([
            'name' => 'Aowlad Vai',
            'phone' => '01735705026',
            'due_balance' => 0.00,
        ]);

        $order = SalesOrder::create([
            'customer_id' => $customer->id,
            'order_number' => 'SO-RET-REGRESS-001',
            'total_amount' => 17020.00,
            'paid_amount' => 0.00,
            'due_amount' => 11520.00, // Adjusted down by 5500 from return
            'status' => 'completed',
            'payment_status' => 'pending',
        ]);

        // Create Sales Return record linked to Order
        $salesReturn = SalesReturn::create([
            'sales_order_id' => $order->id,
            'customer_id' => $customer->id,
            'return_number' => 'SR-TEST-001',
            'status' => 'completed',
            'return_mode' => 'adjust_due',
            'net_return_amount' => 5500.00,
        ]);

        // Create completed adjust_due refund record
        SalesReturnRefund::create([
            'sales_return_id' => $salesReturn->id,
            'payment_method' => 'adjust_due',
            'amount' => 5500.00,
            'status' => 'completed',
        ]);

        // Subsequent partial due collection: customer pays 3000
        $dto = PayCustomerDueDto::fromArray([
            'amount' => 3000.00,
            'payment_method' => 'cash',
            'due_type' => 'invoice_due',
            'note' => 'Partial invoice due payment',
        ]);

        $action = app(PayCustomerDueAction::class);
        $action->run($customer, $dto);

        $order->refresh();

        // Total 17020 - Return 5500 - Paid 3000 = 8520
        $this->assertEquals(3000.00, (float) $order->paid_amount);
        $this->assertEquals(8520.00, (float) $order->due_amount);
        $this->assertEquals('partial', $order->payment_status);
    }
}
