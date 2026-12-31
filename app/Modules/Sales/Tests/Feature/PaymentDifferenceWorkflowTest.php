<?php

declare(strict_types=1);

namespace App\Modules\Sales\Tests\Feature;

use App\Modules\Accounting\Models\AccountGroup;
use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\Accounting\Models\Voucher;
use App\Modules\Accounting\Models\VoucherEntry;
use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Models\CustomerAdjustmentPool;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\PaymentDifference;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesReturn;
use App\Modules\Sales\Models\SalesReturnRefund;
use App\Modules\Sales\Services\SalesAccountingService;
use App\Modules\Sales\Services\SalesReturnService;
use App\Modules\Sales\Services\SettlementService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PaymentDifferenceWorkflowTest extends TestCase
{
    protected string $testTenantId = 'test_pdiff_tenant';

    protected function setUp(): void
    {
        parent::setUp();

        config(['tenancy.bootstrappers' => []]);

        $this->setUpSchema();
    }

    protected function setUpSchema(): void
    {
        if (! Schema::hasTable('customers')) {
            Schema::create('customers', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->string('name');
                $table->string('phone')->nullable();
                $table->decimal('due_balance', 15, 2)->default(0);
                $table->decimal('store_credit_balance', 15, 2)->default(0);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('sales_orders')) {
            Schema::create('sales_orders', function (Blueprint $table) {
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
                $table->unsignedBigInteger('bank_id')->nullable();
                $table->string('status')->default('completed');
                $table->integer('version')->default(0);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('sales_order_items')) {
            Schema::create('sales_order_items', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('sales_order_id');
                $table->unsignedBigInteger('product_id')->nullable();
                $table->string('product_name')->default('Test Item');
                $table->decimal('quantity', 15, 2)->default(1);
                $table->decimal('unit_price', 15, 2)->default(0);
                $table->decimal('discount_amount', 15, 2)->default(0);
                $table->decimal('tax_amount', 15, 2)->default(0);
                $table->decimal('total_amount', 15, 2)->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('sales_return_refunds')) {
            Schema::create('sales_return_refunds', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('sales_return_id')->nullable();
                $table->string('payment_method')->default('cash');
                $table->decimal('amount', 15, 2)->default(0);
                $table->string('status')->default('completed');
                $table->timestamps();
            });
        }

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

        if (! Schema::hasTable('customer_adjustment_pools')) {
            Schema::create('customer_adjustment_pools', function (Blueprint $table) {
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
            Schema::create('payment_differences', function (Blueprint $table) {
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
    }

    public function test_under_payment_creates_adjustment_pool_and_audit_difference(): void
    {
        $customer = Customer::create([
            'tenant_id' => $this->testTenantId,
            'name' => 'MD Test Customer',
            'phone' => '01700000001',
        ]);

        $order = SalesOrder::create([
            'tenant_id' => $this->testTenantId,
            'customer_id' => $customer->id,
            'order_number' => 'SO-TEST-001',
            'total_amount' => 100.00,
            'paid_amount' => 0.00,
            'due_amount' => 100.00,
            'status' => 'completed',
        ]);

        $payment = Payment::create([
            'tenant_id' => $this->testTenantId,
            'sales_order_id' => $order->id,
            'payment_method' => 'cash',
            'amount' => 95.00,
            'status' => Payment::STATUS_COMPLETED,
        ]);

        $settlementService = app(SettlementService::class);
        $pool = $settlementService->recordUnderPayment($customer->id, $payment, 5.00);

        $this->assertEquals(5.00, (float) $pool->total_amount);
        $this->assertEquals(5.00, (float) $pool->available_amount);
        $this->assertEquals(0.00, (float) $pool->consumed_amount);
        $this->assertEquals(CustomerAdjustmentPool::STATUS_ACTIVE, $pool->status);

        $payment->refresh();
        $this->assertEquals(5.00, (float) $payment->settlement_adjustment);
        $this->assertEquals(Payment::SETTLEMENT_TYPE_UNDER_PAID, $payment->settlement_type);
        $this->assertEquals($pool->id, $payment->customer_adjustment_id);

        $diff = PaymentDifference::where('payment_id', $payment->id)->first();
        $this->assertNotNull($diff);
        $this->assertEquals(5.00, (float) $diff->amount);
        $this->assertEquals(PaymentDifference::STATUS_PENDING, $diff->status);
    }

    public function test_adjustment_pool_consumption_during_return(): void
    {
        $customer = Customer::create([
            'tenant_id' => $this->testTenantId,
            'name' => 'MD Return Customer',
            'phone' => '01700000002',
        ]);

        $pool = CustomerAdjustmentPool::create([
            'tenant_id' => $this->testTenantId,
            'customer_id' => $customer->id,
            'total_amount' => 10.00,
            'available_amount' => 10.00,
            'consumed_amount' => 0.00,
            'status' => CustomerAdjustmentPool::STATUS_ACTIVE,
        ]);

        $diff = PaymentDifference::create([
            'tenant_id' => $this->testTenantId,
            'customer_id' => $customer->id,
            'amount' => 10.00,
            'type' => PaymentDifference::TYPE_UNDER_PAID,
            'status' => PaymentDifference::STATUS_PENDING,
            'consumed_amount' => 0.00,
        ]);

        $settlementService = app(SettlementService::class);

        // 1. Partial consumption: Return of 4.00 consumes 4.00 from 10.00 pool
        $res1 = $settlementService->consumeAdjustment($customer->id, 4.00);
        $this->assertEquals(4.00, $res1['consumed']);
        $this->assertEquals(6.00, $res1['remaining_pool']);
        $this->assertEquals(CustomerAdjustmentPool::STATUS_ACTIVE, $res1['pool']->status);

        $diff->refresh();
        $this->assertEquals(4.00, (float) $diff->consumed_amount);
        $this->assertEquals(PaymentDifference::STATUS_PENDING, $diff->status);

        // 2. Full consumption: Remaining 6.00 consumed on next return of 100.00
        $res2 = $settlementService->consumeAdjustment($customer->id, 100.00);
        $this->assertEquals(6.00, $res2['consumed']);
        $this->assertEquals(0.00, $res2['remaining_pool']);
        $this->assertEquals(CustomerAdjustmentPool::STATUS_CONSUMED, $res2['pool']->status);

        $diff->refresh();
        $this->assertEquals(10.00, (float) $diff->consumed_amount);
        $this->assertEquals(PaymentDifference::STATUS_CONSUMED, $diff->status);
    }

    public function test_sales_order_calculate_totals_deducts_settlement_adjustment(): void
    {
        $customer = Customer::create([
            'tenant_id' => $this->testTenantId,
            'name' => 'Order Calc Customer',
        ]);

        $order = SalesOrder::create([
            'tenant_id' => $this->testTenantId,
            'customer_id' => $customer->id,
            'order_number' => 'SO-TEST-CALC',
            'subtotal' => 1000.00,
            'total_amount' => 1000.00,
            'paid_amount' => 995.00,
            'due_amount' => 1000.00,
            'status' => 'completed',
        ]);

        Payment::create([
            'tenant_id' => $this->testTenantId,
            'sales_order_id' => $order->id,
            'payment_method' => 'cash',
            'amount' => 995.00,
            'settlement_adjustment' => 5.00,
            'settlement_type' => Payment::SETTLEMENT_TYPE_UNDER_PAID,
            'status' => Payment::STATUS_COMPLETED,
        ]);

        $order->refresh();
        $order->calculateTotals();

        // 1000 total - 995 paid - 5 settlement_adjustment = 0 due
        $this->assertEquals(0.00, (float) $order->due_amount);
        $this->assertEquals('paid', $order->payment_status);
    }

    protected function createTestAccounts(): array
    {
        $assetGroup = AccountGroup::firstOrCreate(
            ['tenant_id' => $this->testTenantId, 'name' => 'Current Assets'],
            ['type' => 'asset']
        );
        $expenseGroup = AccountGroup::firstOrCreate(
            ['tenant_id' => $this->testTenantId, 'code' => 'OP_EXPENSE'],
            ['name' => 'Operating Expenses', 'type' => 'expense']
        );

        $cashAcct = LedgerAccount::firstOrCreate(
            ['tenant_id' => $this->testTenantId, 'code' => 'CASH001'],
            [
                'account_group_id' => $assetGroup->id,
                'name' => 'Cash Account',
                'type' => 'asset',
                'balance_type' => 'debit',
                'is_active' => true,
            ]
        );

        $recAcct = LedgerAccount::firstOrCreate(
            ['tenant_id' => $this->testTenantId, 'code' => 'REC001'],
            [
                'account_group_id' => $assetGroup->id,
                'name' => 'Accounts Receivable',
                'type' => 'asset',
                'balance_type' => 'debit',
                'is_active' => true,
                'is_control_account' => true,
            ]
        );

        $salesAcct = LedgerAccount::firstOrCreate(
            ['tenant_id' => $this->testTenantId, 'code' => 'SALES001'],
            [
                'account_group_id' => $assetGroup->id,
                'name' => 'Sales Revenue',
                'type' => 'income',
                'balance_type' => 'credit',
                'is_active' => true,
            ]
        );

        $cogsAcct = LedgerAccount::firstOrCreate(
            ['tenant_id' => $this->testTenantId, 'code' => 'COGS001'],
            [
                'account_group_id' => $expenseGroup->id,
                'name' => 'Cost of Goods Sold',
                'type' => 'expense',
                'balance_type' => 'debit',
                'is_active' => true,
            ]
        );

        $invAcct = LedgerAccount::firstOrCreate(
            ['tenant_id' => $this->testTenantId, 'code' => 'INV001'],
            [
                'account_group_id' => $assetGroup->id,
                'name' => 'Inventory',
                'type' => 'asset',
                'balance_type' => 'debit',
                'is_active' => true,
            ]
        );

        $pdiffAcct = LedgerAccount::firstOrCreate(
            ['tenant_id' => $this->testTenantId, 'code' => 'PDIFF001'],
            [
                'account_group_id' => $expenseGroup->id,
                'name' => 'Payment Difference Expense',
                'type' => 'expense',
                'balance_type' => 'debit',
                'is_active' => true,
            ]
        );

        return compact('cashAcct', 'recAcct', 'salesAcct', 'cogsAcct', 'invAcct', 'pdiffAcct');
    }

    public function test_accounting_voucher_is_balanced_for_settlement_adjustment(): void
    {
        $customer = Customer::create([
            'tenant_id' => $this->testTenantId,
            'name' => 'Voucher Balanced Customer',
        ]);

        $this->createTestAccounts();

        $accountingService = app(SalesAccountingService::class);
        $voucher = $accountingService->postCustomerDuePayment(
            $customer,
            55.00,
            'cash',
            null,
            'Test due settlement',
            5.00
        );

        $this->assertNotNull($voucher);
        $this->assertEquals(60.00, (float) $voucher->total_amount);

        $entries = VoucherEntry::where('voucher_id', $voucher->id)->get();
        $this->assertCount(3, $entries);

        $totalDebits = (float) $entries->where('entry_type', 'debit')->sum('amount');
        $totalCredits = (float) $entries->where('entry_type', 'credit')->sum('amount');

        // Debit Cash (55) + Debit PDIFF001 (5) = Credit AR (60)
        $this->assertEquals(60.00, $totalDebits);
        $this->assertEquals(60.00, $totalCredits);
        $this->assertEquals($totalDebits, $totalCredits);
    }

    public function test_post_return_journal_entries_creates_balanced_multi_legged_voucher(): void
    {
        $accounts = $this->createTestAccounts();
        $salesAcct = $accounts['salesAcct'];
        $cashAcct = $accounts['cashAcct'];
        $pdiffAcct = $accounts['pdiffAcct'];

        $salesReturn = new SalesReturn;
        $salesReturn->id = 99;
        $salesReturn->tenant_id = $this->testTenantId;
        $salesReturn->return_number = 'SR-TEST-001';

        $refund = new SalesReturnRefund;
        $refund->id = 101;
        $refund->tenant_id = $this->testTenantId;
        $refund->amount = 100.00;
        $refund->payment_method = 'cash';

        $returnService = app(SalesReturnService::class);
        $method = new \ReflectionMethod($returnService, 'postReturnJournalEntries');
        $method->setAccessible(true);
        $method->invoke($returnService, $salesReturn, $refund, null, 5.00);

        $voucher = Voucher::where('reference_number', 'SR-TEST-001')->first();
        $this->assertNotNull($voucher);
        $this->assertEquals(100.00, (float) $voucher->total_amount);

        $entries = VoucherEntry::where('voucher_id', $voucher->id)->get();
        // 1. Debit Sales: 100
        // 2. Credit PDIFF001: 5 (expense reversed)
        // 3. Credit Cash: 95 (actual payout)
        $this->assertCount(3, $entries);

        $debits = (float) $entries->where('entry_type', 'debit')->sum('amount');
        $credits = (float) $entries->where('entry_type', 'credit')->sum('amount');

        $this->assertEquals(100.00, $debits);
        $this->assertEquals(100.00, $credits);

        $pdiffEntry = $entries->where('ledger_account_id', $pdiffAcct->id)->first();
        $this->assertNotNull($pdiffEntry);
        $this->assertEquals('credit', $pdiffEntry->entry_type);
        $this->assertEquals(5.00, (float) $pdiffEntry->amount);

        $cashEntry = $entries->where('ledger_account_id', $cashAcct->id)->first();
        $this->assertNotNull($cashEntry);
        $this->assertEquals('credit', $cashEntry->entry_type);
        $this->assertEquals(95.00, (float) $cashEntry->amount);
    }
}
