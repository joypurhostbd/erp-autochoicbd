<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Modules\Accounting\Models\AccountGroup;
use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\Accounting\Models\VoucherEntry;
use App\Modules\Crm\Actions\PayCustomerDueAction;
use App\Modules\Crm\Dtos\PayCustomerDueDto;
use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Models\CustomerDueTransaction;
use App\Modules\Sales\Models\StoreCreditTransaction;
use App\Modules\Sales\Services\SalesAccountingService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CustomerDueStoreCreditPaymentTest extends TestCase
{
    protected string $testTenantId = 'test_sc_due_tenant';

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
                $table->string('order_number')->unique();
                $table->dateTime('order_date')->nullable();
                $table->decimal('subtotal', 15, 2)->default(0);
                $table->decimal('total_amount', 15, 2)->default(0);
                $table->decimal('paid_amount', 15, 2)->default(0);
                $table->decimal('due_amount', 15, 2)->default(0);
                $table->string('payment_status')->default('pending');
                $table->string('payment_method')->nullable();
                $table->unsignedBigInteger('bank_id')->nullable();
                $table->string('status')->default('completed');
                $table->dateTime('ledger_posted_at')->nullable();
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
                $table->string('voucher_type')->default('receipt');
                $table->dateTime('voucher_date');
                $table->string('reference_number')->nullable();
                $table->text('narration')->nullable();
                $table->decimal('total_amount', 15, 2)->default(0);
                $table->string('status')->default('posted');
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
                $table->string('entry_type'); // debit, credit
                $table->decimal('amount', 15, 2)->default(0);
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
            ['tenant_id' => $this->testTenantId, 'name' => 'Current Assets'],
            ['type' => 'asset', 'is_active' => true]
        );

        $liabilityGroup = AccountGroup::firstOrCreate(
            ['tenant_id' => $this->testTenantId, 'name' => 'Current Liabilities'],
            ['code' => 'CUR_LIABILITY', 'type' => 'liability', 'is_active' => true]
        );

        $expenseGroup = AccountGroup::firstOrCreate(
            ['tenant_id' => $this->testTenantId, 'code' => 'OP_EXPENSE'],
            ['name' => 'Operating Expenses', 'type' => 'expense', 'is_active' => true]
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

        $stcredAcct = LedgerAccount::firstOrCreate(
            ['tenant_id' => $this->testTenantId, 'code' => 'STCRED001'],
            [
                'account_group_id' => $liabilityGroup->id,
                'name' => 'Customer Store Credit Liability',
                'type' => 'liability',
                'balance_type' => 'credit',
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

        return compact('cashAcct', 'recAcct', 'salesAcct', 'cogsAcct', 'invAcct', 'stcredAcct', 'pdiffAcct');
    }

    public function test_accounting_repository_find_or_create_store_credit_account(): void
    {
        $repo = app(AccountingRepositoryInterface::class);
        $account = $repo->findOrCreateStoreCreditAccount($this->testTenantId);

        $this->assertNotNull($account);
        $this->assertEquals('STCRED001', $account->code);
        $this->assertEquals('liability', $account->type);
        $this->assertEquals('credit', $account->balance_type);
    }

    public function test_post_customer_due_payment_with_store_credit_debits_liability_and_credits_receivable(): void
    {
        $accounts = $this->createTestAccounts();

        $customer = Customer::create([
            'tenant_id' => $this->testTenantId,
            'name' => 'Store Credit Test Customer',
            'due_balance' => 200.00,
            'store_credit_balance' => 200.00,
        ]);

        $accountingService = app(SalesAccountingService::class);
        $voucher = $accountingService->postCustomerDuePayment(
            $customer,
            150.00,
            'store_credit',
            null,
            'Store credit settlement test',
            0.00
        );

        $this->assertNotNull($voucher);
        $this->assertEquals(150.00, (float) $voucher->total_amount);

        $entries = VoucherEntry::where('voucher_id', $voucher->id)->get();
        $this->assertCount(2, $entries);

        $debitEntry = $entries->firstWhere('entry_type', 'debit');
        $creditEntry = $entries->firstWhere('entry_type', 'credit');

        // MUST debit Store Credit Liability (STCRED001), NOT Cash (CASH001)!
        $this->assertEquals($accounts['stcredAcct']->id, $debitEntry->ledger_account_id);
        $this->assertEquals(150.00, (float) $debitEntry->amount);

        // MUST credit Accounts Receivable (REC001)
        $this->assertEquals($accounts['recAcct']->id, $creditEntry->ledger_account_id);
        $this->assertEquals(150.00, (float) $creditEntry->amount);

        // Verify balanced double-entry
        $totalDebits = (float) $entries->where('entry_type', 'debit')->sum('amount');
        $totalCredits = (float) $entries->where('entry_type', 'credit')->sum('amount');
        $this->assertEquals(150.00, $totalDebits);
        $this->assertEquals(150.00, $totalCredits);
    }

    public function test_post_customer_due_payment_mixed_store_credit_and_cash_splits_debits(): void
    {
        $accounts = $this->createTestAccounts();

        $customer = Customer::create([
            'tenant_id' => $this->testTenantId,
            'name' => 'Mixed Tender Customer',
            'due_balance' => 500.00,
            'store_credit_balance' => 200.00,
        ]);

        $splitPayments = [
            ['method' => 'store_credit', 'amount' => 120.00],
            ['method' => 'cash', 'amount' => 80.00],
        ];

        $accountingService = app(SalesAccountingService::class);
        $voucher = $accountingService->postCustomerDuePayment(
            $customer,
            200.00,
            'mixed',
            null,
            'Mixed tender settlement test',
            0.00,
            $splitPayments
        );

        $this->assertNotNull($voucher);
        $this->assertEquals(200.00, (float) $voucher->total_amount);

        $entries = VoucherEntry::where('voucher_id', $voucher->id)->get();
        $this->assertCount(3, $entries);

        $debitEntries = $entries->where('entry_type', 'debit');
        $this->assertCount(2, $debitEntries);

        $stcredDebit = $debitEntries->firstWhere('ledger_account_id', $accounts['stcredAcct']->id);
        $cashDebit = $debitEntries->firstWhere('ledger_account_id', $accounts['cashAcct']->id);

        $this->assertNotNull($stcredDebit);
        $this->assertEquals(120.00, (float) $stcredDebit->amount);

        $this->assertNotNull($cashDebit);
        $this->assertEquals(80.00, (float) $cashDebit->amount);

        $creditEntry = $entries->firstWhere('entry_type', 'credit');
        $this->assertEquals($accounts['recAcct']->id, $creditEntry->ledger_account_id);
        $this->assertEquals(200.00, (float) $creditEntry->amount);
    }

    public function test_post_customer_due_payment_store_credit_with_settlement_adjustment(): void
    {
        $accounts = $this->createTestAccounts();

        $customer = Customer::create([
            'tenant_id' => $this->testTenantId,
            'name' => 'Settlement Customer',
            'due_balance' => 205.00,
            'store_credit_balance' => 200.00,
        ]);

        $accountingService = app(SalesAccountingService::class);
        $voucher = $accountingService->postCustomerDuePayment(
            $customer,
            200.00,
            'store_credit',
            null,
            'Settlement with store credit',
            5.00
        );

        $this->assertNotNull($voucher);
        $this->assertEquals(205.00, (float) $voucher->total_amount);

        $entries = VoucherEntry::where('voucher_id', $voucher->id)->get();
        $this->assertCount(3, $entries);

        $totalDebits = (float) $entries->where('entry_type', 'debit')->sum('amount');
        $totalCredits = (float) $entries->where('entry_type', 'credit')->sum('amount');

        // Debit STCRED001 (200) + Debit PDIFF001 (5) = Credit REC001 (205)
        $this->assertEquals(205.00, $totalDebits);
        $this->assertEquals(205.00, $totalCredits);
    }

    public function test_pay_customer_due_action_deducts_store_credit_and_updates_balances(): void
    {
        $this->createTestAccounts();

        $customer = Customer::create([
            'tenant_id' => $this->testTenantId,
            'name' => 'Action Test Customer',
            'due_balance' => 400.00,
            'store_credit_balance' => 250.00,
        ]);

        $dto = PayCustomerDueDto::fromArray([
            'amount' => 250.00,
            'due_type' => 'opening_due',
            'payment_method' => 'store_credit',
            'note' => 'Full wallet due collection test',
            'settlement_adjustment' => 0.00,
        ]);

        $action = app(PayCustomerDueAction::class);
        $updatedCustomer = $action->run($customer, $dto);

        // Store credit balance must be deducted
        $this->assertEquals(0.00, (float) $updatedCustomer->store_credit_balance);

        // Due balance must be reduced from 400 to 150
        $this->assertEquals(150.00, (float) $updatedCustomer->due_balance);

        // Store credit transaction audit trail must exist
        $scTrx = StoreCreditTransaction::where('customer_id', $customer->id)->latest()->first();
        $this->assertNotNull($scTrx);
        $this->assertEquals('debit', $scTrx->type);
        $this->assertEquals(250.00, (float) $scTrx->amount);
        $this->assertEquals(250.00, (float) $scTrx->balance_before);
        $this->assertEquals(0.00, (float) $scTrx->balance_after);

        // Customer due transaction record must exist
        $dueTrx = CustomerDueTransaction::where('customer_id', $customer->id)->latest()->first();
        $this->assertNotNull($dueTrx);
        $this->assertEquals(250.00, (float) $dueTrx->amount);
        $this->assertEquals('payment', $dueTrx->type);
        $this->assertEquals('store_credit', $dueTrx->payment_method);
    }
}
