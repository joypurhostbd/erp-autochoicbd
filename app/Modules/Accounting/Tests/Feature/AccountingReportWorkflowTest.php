<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Tests\Feature;

use App\Modules\Accounting\Actions\GetBalanceSheetAction;
use App\Modules\Accounting\Actions\GetCashFlowAction;
use App\Modules\Accounting\Actions\GetIncomeStatementAction;
use App\Modules\Accounting\Actions\GetLedgerStatementAction;
use App\Modules\Accounting\Actions\GetOutstandingReportAction;
use App\Modules\Accounting\Actions\GetTrialBalanceAction;
use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Modules\Accounting\Dtos\BalanceSheetQueryDto;
use App\Modules\Accounting\Dtos\CashFlowQueryDto;
use App\Modules\Accounting\Dtos\IncomeStatementQueryDto;
use App\Modules\Accounting\Dtos\LedgerStatementQueryDto;
use App\Modules\Accounting\Dtos\OutstandingReportQueryDto;
use App\Modules\Accounting\Dtos\TrialBalanceQueryDto;
use App\Modules\Accounting\Models\AccountGroup;
use App\Modules\Accounting\Models\Expense;
use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\Accounting\Models\LedgerTransaction;
use App\Modules\Accounting\Models\SubLedger;
use App\Modules\Accounting\Models\Voucher;
use App\Modules\Accounting\Repositories\AccountingRepository;
use App\Modules\Accounting\Requests\LedgerStatementRequest;
use App\Modules\Accounting\Requests\TrialBalanceRequest;
use App\Modules\Accounting\UI\WEB\Controllers\AccountingReportController;
use App\Modules\Banking\Models\Bank;
use App\Modules\Identity\Models\Permission;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Stancl\Tenancy\Events\TenantCreated;
use Stancl\Tenancy\Events\TenantDeleted;
use Tests\TestCase;

class AccountingReportWorkflowTest extends TestCase
{
    protected AccountingRepositoryInterface $accountingRepository;

    protected AccountingReportController $controller;

    protected User $accountant;

    protected User $unauthorizedUser;

    protected Tenant $tenantA;

    protected Tenant $tenantB;

    protected AccountGroup $assetGroup;

    protected AccountGroup $liabilityGroup;

    protected AccountGroup $equityGroup;

    protected AccountGroup $incomeGroup;

    protected AccountGroup $expenseGroup;

    protected LedgerAccount $cashAccount;

    protected LedgerAccount $bankAccount;

    protected LedgerAccount $salesAccount;

    protected LedgerAccount $cogsAccount;

    protected LedgerAccount $expenseAccount;

    protected LedgerAccount $receivableAccount;

    protected LedgerAccount $payableAccount;

    protected LedgerAccount $capitalAccount;

