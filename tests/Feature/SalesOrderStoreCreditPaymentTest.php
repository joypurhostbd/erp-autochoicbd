<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Modules\Accounting\Models\AccountGroup;
use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\Accounting\Models\Voucher;
use App\Modules\Accounting\Models\VoucherEntry;
use App\Modules\Crm\Models\Customer;
use App\Modules\Sales\Actions\ProcessSalesPaymentAction;
use App\Modules\Sales\Dtos\ProcessSalesPaymentDto;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderItem;
use App\Modules\Sales\Models\StoreCreditTransaction;
use App\Modules\Sales\Services\SalesAccountingService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SalesOrderStoreCreditPaymentTest extends TestCase
{
    protected string $testTenantId = 'test_so_sc_tenant';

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
                $table->string('email')->nullable();
                $table->decimal('due_balance', 15, 2)->default(0);
                $table->decimal('store_credit_balance', 15, 2)->default(0);
                $table->decimal('total_spent', 15, 2)->default(0);
                $table->integer('total_orders')->default(0);
                $table->boolean('is_active')->default(true);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('sales_orders')) {
            Schema::create('sales_orders', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('customer_id')->nullable();
                $table->unsignedBigInteger('warehouse_id')->nullable();
                $table->string('order_number')->unique();
                $table->dateTime('order_date')->nullable();
                $table->decimal('subtotal', 15, 2)->default(0);
                $table->decimal('round_off_amount', 15, 2)->default(0);
                $table->decimal('total_amount', 15, 2)->default(0);
                $table->decimal('paid_amount', 15, 2)->default(0);
                $table->decimal('due_amount', 15, 2)->default(0);
                $table->string('payment_status')->default('pending');
                $table->string('payment_method')->nullable();
                $table->unsignedBigInteger('bank_id')->nullable();
                $table->string('status')->default('completed');
                $table->string('fulfillment_status')->default('unfulfilled');
                $table->integer('version')->default(0);
                $table->dateTime('ledger_posted_at')->nullable();
                $table->unsignedBigInteger('ledger_posted_by')->nullable();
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
                $table->decimal('subtotal', 15, 2)->default(0);
                $table->decimal('discount_amount', 15, 2)->default(0);
                $table->decimal('tax_amount', 15, 2)->default(0);
                $table->decimal('total_amount', 15, 2)->default(0);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('sales_order_id')->nullable();
                $table->unsignedBigInteger('bank_id')->nullable();
                $table->unsignedBigInteger('cash_register_session_id')->nullable();
                $table->string('payment_number')->nullable();
                $table->string('payment_method')->default('cash');
                $table->decimal('amount', 15, 2)->default(0);
                $table->decimal('settlement_adjustment', 15, 2)->default(0);
                $table->string('settlement_type')->nullable();
                $table->string('status')->default('completed');
                $table->string('transaction_id')->nullable();
                $table->string('reference_number')->nullable();
                $table->text('notes')->nullable();
                $table->dateTime('paid_at')->nullable();
                $table->unsignedBigInteger('processed_by')->nullable();
                $table->integer('version')->default(1);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('account_groups')) {
            Schema::create('account_groups', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->string('code')->nullable();
                $table->string('name');
                $table->string('type');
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
                $table->string('code')->nullable();
                $table->string('name');
                $table->string('type');
                $table->string('balance_type')->default('debit');
                $table->decimal('opening_balance', 15, 2)->default(0);
                $table->decimal('current_balance', 15, 2)->default(0);
                $table->boolean('is_active')->default(true);
                $table->boolean('is_system')->default(false);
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
                $table->decimal('total_amount', 15, 2)->default(0);
                $table->string('status')->default('draft');
                $table->dateTime('posted_at')->nullable();
                $table->unsignedBigInteger('posted_by')->nullable();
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
                $table->text('narration')->nullable();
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
                $table->decimal('amount', 15, 2)->default(0);
                $table->decimal('balance_after', 15, 2)->default(0);
                $table->text('narration')->nullable();
                $table->string('reference')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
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

        if (! Schema::hasTable('customer_store_credit_transactions')) {
            Schema::create('customer_store_credit_transactions', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('customer_id');
                $table->string('type');
                $table->decimal('amount', 15, 2);
                $table->decimal('balance_before', 15, 2);
                $table->decimal('balance_after', 15, 2);
                $table->string('reference_type')->nullable();
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->string('source_type')->nullable();
                $table->unsignedBigInteger('source_id')->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('customer_due_transactions')) {
            Schema::create('customer_due_transactions', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable();
                $table->unsignedBigInteger('customer_id');
                $table->unsignedBigInteger('cash_register_session_id')->nullable();
                $table->decimal('amount', 15, 2);
                $table->string('type');
                $table->string('payment_method')->nullable();
                $table->unsignedBigInteger('payment_bank_id')->nullable();
                $table->text('note')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }
    }

    protected function createTestAccounts(): array
    {
        $assetGroup = AccountGroup::firstOrCreate(
            ['tenant_id' => $this->testTenantId, 'code' => 'CA'],
            ['name' => 'Current Assets', 'type' => 'asset', 'is_system' => true, 'is_active' => true]
        );

        $liabilityGroup = AccountGroup::firstOrCreate(
            ['tenant_id' => $this->testTenantId, 'code' => 'CL'],
            ['name' => 'Current Liabilities', 'type' => 'liability', 'is_system' => true, 'is_active' => true]
        );

        $revenueGroup = AccountGroup::firstOrCreate(
            ['tenant_id' => $this->testTenantId, 'code' => 'REV'],
            ['name' => 'Sales Revenue', 'type' => 'income', 'is_system' => true, 'is_active' => true]
        );

        $cogsGroup = AccountGroup::firstOrCreate(
            ['tenant_id' => $this->testTenantId, 'code' => 'COGS'],
            ['name' => 'Cost of Goods Sold', 'type' => 'expense', 'is_system' => true, 'is_active' => true]
        );

        $cashAcct = LedgerAccount::firstOrCreate(
            ['tenant_id' => $this->testTenantId, 'code' => 'CASH001'],
            ['account_group_id' => $assetGroup->id, 'name' => 'Main Cash', 'type' => 'asset', 'balance_type' => 'debit', 'is_active' => true, 'is_system' => true]
        );

        $recAcct = LedgerAccount::firstOrCreate(
            ['tenant_id' => $this->testTenantId, 'code' => 'REC001'],
            ['account_group_id' => $assetGroup->id, 'name' => 'Accounts Receivable', 'type' => 'asset', 'balance_type' => 'debit', 'is_active' => true, 'is_system' => true]
        );

        $invAcct = LedgerAccount::firstOrCreate(
            ['tenant_id' => $this->testTenantId, 'code' => 'INV001'],
            ['account_group_id' => $assetGroup->id, 'name' => 'Finished Goods Inventory', 'type' => 'asset', 'balance_type' => 'debit', 'is_active' => true, 'is_system' => true]
        );

        $salesAcct = LedgerAccount::firstOrCreate(
            ['tenant_id' => $this->testTenantId, 'code' => 'SALES001'],
            ['account_group_id' => $revenueGroup->id, 'name' => 'Product Sales', 'type' => 'income', 'balance_type' => 'credit', 'is_active' => true, 'is_system' => true]
        );

        $cogsAcct = LedgerAccount::firstOrCreate(
            ['tenant_id' => $this->testTenantId, 'code' => 'COGS001'],
            ['account_group_id' => $cogsGroup->id, 'name' => 'Cost of Goods Sold', 'type' => 'expense', 'balance_type' => 'debit', 'is_active' => true, 'is_system' => true]
        );

        $stcredAcct = app(AccountingRepositoryInterface::class)->findOrCreateStoreCreditAccount($this->testTenantId);

        return compact('cashAcct', 'recAcct', 'invAcct', 'salesAcct', 'cogsAcct', 'stcredAcct');
    }

    public function test_sales_order_collect_due_with_store_credit_debits_liability_account(): void
    {
        $accounts = $this->createTestAccounts();

        $customer = Customer::create([
            'tenant_id' => $this->testTenantId,
            'name' => 'Sizar Babu',
            'due_balance' => 0.00,
            'store_credit_balance' => 5900.00,
        ]);

        $order = SalesOrder::create([
            'tenant_id' => $this->testTenantId,
            'customer_id' => $customer->id,
            'order_number' => 'SO-SC-0001',
            'order_date' => now(),
            'total_amount' => 50000.00,
            'paid_amount' => 0.00,
            'due_amount' => 50000.00,
            'status' => 'completed',
            'payment_status' => 'pending',
            'ledger_posted_at' => now(),
        ]);

        SalesOrderItem::create([
            'tenant_id' => $this->testTenantId,
            'sales_order_id' => $order->id,
            'product_name' => 'Test Item',
            'quantity' => 1,
            'unit_price' => 50000.00,
            'total_amount' => 50000.00,
        ]);

        $dto = ProcessSalesPaymentDto::fromArray([
            'amount' => 5900.00,
            'payment_method' => 'store_credit',
            'notes' => 'Store credit payment on Order',
        ]);

        $action = app(ProcessSalesPaymentAction::class);
        $payment = $action->run($order, $dto);

        $this->assertNotNull($payment);
        $this->assertEquals(5900.00, (float) $payment->amount);
        $this->assertEquals('store_credit', $payment->payment_method);

        // Order balances updated
        $order->refresh();
        $this->assertEquals(5900.00, (float) $order->paid_amount);
        $this->assertEquals(44100.00, (float) $order->due_amount);
        $this->assertEquals('partial', $order->payment_status);

        // Customer store credit deducted
        $customer->refresh();
        $this->assertEquals(0.00, (float) $customer->store_credit_balance);

        // Store credit transaction audit trail
        $scTrx = StoreCreditTransaction::where('customer_id', $customer->id)->latest()->first();
        $this->assertNotNull($scTrx);
        $this->assertEquals('debit', $scTrx->type);
        $this->assertEquals(5900.00, (float) $scTrx->amount);

        // General Ledger Voucher Check
        $voucher = Voucher::where('narration', 'like', "%Order #{$order->order_number}%")->latest()->first();
        $this->assertNotNull($voucher);
        $this->assertEquals(5900.00, (float) $voucher->total_amount);

        $entries = VoucherEntry::where('voucher_id', $voucher->id)->get();
        $this->assertCount(2, $entries);

        $debitEntry = $entries->firstWhere('entry_type', 'debit');
        $this->assertEquals($accounts['stcredAcct']->id, $debitEntry->ledger_account_id);
        $this->assertEquals(5900.00, (float) $debitEntry->amount);

        $creditEntry = $entries->firstWhere('entry_type', 'credit');
        $this->assertEquals($accounts['recAcct']->id, $creditEntry->ledger_account_id);
        $this->assertEquals(5900.00, (float) $creditEntry->amount);
    }

    public function test_sales_order_mixed_payment_splits_debits_between_store_credit_and_cash(): void
    {
        $accounts = $this->createTestAccounts();

        $customer = Customer::create([
            'tenant_id' => $this->testTenantId,
            'name' => 'Mixed Split Customer',
            'due_balance' => 0.00,
            'store_credit_balance' => 5900.00,
        ]);

        $order = SalesOrder::create([
            'tenant_id' => $this->testTenantId,
            'customer_id' => $customer->id,
            'order_number' => 'SO-SC-0002',
            'order_date' => now(),
            'total_amount' => 50000.00,
            'paid_amount' => 0.00,
            'due_amount' => 50000.00,
            'status' => 'completed',
            'payment_status' => 'pending',
            'ledger_posted_at' => now(),
        ]);

        SalesOrderItem::create([
            'tenant_id' => $this->testTenantId,
            'sales_order_id' => $order->id,
            'product_name' => 'Test Item',
            'quantity' => 1,
            'unit_price' => 50000.00,
            'total_amount' => 50000.00,
        ]);

        $dto = ProcessSalesPaymentDto::fromArray([
            'amount' => 50000.00,
            'payment_method' => 'mixed',
            'payments' => [
                ['method' => 'store_credit', 'amount' => 5900.00],
                ['method' => 'cash', 'amount' => 44100.00],
            ],
            'notes' => 'Split payment full clearance',
        ]);

        $action = app(ProcessSalesPaymentAction::class);
        $payment = $action->run($order, $dto);

        $this->assertNotNull($payment);

        $order->refresh();
        $this->assertEquals(50000.00, (float) $order->paid_amount);
        $this->assertEquals(0.00, (float) $order->due_amount);
        $this->assertEquals('paid', $order->payment_status);

        $customer->refresh();
        $this->assertEquals(0.00, (float) $customer->store_credit_balance);

        // General Ledger Voucher Check
        $voucher = Voucher::where('narration', 'like', "%Order #{$order->order_number}%")->latest()->first();
        $this->assertNotNull($voucher);
        $this->assertEquals(50000.00, (float) $voucher->total_amount);

        $entries = VoucherEntry::where('voucher_id', $voucher->id)->get();
        $this->assertCount(3, $entries);

        $debitEntries = $entries->where('entry_type', 'debit');
        $this->assertCount(2, $debitEntries);

        $stcredDebit = $debitEntries->firstWhere('ledger_account_id', $accounts['stcredAcct']->id);
        $cashDebit = $debitEntries->firstWhere('ledger_account_id', $accounts['cashAcct']->id);

        $this->assertNotNull($stcredDebit);
        $this->assertEquals(5900.00, (float) $stcredDebit->amount);

        $this->assertNotNull($cashDebit);
        $this->assertEquals(44100.00, (float) $cashDebit->amount);

        $creditEntry = $entries->firstWhere('entry_type', 'credit');
        $this->assertEquals($accounts['recAcct']->id, $creditEntry->ledger_account_id);
        $this->assertEquals(50000.00, (float) $creditEntry->amount);
    }

    public function test_post_sales_order_with_store_credit_payment_debits_store_credit_account(): void
    {
        $accounts = $this->createTestAccounts();

        $customer = Customer::create([
            'tenant_id' => $this->testTenantId,
            'name' => 'Store Credit Sales Customer',
            'due_balance' => 0.00,
            'store_credit_balance' => 1500.00,
        ]);

        $order = SalesOrder::create([
            'tenant_id' => $this->testTenantId,
            'customer_id' => $customer->id,
            'order_number' => 'SO-SC-0003',
            'order_date' => now(),
            'total_amount' => 1500.00,
            'paid_amount' => 1500.00,
            'due_amount' => 0.00,
            'status' => 'completed',
            'payment_status' => 'paid',
            'payment_method' => 'store_credit',
            'ledger_posted_at' => null,
        ]);

        SalesOrderItem::create([
            'tenant_id' => $this->testTenantId,
            'sales_order_id' => $order->id,
            'product_name' => 'Test Item',
            'quantity' => 1,
            'unit_price' => 1500.00,
            'total_amount' => 1500.00,
        ]);

        Payment::create([
            'tenant_id' => $this->testTenantId,
            'sales_order_id' => $order->id,
            'payment_number' => 'PAY-SO-003',
            'payment_method' => 'store_credit',
            'amount' => 1500.00,
            'status' => 'completed',
            'paid_at' => now(),
        ]);

        $service = app(SalesAccountingService::class);
        $service->postSalesOrder($order);

        $order->refresh();
        $this->assertNotNull($order->ledger_posted_at);

        $voucher = Voucher::where('reference_number', $order->order_number)->first();
        $this->assertNotNull($voucher);

        $entries = VoucherEntry::where('voucher_id', $voucher->id)->get();

        // Must debit STCRED001 (Customer Store Credit Liability), NOT Cash (CASH001)
        $stcredDebit = $entries->where('entry_type', 'debit')
            ->firstWhere('ledger_account_id', $accounts['stcredAcct']->id);
        $this->assertNotNull($stcredDebit);
        $this->assertEquals(1500.00, (float) $stcredDebit->amount);

        // Ensure Cash account was NOT debited
        $cashDebit = $entries->where('entry_type', 'debit')
            ->firstWhere('ledger_account_id', $accounts['cashAcct']->id);
        $this->assertNull($cashDebit);
    }
}
