<?php

declare(strict_types=1);

namespace App\Modules\Crm\Tests\Unit;

use App\Modules\Crm\Models\Customer;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CustomerFinancialSummaryTest extends TestCase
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
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('warehouse_id')->default(1);
            $table->string('order_number')->unique();
            $table->date('order_date')->default(now());
            $table->string('order_type')->default('retail');
            $table->string('status')->default('completed');
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount_rate', 5, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('shipping_cost', 15, 2)->default(0);
            $table->decimal('loyalty_points_used', 15, 2)->default(0);
            $table->decimal('loyalty_points_earned', 15, 2)->default(0);
            $table->decimal('coupon_discount', 15, 2)->default(0);
            $table->string('coupon_code')->nullable();
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->decimal('due_amount', 15, 2)->default(0);
            $table->string('payment_status')->default('paid');
            $table->string('payment_method')->default('cash');
            $table->string('salesperson')->nullable();
            $table->text('notes')->nullable();
            $table->text('customer_notes')->nullable();
            $table->boolean('is_loyalty_eligible')->default(true);
            $table->string('created_by')->nullable();
            $table->string('manager_pin')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->text('void_reason')->nullable();
            $table->unsignedBigInteger('voided_by')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->unsignedBigInteger('suspended_by')->nullable();
            $table->unsignedBigInteger('coupon_id')->nullable();
            $table->unsignedBigInteger('salesperson_id')->nullable();
            $table->timestamp('ledger_posted_at')->nullable();
            $table->unsignedBigInteger('ledger_posted_by')->nullable();
            $table->unsignedBigInteger('return_sales_order_id')->nullable();
            $table->string('payment_type')->default('full');
            $table->unsignedBigInteger('emi_plan_id')->nullable();
            $table->unsignedBigInteger('emi_bank_id')->nullable();
            $table->decimal('down_payment', 15, 2)->default(0);
            $table->decimal('emi_monthly_amount', 15, 2)->nullable();
            $table->date('emi_next_due_date')->nullable();
            $table->decimal('emi_remaining_balance', 15, 2)->nullable();
            $table->decimal('round_off_amount', 15, 2)->default(0);
            $table->integer('version')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('payments', function ($table) {
            $table->id();
            $table->string('tenant_id')->nullable();
            $table->unsignedBigInteger('sales_order_id');
            $table->string('payment_number');
            $table->string('payment_method')->default('cash');
            $table->decimal('amount', 15, 2)->default(0);
            $table->string('status')->default('completed');
            $table->string('transaction_id')->nullable();
            $table->text('gateway_response')->nullable();
            $table->text('notes')->nullable();
            $table->string('reference_number')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->unsignedBigInteger('processed_by')->nullable();
            $table->unsignedBigInteger('bank_id')->nullable();
            $table->unsignedBigInteger('emi_installment_id')->nullable();
            $table->integer('version')->default(0);
            $table->timestamps();
        });
    }

    public function test_customer_financial_summary_calculation(): void
    {
        $customer = Customer::create([
            'name' => 'John Doe',
            'phone' => '01700000000',
            'due_balance' => 88.00,
            'store_credit_balance' => 0.00,
        ]);

        $order1 = SalesOrder::create([
            'customer_id' => $customer->id,
            'order_number' => 'ORD-001',
            'order_date' => now(),
            'status' => 'completed',
            'total_amount' => 1500.00,
            'paid_amount' => 1500.00,
            'due_amount' => 0.00,
            'payment_status' => 'paid',
        ]);

        Payment::create([
            'sales_order_id' => $order1->id,
            'payment_number' => 'PAY-001',
            'payment_method' => 'cash',
            'amount' => 1500.00,
            'status' => 'completed',
        ]);

        $order2 = SalesOrder::create([
            'customer_id' => $customer->id,
            'order_number' => 'ORD-002',
            'order_date' => now(),
            'status' => 'completed',
            'total_amount' => 84.00,
            'paid_amount' => 84.00,
            'due_amount' => 0.00,
            'payment_status' => 'paid',
        ]);

        Payment::create([
            'sales_order_id' => $order2->id,
            'payment_number' => 'PAY-002',
            'payment_method' => 'cash',
            'amount' => 84.00,
            'status' => 'completed',
        ]);

        $summary = $customer->getFinancialSummary();

        $this->assertEquals(1584.00, $summary['total_invoiced']);
        $this->assertEquals(2, $summary['total_orders']);
        $this->assertEquals(1584.00, $summary['total_inflow']);
        $this->assertEquals(88.00, $summary['total_due']);
        $this->assertEquals(1584.00, $summary['net_cash_flow']);
    }
}