    protected function setUp(): void
    {
        parent::setUp();

        config(['tenancy.bootstrappers' => []]);
        Event::forget(TenantCreated::class);
        Event::forget(TenantDeleted::class);

        $this->createCentralTenantsTable();
        $this->createTenantTables();

        $this->tenantA = Tenant::create(['id' => 'tenant_a']);
        $this->tenantB = Tenant::create(['id' => 'tenant_b']);

        tenancy()->initialize($this->tenantA);

        $this->accountingRepository = new AccountingRepository;
        $this->app->instance(AccountingRepositoryInterface::class, $this->accountingRepository);

        $this->controller = new AccountingReportController;

        $this->setupUsersAndAccounts();
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }
        parent::tearDown();
    }

    protected function createCentralTenantsTable(): void
    {
        Schema::connection('central')->dropIfExists('tenants');
        Schema::connection('central')->create('tenants', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->json('data')->nullable();
            $table->string('plan')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_suspended')->default(false);
            $table->timestamps();
        });
    }

    protected function createTenantTables(): void
    {
        $create = function (string $name, callable $fn) {
            Schema::dropIfExists($name);
            Schema::create($name, $fn);
        };

        $create('users', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('password');
            $t->boolean('is_super_admin')->default(false);
            $t->timestamps();
        });

        $create('roles', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('name');
            $t->string('slug');
            $t->timestamps();
        });

        $create('permissions', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('name');
            $t->string('slug');
            $t->timestamps();
        });

        $create('user_role', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('role_id');
            $t->unsignedBigInteger('user_id');
        });

        $create('role_permission', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('role_id');
            $t->unsignedBigInteger('permission_id');
        });

        $create('account_groups', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('name');
            $t->string('code')->nullable();
            $t->string('type'); // asset, liability, equity, income, expense
            $t->unsignedBigInteger('parent_id')->nullable();
            $t->boolean('is_active')->default(true);
            $t->softDeletes();
            $t->timestamps();
        });

        $create('ledger_accounts', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->unsignedBigInteger('account_group_id')->nullable();
            $t->string('name');
            $t->string('code')->unique();
            $t->string('type'); // asset, liability, equity, income, expense
            $t->string('balance_type')->default('debit'); // debit, credit
            $t->decimal('opening_balance', 15, 2)->default(0);
            $t->decimal('current_balance', 15, 2)->default(0);
            $t->boolean('is_active')->default(true);
            $t->boolean('is_system')->default(false);
            $t->integer('sort_order')->default(0);
            $t->softDeletes();
            $t->timestamps();
        });

        $create('sub_ledgers', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->unsignedBigInteger('ledger_account_id');
            $t->string('sub_ledger_type'); // customer, supplier, employee
            $t->unsignedBigInteger('reference_id')->nullable();
            $t->string('reference_type')->nullable();
            $t->string('name');
            $t->string('code')->nullable();
            $t->decimal('opening_balance', 15, 2)->default(0);
            $t->decimal('current_balance', 15, 2)->default(0);
            $t->boolean('is_active')->default(true);
            $t->softDeletes();
            $t->timestamps();
        });

        $create('vouchers', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('voucher_number');
            $t->string('voucher_type')->default('journal');
            $t->date('voucher_date');
            $t->string('reference_number')->nullable();
            $t->text('narration')->nullable();
            $t->decimal('total_amount', 15, 2)->default(0);
            $t->string('payment_mode')->nullable();
            $t->unsignedBigInteger('bank_account_id')->nullable();
            $t->unsignedBigInteger('cash_account_id')->nullable();
            $t->string('status')->default('draft');
            $t->unsignedBigInteger('approved_by')->nullable();
            $t->timestamp('approved_at')->nullable();
            $t->unsignedBigInteger('posted_by')->nullable();
            $t->timestamp('posted_at')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->string('attachment')->nullable();
            $t->text('notes')->nullable();
            $t->unsignedBigInteger('reversal_of')->nullable();
            $t->unsignedBigInteger('reversed_by')->nullable();
            $t->timestamp('reversed_at')->nullable();
            $t->softDeletes();
            $t->timestamps();
        });

        $create('voucher_entries', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->unsignedBigInteger('voucher_id');
            $t->unsignedBigInteger('ledger_account_id');
            $t->unsignedBigInteger('sub_ledger_id')->nullable();
            $t->string('entry_type'); // debit, credit
            $t->decimal('amount', 15, 2);
            $t->text('narration')->nullable();
            $t->timestamps();
        });

        $create('ledger_transactions', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->unsignedBigInteger('ledger_account_id');
            $t->unsignedBigInteger('voucher_id')->nullable();
            $t->unsignedBigInteger('sub_ledger_id')->nullable();
            $t->date('transaction_date');
            $t->string('entry_type'); // debit, credit
            $t->decimal('amount', 15, 2);
            $t->decimal('balance_after', 15, 2)->default(0);
            $t->text('narration')->nullable();
            $t->timestamps();
        });

        $create('expenses', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('expense_number')->nullable();
            $t->string('title')->nullable();
            $t->string('category')->nullable();
            $t->unsignedBigInteger('category_id')->nullable();
            $t->unsignedBigInteger('warehouse_id')->nullable();
            $t->decimal('amount', 15, 2);
            $t->date('expense_date');
            $t->string('payment_method')->nullable();
            $t->text('notes')->nullable();
            $t->softDeletes();
            $t->timestamps();
        });

        $create('expense_categories', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('name');
            $t->string('description')->nullable();
            $t->string('balance_sheet_type')->default('liability');
            $t->boolean('is_active')->default(true);
            $t->integer('sort_order')->default(0);
            $t->softDeletes();
            $t->timestamps();
        });

        $create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('user_id')->nullable();
            $t->string('user_type')->nullable();
            $t->string('action')->nullable();
            $t->string('model_type')->nullable();
            $t->unsignedBigInteger('model_id')->nullable();
            $t->string('model_name')->nullable();
            $t->text('old_values')->nullable();
            $t->text('new_values')->nullable();
            $t->text('changes')->nullable();
            $t->text('description')->nullable();
            $t->string('ip_address')->nullable();
            $t->text('user_agent')->nullable();
            $t->string('route')->nullable();
            $t->string('method')->nullable();
            $t->text('request_data')->nullable();
            $t->string('status')->default('success');
            $t->text('error_message')->nullable();
            $t->timestamps();
        });
    }

    protected function setupUsersAndAccounts(): void
    {
        $this->accountant = User::create([
            'tenant_id' => 'tenant_a',
            'name' => 'Lead Accountant',
            'email' => 'accountant@example.com',
            'password' => bcrypt('password'),
            'is_super_admin' => false,
        ]);

        $role = Role::create([
            'tenant_id' => 'tenant_a',
            'name' => 'Accountant',
            'slug' => 'accountant',
        ]);

        $p1 = Permission::create(['tenant_id' => 'tenant_a', 'name' => 'Accounting View', 'slug' => 'accounting.view']);
        $p2 = Permission::create(['tenant_id' => 'tenant_a', 'name' => 'Reports View', 'slug' => 'accounting.reports.view']);

        $this->accountant->roles()->attach($role->id);
        $role->permissions()->attach([$p1->id, $p2->id]);

        $this->unauthorizedUser = User::create([
            'tenant_id' => 'tenant_a',
            'name' => 'Guest User',
            'email' => 'guest@example.com',
            'password' => bcrypt('password'),
            'is_super_admin' => false,
        ]);

        // Account Groups
        $this->assetGroup = AccountGroup::create(['tenant_id' => 'tenant_a', 'name' => 'Current Assets', 'type' => 'asset', 'code' => 'CA']);
        $this->liabilityGroup = AccountGroup::create(['tenant_id' => 'tenant_a', 'name' => 'Current Liabilities', 'type' => 'liability', 'code' => 'CL']);
        $this->equityGroup = AccountGroup::create(['tenant_id' => 'tenant_a', 'name' => 'Owner Equity', 'type' => 'equity', 'code' => 'OE']);
        $this->incomeGroup = AccountGroup::create(['tenant_id' => 'tenant_a', 'name' => 'Operating Revenue', 'type' => 'income', 'code' => 'REV']);
        $this->expenseGroup = AccountGroup::create(['tenant_id' => 'tenant_a', 'name' => 'Operating Expenses', 'type' => 'expense', 'code' => 'EXP']);

        // Accounts
        $this->cashAccount = LedgerAccount::create([
            'tenant_id' => 'tenant_a',
            'account_group_id' => $this->assetGroup->id,
            'name' => 'Cash in Hand',
            'code' => '1001',
            'type' => 'asset',
            'balance_type' => 'debit',
            'opening_balance' => 1000.00,
            'current_balance' => 1000.00,
        ]);

        $this->bankAccount = LedgerAccount::create([
            'tenant_id' => 'tenant_a',
            'account_group_id' => $this->assetGroup->id,
            'name' => 'Main Bank Account',
            'code' => '1002',
            'type' => 'asset',
            'balance_type' => 'debit',
            'opening_balance' => 5000.00,
            'current_balance' => 5000.00,
        ]);

        $this->salesAccount = LedgerAccount::create([
            'tenant_id' => 'tenant_a',
            'account_group_id' => $this->incomeGroup->id,
            'name' => 'Sales Revenue',
            'code' => '4001',
            'type' => 'income',
            'balance_type' => 'credit',
            'opening_balance' => 0.00,
            'current_balance' => 0.00,
        ]);

        $this->cogsAccount = LedgerAccount::create([
            'tenant_id' => 'tenant_a',
            'account_group_id' => $this->expenseGroup->id,
            'name' => 'Cost of Goods Sold (COGS)',
            'code' => '5001',
            'type' => 'expense',
            'balance_type' => 'debit',
            'opening_balance' => 0.00,
            'current_balance' => 0.00,
        ]);

        $this->expenseAccount = LedgerAccount::create([
            'tenant_id' => 'tenant_a',
            'account_group_id' => $this->expenseGroup->id,
            'name' => 'Rent & Utilities',
            'code' => '5002',
            'type' => 'expense',
            'balance_type' => 'debit',
            'opening_balance' => 0.00,
            'current_balance' => 0.00,
        ]);

        $this->receivableAccount = LedgerAccount::create([
            'tenant_id' => 'tenant_a',
            'account_group_id' => $this->assetGroup->id,
            'name' => 'Accounts Receivable',
            'code' => '1003',
            'type' => 'asset',
            'balance_type' => 'debit',
            'opening_balance' => 200.00,
            'current_balance' => 200.00,
        ]);

        $this->payableAccount = LedgerAccount::create([
            'tenant_id' => 'tenant_a',
            'account_group_id' => $this->liabilityGroup->id,
            'name' => 'Accounts Payable',
            'code' => '2001',
            'type' => 'liability',
            'balance_type' => 'credit',
            'opening_balance' => 150.00,
            'current_balance' => 150.00,
        ]);

        $this->capitalAccount = LedgerAccount::create([
            'tenant_id' => 'tenant_a',
            'account_group_id' => $this->equityGroup->id,
            'name' => 'Owner Capital',
            'code' => '3001',
            'type' => 'equity',
            'balance_type' => 'credit',
            'opening_balance' => 6050.00,
            'current_balance' => 6050.00,
        ]);
    }

    public function test_01_ledger_statement_initial_state_without_params(): void
    {
        $dto = new LedgerStatementQueryDto;
        $action = new GetLedgerStatementAction($this->accountingRepository);
        $result = $action->run($dto);

        $this->assertNull($result['ledgerAccount']);
        $this->assertCount(8, $result['ledgerAccounts']);
        $this->assertCount(0, $result['transactions']);
        $this->assertEquals(0.0, $result['openingBalance']);
        $this->assertEquals(0.0, $result['closingBalance']);
    }

    public function test_02_ledger_statement_with_opening_and_transactions(): void
    {
        $voucher = Voucher::create([
            'tenant_id' => 'tenant_a',
            'voucher_number' => 'JV-2026-001',
            'voucher_type' => 'journal',
            'voucher_date' => '2026-08-15',
            'total_amount' => 500.00,
            'status' => 'posted',
        ]);

        // Prior period transaction (before 2026-08-01)
        LedgerTransaction::create([
            'tenant_id' => 'tenant_a',
            'ledger_account_id' => $this->cashAccount->id,
            'voucher_id' => $voucher->id,
            'transaction_date' => '2026-07-20',
            'entry_type' => 'debit',
            'amount' => 300.00,
            'narration' => 'Prior cash deposit',
        ]);

        // Current period transactions (August 2026)
        LedgerTransaction::create([
            'tenant_id' => 'tenant_a',
            'ledger_account_id' => $this->cashAccount->id,
            'voucher_id' => $voucher->id,
            'transaction_date' => '2026-08-05',
            'entry_type' => 'debit',
            'amount' => 500.00,
            'narration' => 'Sales receipt',
        ]);

        LedgerTransaction::create([
            'tenant_id' => 'tenant_a',
            'ledger_account_id' => $this->cashAccount->id,
            'voucher_id' => $voucher->id,
            'transaction_date' => '2026-08-10',
            'entry_type' => 'credit',
            'amount' => 200.00,
            'narration' => 'Expense payment',
        ]);

        $dto = new LedgerStatementQueryDto(
            ledgerAccountId: $this->cashAccount->id,
            dateFrom: '2026-08-01',
            dateTo: '2026-08-31',
        );

        $action = new GetLedgerStatementAction($this->accountingRepository);
        $result = $action->run($dto);

        $this->assertEquals($this->cashAccount->id, $result['ledgerAccount']->id);
        // Opening balance = account opening (1000) + prior tx (300) = 1300
        $this->assertEquals(1300.00, $result['openingBalance']);
        $this->assertCount(2, $result['transactions']);
        // Closing balance = 1300 + 500 - 200 = 1600
        $this->assertEquals(1600.00, $result['closingBalance']);
        $this->assertEquals(1800.00, $result['transactions'][0]->running_balance);
        $this->assertEquals(1600.00, $result['transactions'][1]->running_balance);
    }

    public function test_03_trial_balance_debit_equals_credit(): void
    {
        // Initial setup: Debits (Cash: 1000, Bank: 5000, AR: 200 = 6200), Credits (AP: 150, Capital: 6050 = 6200) -> 6200 = 6200
        $dto = new TrialBalanceQueryDto(date: '2026-08-31');
        $action = new GetTrialBalanceAction($this->accountingRepository);
        $result = $action->run($dto);

        $this->assertEquals(6200.00, $result['totalDebit']);
        $this->assertEquals(6200.00, $result['totalCredit']);
        $this->assertEquals(0.00, $result['difference']);
    }

    public function test_04_trial_balance_with_posted_transactions(): void
    {
        $voucher = Voucher::create([
            'tenant_id' => 'tenant_a',
            'voucher_number' => 'JV-2026-002',
            'voucher_type' => 'journal',
            'voucher_date' => '2026-08-10',
            'total_amount' => 400.00,
            'status' => 'posted',
        ]);

        // Debit Rent Expense 400, Credit Cash 400
        LedgerTransaction::create([
            'tenant_id' => 'tenant_a',
            'ledger_account_id' => $this->expenseAccount->id,
            'voucher_id' => $voucher->id,
            'transaction_date' => '2026-08-10',
            'entry_type' => 'debit',
            'amount' => 400.00,
            'narration' => 'Office Rent',
        ]);

        LedgerTransaction::create([
            'tenant_id' => 'tenant_a',
            'ledger_account_id' => $this->cashAccount->id,
            'voucher_id' => $voucher->id,
            'transaction_date' => '2026-08-10',
            'entry_type' => 'credit',
            'amount' => 400.00,
            'narration' => 'Office Rent Payment',
        ]);

        $dto = new TrialBalanceQueryDto(date: '2026-08-31');
        $action = new GetTrialBalanceAction($this->accountingRepository);
        $result = $action->run($dto);

        // Cash closing: 1000 - 400 = 600. Total debit = 600 (Cash) + 5000 (Bank) + 200 (AR) + 400 (Expense) = 6200.
        // Total credit = 150 (AP) + 6050 (Capital) = 6200.
        $this->assertEquals(6200.00, $result['totalDebit']);
        $this->assertEquals(6200.00, $result['totalCredit']);
        $this->assertEquals(0.00, $result['difference']);
    }

    public function test_05_income_statement_calculations(): void
    {
        $voucher = Voucher::create([
            'tenant_id' => 'tenant_a',
            'voucher_number' => 'JV-2026-003',
            'voucher_type' => 'journal',
            'voucher_date' => '2026-08-12',
            'total_amount' => 1500.00,
            'status' => 'posted',
        ]);

        // Revenue: Credit 1500
        LedgerTransaction::create([
            'tenant_id' => 'tenant_a',
            'ledger_account_id' => $this->salesAccount->id,
            'voucher_id' => $voucher->id,
            'transaction_date' => '2026-08-12',
            'entry_type' => 'credit',
            'amount' => 1500.00,
            'narration' => 'Consulting Services',
        ]);

        // COGS: Debit 500
        LedgerTransaction::create([
            'tenant_id' => 'tenant_a',
            'ledger_account_id' => $this->cogsAccount->id,
            'voucher_id' => $voucher->id,
            'transaction_date' => '2026-08-12',
            'entry_type' => 'debit',
            'amount' => 500.00,
            'narration' => 'Direct cost',
        ]);

        // Operating Expense: Debit 300
        LedgerTransaction::create([
            'tenant_id' => 'tenant_a',
            'ledger_account_id' => $this->expenseAccount->id,
            'voucher_id' => $voucher->id,
            'transaction_date' => '2026-08-12',
            'entry_type' => 'debit',
            'amount' => 300.00,
            'narration' => 'Utilities',
        ]);

        $dto = new IncomeStatementQueryDto(
            dateFrom: '2026-08-01',
            dateTo: '2026-08-31',
        );

        $action = new GetIncomeStatementAction($this->accountingRepository);
        $result = $action->run($dto);

        $this->assertEquals(1500.00, $result['totalRevenue']);
        $this->assertEquals(500.00, $result['totalCogs']);
        $this->assertEquals(1000.00, $result['grossProfit']);
        $this->assertEquals(300.00, $result['totalExpenses']);
        $this->assertEquals(700.00, $result['netProfit']);
    }

    public function test_06_balance_sheet_structure(): void
    {
        $dto = new BalanceSheetQueryDto(date: '2026-08-31');
        $action = new GetBalanceSheetAction($this->accountingRepository);
        $result = $action->run($dto, true, true);

        $this->assertArrayHasKey('totalAssets', $result);
        $this->assertArrayHasKey('totalLiabilities', $result);
        $this->assertArrayHasKey('totalEquity', $result);
        $this->assertArrayHasKey('assetGroups', $result);
        $this->assertArrayHasKey('liabilityGroups', $result);
        $this->assertArrayHasKey('equityGroups', $result);
        $this->assertEquals(6200.00, $result['totalAssets']);
    }

    public function test_06b_balance_sheet_retained_earnings_belongs_to_equity(): void
    {
        $voucher = Voucher::create([
            'tenant_id' => 'tenant_a',
            'voucher_number' => 'JV-2026-BS',
            'voucher_type' => 'journal',
            'voucher_date' => '2026-08-20',
            'total_amount' => 1000.00,
            'status' => 'posted',
        ]);

        // Sale: debit cash 1000, credit sales 1000
        LedgerTransaction::create(['tenant_id' => 'tenant_a', 'ledger_account_id' => $this->cashAccount->id, 'voucher_id' => $voucher->id, 'transaction_date' => '2026-08-20', 'entry_type' => 'debit', 'amount' => 1000.00, 'narration' => 'Cash sale']);
        LedgerTransaction::create(['tenant_id' => 'tenant_a', 'ledger_account_id' => $this->salesAccount->id, 'voucher_id' => $voucher->id, 'transaction_date' => '2026-08-20', 'entry_type' => 'credit', 'amount' => 1000.00, 'narration' => 'Sales revenue']);

        // COGS: debit cogs 400, credit cash 400
        LedgerTransaction::create(['tenant_id' => 'tenant_a', 'ledger_account_id' => $this->cogsAccount->id, 'voucher_id' => $voucher->id, 'transaction_date' => '2026-08-20', 'entry_type' => 'debit', 'amount' => 400.00, 'narration' => 'COGS']);
        LedgerTransaction::create(['tenant_id' => 'tenant_a', 'ledger_account_id' => $this->cashAccount->id, 'voucher_id' => $voucher->id, 'transaction_date' => '2026-08-20', 'entry_type' => 'credit', 'amount' => 400.00, 'narration' => 'COGS payment']);

        // Expense: debit expense 100, credit cash 100
        LedgerTransaction::create(['tenant_id' => 'tenant_a', 'ledger_account_id' => $this->expenseAccount->id, 'voucher_id' => $voucher->id, 'transaction_date' => '2026-08-20', 'entry_type' => 'debit', 'amount' => 100.00, 'narration' => 'Utility']);
        LedgerTransaction::create(['tenant_id' => 'tenant_a', 'ledger_account_id' => $this->cashAccount->id, 'voucher_id' => $voucher->id, 'transaction_date' => '2026-08-20', 'entry_type' => 'credit', 'amount' => 100.00, 'narration' => 'Utility payment']);

        $dto = new BalanceSheetQueryDto(date: '2026-08-31');
        $action = new GetBalanceSheetAction($this->accountingRepository);
        $result = $action->run($dto, true, true);

        // Retained earnings = income (1000) - expenses (500) = 500, classified as equity.
        $this->assertEquals(500.00, $result['retainedEarnings']);
        $this->assertEquals(500.00, $result['netProfit']);

        // Assets: cash (1000 + 1000 - 400 - 100 = 1500) + bank 5000 + AR 200 = 6700.
        $this->assertEquals(6700.00, $result['totalAssets']);
        // Net profit must NOT be in liabilities.
        $this->assertEquals(150.00, $result['totalLiabilities']);
        // Equity: capital 6050 + retained earnings 500 = 6550.
        $this->assertEquals(6550.00, $result['totalEquity']);

        // Accounting equation verified.
        $this->assertTrue($result['isBalanced']);
        $this->assertEquals(0.00, $result['difference']);
        $this->assertArrayHasKey('currency', $result);
        $this->assertArrayHasKey('assets', $result);
        $this->assertArrayHasKey('liabilities', $result);
        $this->assertArrayHasKey('equity', $result);
    }

    public function test_07_cash_flow_statement_calculations(): void
    {
        $voucher = Voucher::create([
            'tenant_id' => 'tenant_a',
            'voucher_number' => 'JV-2026-004',
            'voucher_type' => 'journal',
            'voucher_date' => '2026-08-14',
            'total_amount' => 800.00,
            'status' => 'posted',
        ]);

        // Cash Inflow 800
        LedgerTransaction::create([
            'tenant_id' => 'tenant_a',
            'ledger_account_id' => $this->cashAccount->id,
            'voucher_id' => $voucher->id,
            'transaction_date' => '2026-08-14',
            'entry_type' => 'debit',
            'amount' => 800.00,
            'narration' => 'Cash sale inflow',
        ]);

        // Bank Outflow 300
        LedgerTransaction::create([
            'tenant_id' => 'tenant_a',
            'ledger_account_id' => $this->bankAccount->id,
            'voucher_id' => $voucher->id,
            'transaction_date' => '2026-08-14',
            'entry_type' => 'credit',
            'amount' => 300.00,
            'narration' => 'Bank payment outflow',
        ]);

        $dto = new CashFlowQueryDto(
            dateFrom: '2026-08-01',
            dateTo: '2026-08-31',
        );

        $action = new GetCashFlowAction($this->accountingRepository);
        $result = $action->run($dto);

        $this->assertEquals(800.00, $result['operatingActivities']['inflows']);
        $this->assertEquals(300.00, $result['operatingActivities']['outflows']);
        $this->assertEquals(500.00, $result['operatingActivities']['total']);
        $this->assertEquals(500.00, $result['netCashFlow']);
    }

    public function test_08_outstanding_aging_report(): void
    {
        $customerSubLedger = SubLedger::create([
            'tenant_id' => 'tenant_a',
            'ledger_account_id' => $this->receivableAccount->id,
            'sub_ledger_type' => 'customer',
            'name' => 'Acme Corporation',
            'current_balance' => 450.00,
        ]);

        // 10 days ago (<= 30 days)
        LedgerTransaction::create([
            'tenant_id' => 'tenant_a',
            'ledger_account_id' => $this->receivableAccount->id,
            'sub_ledger_id' => $customerSubLedger->id,
            'transaction_date' => now()->subDays(10)->format('Y-m-d'),
            'entry_type' => 'debit',
            'amount' => 200.00,
            'narration' => 'Invoice 1',
        ]);

        // 45 days ago (31-60 days)
        LedgerTransaction::create([
            'tenant_id' => 'tenant_a',
            'ledger_account_id' => $this->receivableAccount->id,
            'sub_ledger_id' => $customerSubLedger->id,
            'transaction_date' => now()->subDays(45)->format('Y-m-d'),
            'entry_type' => 'debit',
            'amount' => 250.00,
            'narration' => 'Invoice 2',
        ]);

        $dto = new OutstandingReportQueryDto(
            type: 'receivable',
            date: now()->format('Y-m-d'),
        );

        $action = new GetOutstandingReportAction($this->accountingRepository);
        $result = $action->run($dto);

        $this->assertCount(1, $result['subLedgers']);
        $sub = $result['subLedgers']->first();
        $this->assertEquals(200.00, $sub->ageing['current']);
        $this->assertEquals(250.00, $sub->ageing['days30']);
    }

    public function test_09_tenant_isolation(): void
    {
        // Add transaction in Tenant A
        LedgerTransaction::create([
            'tenant_id' => 'tenant_a',
            'ledger_account_id' => $this->cashAccount->id,
            'transaction_date' => '2026-08-10',
            'entry_type' => 'debit',
            'amount' => 999.00,
            'narration' => 'Tenant A Secret Tx',
        ]);

        // Switch to Tenant B
        tenancy()->initialize($this->tenantB);

        $tenantBCash = LedgerAccount::create([
            'tenant_id' => 'tenant_b',
            'account_group_id' => null,
            'name' => 'Tenant B Cash',
            'code' => '1001-B',
            'type' => 'asset',
            'balance_type' => 'debit',
            'opening_balance' => 50.00,
            'current_balance' => 50.00,
        ]);

        $dto = new LedgerStatementQueryDto(
            ledgerAccountId: $tenantBCash->id,
            dateFrom: '2026-08-01',
            dateTo: '2026-08-31',
        );

        $action = new GetLedgerStatementAction($this->accountingRepository);
        $result = $action->run($dto);

        // Tenant B should see only its opening balance of 50 and 0 transactions
        $this->assertEquals(50.00, $result['openingBalance']);
        $this->assertCount(0, $result['transactions']);
    }

    public function test_10_json_api_responses(): void
    {
        $this->actingAs($this->accountant);

        // Ledger Statement JSON
        $req1 = Request::create('/api/accounting/reports/ledger-statement', 'GET', [
            'ledger_account_id' => $this->cashAccount->id,
            'date_from' => '2026-08-01',
            'date_to' => '2026-08-31',
        ]);
        $req1->headers->set('Accept', 'application/json');
        $formReq1 = LedgerStatementRequest::createFrom($req1);
        $formReq1->setUserResolver(fn () => $this->accountant);
        $resp1 = $this->controller->ledgerStatement($formReq1, new GetLedgerStatementAction($this->accountingRepository));
        $this->assertEquals(200, $resp1->getStatusCode());
        $json1 = json_decode($resp1->getContent(), true);
        $this->assertTrue($json1['success']);
        $this->assertEquals(1000.00, $json1['data']['opening_balance']);

        // Trial Balance JSON
        $req2 = Request::create('/api/accounting/reports/trial-balance', 'GET', ['date' => '2026-08-31']);
        $req2->headers->set('Accept', 'application/json');
        $formReq2 = TrialBalanceRequest::createFrom($req2);
        $formReq2->setUserResolver(fn () => $this->accountant);
        $resp2 = $this->controller->trialBalance($formReq2, new GetTrialBalanceAction($this->accountingRepository));
        $this->assertEquals(200, $resp2->getStatusCode());
        $json2 = json_decode($resp2->getContent(), true);
        $this->assertTrue($json2['success']);
        $this->assertEquals(6200.00, $json2['data']['totalDebit']);
    }

    public function test_11_balance_sheet_equation_remains_balanced_authoritatively(): void
    {
        $dto = new BalanceSheetQueryDto(date: '2026-08-31');
        $action = new GetBalanceSheetAction($this->accountingRepository);
        $result = $action->run($dto, true, true);

        // Assets = Liabilities + Equity
        $this->assertEquals($result['totalAssets'], round($result['totalLiabilities'] + $result['totalEquity'], 2));
        $this->assertTrue($result['isBalanced']);
        $this->assertEquals(0.00, $result['difference']);
    }

    public function test_12_income_statement_operating_expenses_with_cost_in_name_not_treated_as_cogs(): void
    {
        $transportCostAccount = LedgerAccount::create([
            'tenant_id' => 'tenant_a',
            'account_group_id' => null,
            'name' => 'Transport Cost',
            'code' => '5099',
            'type' => 'expense',
            'balance_type' => 'debit',
            'opening_balance' => 0.00,
            'current_balance' => 0.00,
            'is_active' => true,
        ]);

        $voucher = Voucher::create([
            'tenant_id' => 'tenant_a',
            'voucher_number' => 'JV-2026-EXP-COST',
            'voucher_type' => 'journal',
            'voucher_date' => '2026-08-25',
            'total_amount' => 200.00,
            'status' => 'posted',
        ]);

        LedgerTransaction::create([
            'tenant_id' => 'tenant_a',
            'ledger_account_id' => $transportCostAccount->id,
            'voucher_id' => $voucher->id,
            'transaction_date' => '2026-08-25',
            'entry_type' => 'debit',
            'amount' => 200.00,
            'narration' => 'Transport Cost payment',
        ]);

        LedgerTransaction::create([
            'tenant_id' => 'tenant_a',
            'ledger_account_id' => $this->cashAccount->id,
            'voucher_id' => $voucher->id,
            'transaction_date' => '2026-08-25',
            'entry_type' => 'credit',
            'amount' => 200.00,
            'narration' => 'Transport Cost payment',
        ]);

        $dto = new IncomeStatementQueryDto(
            dateFrom: '2026-08-01',
            dateTo: '2026-08-31',
        );

        $action = new GetIncomeStatementAction($this->accountingRepository);
        $result = $action->run($dto);

        // Transport Cost should be in operating expenses (totalExpenses), NOT in cogs (totalCogs)
        $this->assertEquals(0.00, $result['totalCogs']);
        $this->assertEquals(200.00, $result['totalExpenses']);
        $this->assertCount(1, $result['expenses']);
        $this->assertEquals('Transport Cost', $result['expenses']->first()['account']->name);
    }
}
