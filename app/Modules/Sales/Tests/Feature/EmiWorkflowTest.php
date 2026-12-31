<?php

declare(strict_types=1);

namespace App\Modules\Sales\Tests\Feature;

use App\Modules\Accounting\Models\AccountGroup;
use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Models\CustomerDueTransaction;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Sales\Models\EmiInstallment;
use App\Modules\Sales\Models\EmiPlan;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Services\SalesAccountingService;
use App\Modules\Sales\Services\SalesOrderVoidService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Stancl\Tenancy\Events\TenantCreated;
use Stancl\Tenancy\Events\TenantDeleted;
use Tests\TestCase;

class EmiWorkflowTest extends TestCase
{
    protected string $testTenantId = 'test_emi_tenant';

    protected function setUp(): void
    {
        parent::setUp();

        config(['tenancy.bootstrappers' => []]);
        Event::forget(TenantCreated::class);
        Event::forget(TenantDeleted::class);

        $this->setUpSchema();
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }
        parent::tearDown();
    }

    protected function setUpSchema(): void
    {
        // Central tenants
        if (! Schema::connection('central')->hasTable('tenants')) {
            Schema::connection('central')->create('tenants', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->json('data')->nullable();
                $table->string('plan')->nullable();
                $table->boolean('is_active')->default(true);
                $table->boolean('is_suspended')->default(false);
                $table->timestamps();
            });
        }

        // Users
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

        // Customers
        if (! Schema::hasTable('customers')) {
            Schema::create('customers', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->string('name');
                $table->string('phone')->nullable();
                $table->decimal('due_balance', 15, 2)->default(0);
                $table->decimal('store_credit_balance', 15, 2)->default(0);
                $table->decimal('total_spent', 15, 2)->default(0);
                $table->integer('total_orders')->default(0);
                $table->string('loyalty_level')->nullable();
                $table->decimal('loyalty_points', 15, 2)->default(0);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        // Customer Due Transactions
        if (! Schema::hasTable('customer_due_transactions')) {
            Schema::create('customer_due_transactions', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('customer_id');
                $table->unsignedBigInteger('sales_order_id')->nullable();
                $table->decimal('amount', 15, 2);
                $table->string('type', 20);
                $table->string('reference')->nullable();
                $table->string('note')->nullable();
                $table->string('payment_method')->nullable();
                $table->unsignedBigInteger('payment_bank_id')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        // EMI Plans
        if (! Schema::hasTable('emi_plans')) {
            Schema::create('emi_plans', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->string('name');
                $table->integer('months');
                $table->decimal('interest_rate', 5, 2)->default(0.00);
                $table->decimal('down_payment_percentage', 5, 2)->default(0.00);
                $table->boolean('is_active')->default(true);
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }

        // Sales Orders
        if (! Schema::hasTable('sales_orders')) {
            Schema::create('sales_orders', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('customer_id')->nullable();
                $table->unsignedBigInteger('warehouse_id')->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('order_number')->unique();
                $table->dateTime('order_date')->nullable();
                $table->decimal('subtotal', 15, 2)->default(0);
                $table->decimal('discount_amount', 15, 2)->default(0);
                $table->decimal('tax_amount', 15, 2)->default(0);
                $table->decimal('total_amount', 15, 2)->default(0);
                $table->decimal('paid_amount', 15, 2)->default(0);
                $table->decimal('due_amount', 15, 2)->default(0);
                $table->string('payment_status')->default('pending');
                $table->string('payment_method')->nullable();
                $table->string('status')->default('completed');
                $table->unsignedBigInteger('emi_plan_id')->nullable();
                $table->decimal('down_payment', 12, 2)->default(0.00);
                $table->decimal('emi_interest_rate', 5, 2)->default(0.00);
                $table->decimal('emi_monthly_amount', 12, 2)->default(0.00);
                $table->decimal('emi_remaining_balance', 12, 2)->default(0.00);
                $table->date('emi_next_due_date')->nullable();
                $table->string('void_reason')->nullable();
                $table->timestamp('voided_at')->nullable();
                $table->unsignedBigInteger('voided_by')->nullable();
                $table->timestamp('ledger_posted_at')->nullable();
                $table->integer('version')->default(0);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        // Sales Order Items
        if (! Schema::hasTable('sales_order_items')) {
            Schema::create('sales_order_items', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('sales_order_id');
                $table->unsignedBigInteger('product_id')->nullable();
                $table->string('product_name')->default('Test Item');
                $table->decimal('quantity', 15, 2)->default(1);
                $table->decimal('unit_price', 15, 2)->default(0);
                $table->decimal('total_amount', 15, 2)->default(0);
                $table->timestamps();
            });
        }

        // EMI Installments
        if (! Schema::hasTable('emi_installments')) {
            Schema::create('emi_installments', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('sales_order_id');
                $table->unsignedBigInteger('customer_id');
                $table->integer('installment_number');
                $table->date('due_date');
                $table->decimal('amount', 12, 2);
                $table->decimal('paid_amount', 12, 2)->default(0.00);
                $table->decimal('late_fee', 12, 2)->default(0.00);
                $table->string('status', 20)->default('pending');
                $table->timestamp('paid_at')->nullable();
                $table->unsignedBigInteger('payment_id')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        // Payments
        if (! Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('sales_order_id')->nullable();
                $table->unsignedBigInteger('bank_id')->nullable();
                $table->unsignedBigInteger('emi_installment_id')->nullable();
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
                $table->json('gateway_response')->nullable();
                $table->dateTime('paid_at')->nullable();
                $table->unsignedBigInteger('processed_by')->nullable();
                $table->integer('version')->default(0);
                $table->timestamps();
            });
        }

        // Warehouses
        if (! Schema::hasTable('warehouses')) {
            Schema::create('warehouses', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->string('name');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        // Accounting Schema
        if (! Schema::hasTable('account_groups')) {
            Schema::create('account_groups', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->string('name');
                $table->string('code')->nullable();
                $table->string('type');
                $table->unsignedBigInteger('parent_id')->nullable();
                $table->boolean('is_system')->default(false);
                $table->boolean('is_active')->default(true);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('ledger_accounts')) {
            Schema::create('ledger_accounts', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('account_group_id')->nullable();
                $table->string('name');
                $table->string('code')->nullable();
                $table->string('type');
                $table->string('balance_type');
                $table->decimal('opening_balance', 15, 2)->default(0);
                $table->decimal('current_balance', 15, 2)->default(0);
                $table->boolean('is_system')->default(false);
                $table->boolean('is_active')->default(true);
                $table->boolean('is_control_account')->default(false);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('vouchers')) {
            Schema::create('vouchers', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->string('voucher_number')->unique();
                $table->string('voucher_type');
                $table->date('voucher_date');
                $table->string('reference_number')->nullable();
                $table->text('narration')->nullable();
                $table->decimal('total_amount', 15, 2);
                $table->string('payment_mode')->nullable();
                $table->unsignedBigInteger('bank_account_id')->nullable();
                $table->unsignedBigInteger('cash_account_id')->nullable();
                $table->string('status')->default('draft');
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->dateTime('approved_at')->nullable();
                $table->unsignedBigInteger('posted_by')->nullable();
                $table->dateTime('posted_at')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->string('attachment')->nullable();
                $table->text('notes')->nullable();
                $table->string('idempotency_token')->nullable();
                $table->unsignedBigInteger('reversal_of')->nullable();
                $table->unsignedBigInteger('reversed_by')->nullable();
                $table->dateTime('reversed_at')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('voucher_entries')) {
            Schema::create('voucher_entries', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('voucher_id');
                $table->unsignedBigInteger('ledger_account_id');
                $table->unsignedBigInteger('sub_ledger_id')->nullable();
                $table->string('entry_type');
                $table->decimal('amount', 15, 2);
                $table->string('narration')->nullable();
                $table->string('reference')->nullable();
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ledger_transactions')) {
            Schema::create('ledger_transactions', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('voucher_id');
                $table->unsignedBigInteger('voucher_entry_id');
                $table->unsignedBigInteger('ledger_account_id');
                $table->unsignedBigInteger('sub_ledger_id')->nullable();
                $table->dateTime('transaction_date');
                $table->string('entry_type');
                $table->decimal('amount', 15, 2);
                $table->decimal('balance_after', 15, 2)->default(0);
                $table->string('narration')->nullable();
                $table->string('reference')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('employee_commissions')) {
            Schema::create('employee_commissions', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('sales_order_id')->nullable();
                $table->string('type')->default('sale');
                $table->string('status')->default('pending');
                $table->decimal('amount', 15, 2)->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('product_warranties')) {
            Schema::create('product_warranties', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('sales_order_id')->nullable();
                $table->string('status')->default('active');
                $table->timestamps();
            });
        }
    }

    protected function setupLedgerAccounts(): void
    {
        $assetGroup = AccountGroup::create([
            'tenant_id' => $this->testTenantId,
            'name' => 'Current Assets',
            'code' => 'CA',
            'type' => 'asset',
        ]);

        $incomeGroup = AccountGroup::create([
            'tenant_id' => $this->testTenantId,
            'name' => 'Sales Revenue',
            'code' => 'REV',
            'type' => 'income',
        ]);

        $expenseGroup = AccountGroup::create([
            'tenant_id' => $this->testTenantId,
            'name' => 'Cost of Sales',
            'code' => 'COS',
            'type' => 'expense',
        ]);

        LedgerAccount::create([
            'tenant_id' => $this->testTenantId,
            'account_group_id' => $incomeGroup->id,
            'name' => 'Product Sales',
            'code' => 'SALES001',
            'type' => 'income',
            'balance_type' => 'credit',
            'is_system' => true,
            'is_active' => true,
        ]);

        LedgerAccount::create([
            'tenant_id' => $this->testTenantId,
            'account_group_id' => $expenseGroup->id,
            'name' => 'Cost of Goods Sold',
            'code' => 'COGS001',
            'type' => 'expense',
            'balance_type' => 'debit',
            'is_system' => true,
            'is_active' => true,
        ]);

        LedgerAccount::create([
            'tenant_id' => $this->testTenantId,
            'account_group_id' => $assetGroup->id,
            'name' => 'Finished Goods Inventory',
            'code' => 'INV001',
            'type' => 'asset',
            'balance_type' => 'debit',
            'is_system' => true,
            'is_active' => true,
        ]);

        LedgerAccount::create([
            'tenant_id' => $this->testTenantId,
            'account_group_id' => $assetGroup->id,
            'name' => 'Main Cash',
            'code' => LedgerAccount::CODE_PRIMARY_CASH,
            'type' => 'asset',
            'balance_type' => 'debit',
            'is_system' => true,
            'is_active' => true,
        ]);

        LedgerAccount::create([
            'tenant_id' => $this->testTenantId,
            'account_group_id' => $assetGroup->id,
            'name' => 'Accounts Receivable',
            'code' => LedgerAccount::CODE_RECEIVABLE,
            'type' => 'asset',
            'balance_type' => 'debit',
            'is_system' => true,
            'is_active' => true,
        ]);
    }

    public function test_emi_plan_calculations_and_installment_generation_with_interest(): void
    {
        $plan = EmiPlan::create([
            'tenant_id' => $this->testTenantId,
            'name' => 'Standard 6-Month Plan',
            'months' => 6,
            'interest_rate' => 10.00,
            'down_payment_percentage' => 20.00,
            'is_active' => true,
        ]);

        $customer = Customer::create([
            'tenant_id' => $this->testTenantId,
            'name' => 'Rahim Chowdhury',
            'phone' => '01711223344',
        ]);

        // Total 12,000 | Down payment 2,000 | Principal = 10,000 | 10% Interest = 1,000 | Total Repayable = 11,000
        $order = SalesOrder::create([
            'tenant_id' => $this->testTenantId,
            'customer_id' => $customer->id,
            'order_number' => 'SO-EMI-001',
            'total_amount' => 12000.00,
            'paid_amount' => 2000.00,
            'due_amount' => 10000.00,
            'emi_plan_id' => $plan->id,
            'down_payment' => 2000.00,
            'emi_interest_rate' => 10.00,
            'status' => 'completed',
        ]);

        $order->createEmiInstallments();
        $order->refresh();

        $installments = $order->emiInstallments()->get();
        $this->assertCount(6, $installments);

        $expectedMonthly = $plan->monthlyAmount(10000.00);
        $expectedTotal = round($expectedMonthly * 6, 2);

        // Sum of installments must equal total repayable (prevents the zero-interest truncation bug)
        $sumOfInstallments = (float) $installments->sum('amount');
        $this->assertEquals($expectedTotal, $sumOfInstallments);

        // Verify remaining balance matches total repayable
        $this->assertEquals($expectedTotal, (float) $order->emi_remaining_balance);
        $this->assertNotNull($order->emi_next_due_date);

        // Verify every installment is initialized with paid_amount = 0.00 and status = pending
        foreach ($installments as $inst) {
            $this->assertEquals(0.00, (float) $inst->paid_amount);
            $this->assertEquals('pending', $inst->status);
            $this->assertFalse($inst->isFullyPaid());
            $this->assertEquals((float) $inst->amount, $inst->remainingAmount());
        }
    }

    public function test_zero_interest_emi_plan_generates_exact_principal_installments(): void
    {
        $plan = EmiPlan::create([
            'tenant_id' => $this->testTenantId,
            'name' => 'Zero Interest 12-Month',
            'months' => 12,
            'interest_rate' => 0.00,
            'down_payment_percentage' => 0.00,
            'is_active' => true,
        ]);

        $customer = Customer::create([
            'tenant_id' => $this->testTenantId,
            'name' => 'Karim Hasan',
            'phone' => '01811223344',
        ]);

        $order = SalesOrder::create([
            'tenant_id' => $this->testTenantId,
            'customer_id' => $customer->id,
            'order_number' => 'SO-EMI-002',
            'total_amount' => 12000.00,
            'paid_amount' => 0.00,
            'due_amount' => 12000.00,
            'emi_plan_id' => $plan->id,
            'down_payment' => 0.00,
            'emi_interest_rate' => 0.00,
            'status' => 'completed',
        ]);

        $order->createEmiInstallments();
        $order->refresh();

        $installments = $order->emiInstallments()->get();
        $this->assertCount(12, $installments);
        $this->assertEquals(12000.00, (float) $installments->sum('amount'));
        $this->assertEquals(1000.00, (float) $installments->first()->amount);
    }

    public function test_partial_installment_payment_updates_installment_and_order_balances(): void
    {
        $plan = EmiPlan::create([
            'tenant_id' => $this->testTenantId,
            'name' => '3 Month Plan',
            'months' => 3,
            'interest_rate' => 0.00,
            'is_active' => true,
        ]);

        $customer = Customer::create([
            'tenant_id' => $this->testTenantId,
            'name' => 'Ayesha Siddiqua',
            'phone' => '01911223344',
        ]);

        $order = SalesOrder::create([
            'tenant_id' => $this->testTenantId,
            'customer_id' => $customer->id,
            'order_number' => 'SO-EMI-003',
            'total_amount' => 3000.00,
            'paid_amount' => 0.00,
            'due_amount' => 3000.00,
            'emi_plan_id' => $plan->id,
            'status' => 'completed',
        ]);

        $order->createEmiInstallments();
        $order->refresh();

        $installment = $order->emiInstallments()->first();
        $this->assertEquals(1000.00, (float) $installment->amount);

        // Pay partial 400.00 out of 1000.00
        $payAmount = 400.00;
        $installment->paid_amount = (float) $installment->paid_amount + $payAmount;
        $installment->status = EmiInstallment::STATUS_PARTIALLY_PAID;
        $installment->save();

        $order->paid_amount = (float) $order->paid_amount + $payAmount;
        $order->emi_remaining_balance = max(0, (float) $order->emi_remaining_balance - $payAmount);
        $order->save();

        $installment->refresh();
        $order->refresh();

        $this->assertEquals(400.00, (float) $installment->paid_amount);
        $this->assertEquals(600.00, $installment->remainingAmount());
        $this->assertEquals(EmiInstallment::STATUS_PARTIALLY_PAID, $installment->status);
        $this->assertFalse($installment->isFullyPaid());

        $this->assertEquals(400.00, (float) $order->paid_amount);
        $this->assertEquals(2600.00, (float) $order->emi_remaining_balance);
    }

    public function test_full_installment_payment_posts_balanced_double_entry_gl_voucher(): void
    {
        $this->setupLedgerAccounts();

        $plan = EmiPlan::create([
            'tenant_id' => $this->testTenantId,
            'name' => 'Single Month Test',
            'months' => 1,
            'interest_rate' => 0.00,
            'is_active' => true,
        ]);

        $customer = Customer::create([
            'tenant_id' => $this->testTenantId,
            'name' => 'Tariq Islam',
            'phone' => '01511223344',
        ]);

        $order = SalesOrder::create([
            'tenant_id' => $this->testTenantId,
            'customer_id' => $customer->id,
            'order_number' => 'SO-EMI-004',
            'total_amount' => 5000.00,
            'paid_amount' => 0.00,
            'due_amount' => 5000.00,
            'emi_plan_id' => $plan->id,
            'status' => 'completed',
        ]);

        $order->createEmiInstallments();
        $installment = $order->emiInstallments()->first();

        // Record a Payment of 5000.00
        $payment = Payment::create([
            'tenant_id' => $this->testTenantId,
            'sales_order_id' => $order->id,
            'emi_installment_id' => $installment->id,
            'payment_method' => 'cash',
            'amount' => 5000.00,
            'status' => 'completed',
            'paid_at' => now(),
        ]);

        $installment->paid_amount = 5000.00;
        $installment->status = EmiInstallment::STATUS_PAID;
        $installment->paid_at = now();
        $installment->payment_id = $payment->id;
        $installment->save();

        // Post accounting
        $accountingService = app(SalesAccountingService::class);
        $voucher = $accountingService->postEmiInstallmentPayment($installment, $payment);

        $this->assertNotNull($voucher);
        $this->assertEquals('receipt', $voucher->voucher_type);
        $this->assertEquals(5000.00, (float) $voucher->total_amount);

        // Verify balanced double-entry: Debit Cash, Credit AR
        $entries = $voucher->entries;
        $this->assertCount(2, $entries);
        $debitTotal = (float) $entries->where('entry_type', 'debit')->sum('amount');
        $creditTotal = (float) $entries->where('entry_type', 'credit')->sum('amount');
        $this->assertEquals(5000.00, $debitTotal);
        $this->assertEquals(5000.00, $creditTotal);
        $this->assertEquals($debitTotal, $creditTotal);

        // Verify CustomerDueTransaction created (stored as negative for payments)
        $dueTx = CustomerDueTransaction::where('customer_id', $customer->id)->first();
        $this->assertNotNull($dueTx);
        $this->assertEquals(-5000.00, (float) $dueTx->amount);
        $this->assertEquals('payment', $dueTx->type);
    }

    public function test_voiding_sales_order_cancels_future_and_pending_installments(): void
    {
        $plan = EmiPlan::create([
            'tenant_id' => $this->testTenantId,
            'name' => '6 Month Void Test',
            'months' => 6,
            'interest_rate' => 0.00,
            'is_active' => true,
        ]);

        $customer = Customer::create([
            'tenant_id' => $this->testTenantId,
            'name' => 'Void Target Customer',
            'phone' => '01611223344',
        ]);

        $warehouse = Warehouse::create([
            'tenant_id' => $this->testTenantId,
            'name' => 'Main Warehouse',
            'is_active' => true,
        ]);

        $order = SalesOrder::create([
            'tenant_id' => $this->testTenantId,
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'order_number' => 'SO-EMI-VOID-001',
            'total_amount' => 6000.00,
            'paid_amount' => 0.00,
            'due_amount' => 6000.00,
            'emi_plan_id' => $plan->id,
            'status' => 'completed',
        ]);

        $order->createEmiInstallments();
        $order->refresh();

        $this->assertCount(6, $order->emiInstallments);

        // Void the order
        $voidService = app(SalesOrderVoidService::class);
        $voidService->void($order, 'Customer cancelled agreement');

        $order->refresh();
        $this->assertEquals('voided', $order->status);
        $this->assertEquals(0.00, (float) $order->emi_remaining_balance);
        $this->assertNull($order->emi_next_due_date);

        // All installments must be cancelled
        $cancelledCount = $order->emiInstallments()->where('status', EmiInstallment::STATUS_CANCELLED)->count();
        $this->assertEquals(6, $cancelledCount);
    }

    public function test_overdue_installment_detection_and_scope_active_due(): void
    {
        $plan = EmiPlan::create([
            'tenant_id' => $this->testTenantId,
            'name' => 'Overdue Test Plan',
            'months' => 3,
            'interest_rate' => 0.00,
            'is_active' => true,
        ]);

        $customer = Customer::create([
            'tenant_id' => $this->testTenantId,
            'name' => 'Overdue Target Customer',
            'phone' => '01311223344',
        ]);

        $order = SalesOrder::create([
            'tenant_id' => $this->testTenantId,
            'customer_id' => $customer->id,
            'order_number' => 'SO-EMI-DUE-001',
            'total_amount' => 3000.00,
            'paid_amount' => 0.00,
            'due_amount' => 3000.00,
            'emi_plan_id' => $plan->id,
            'status' => 'completed',
        ]);

        $order->createEmiInstallments();
        $installments = $order->emiInstallments()->get();

        // Simulate installment #1 overdue 5 days ago
        $inst1 = $installments[0];
        $inst1->due_date = now()->subDays(5)->format('Y-m-d');
        $inst1->save();

        $this->assertTrue($inst1->isOverdue());

        // Installment #2 paid
        $inst2 = $installments[1];
        $inst2->status = EmiInstallment::STATUS_PAID;
        $inst2->paid_amount = 1000.00;
        $inst2->save();

        // Installment #3 cancelled
        $inst3 = $installments[2];
        $inst3->status = EmiInstallment::STATUS_CANCELLED;
        $inst3->save();

        // scopeActiveDue should only return inst1
        $activeDue = EmiInstallment::query()->activeDue()->get();
        $this->assertCount(1, $activeDue);
        $this->assertEquals($inst1->id, $activeDue->first()->id);
    }
}
