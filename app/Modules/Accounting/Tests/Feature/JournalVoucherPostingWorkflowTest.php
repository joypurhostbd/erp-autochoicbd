<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Tests\Feature;

use App\Modules\Accounting\Actions\PostVoucherAction;
use App\Modules\Accounting\Actions\ReverseVoucherAction;
use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Modules\Accounting\Dtos\PostVoucherDto;
use App\Modules\Accounting\Dtos\ReverseVoucherDto;
use App\Modules\Accounting\Events\VoucherPostedEvent;
use App\Modules\Accounting\Events\VoucherReversedEvent;
use App\Modules\Accounting\Models\AccountingAuditLog;
use App\Modules\Accounting\Models\AccountingYear;
use App\Modules\Accounting\Models\Expense;
use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\Accounting\Models\LedgerTransaction;
use App\Modules\Accounting\Models\Voucher;
use App\Modules\Accounting\Models\VoucherEntry;
use App\Modules\Accounting\Repositories\AccountingRepository;
use App\Modules\Accounting\Requests\PostVoucherRequest;
use App\Modules\Accounting\Requests\ReverseVoucherRequest;
use App\Modules\Accounting\UI\WEB\Controllers\VoucherController;
use App\Modules\Identity\Models\Permission;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Stancl\Tenancy\Events\TenantCreated;
use Stancl\Tenancy\Events\TenantDeleted;
use Tests\TestCase;

class JournalVoucherPostingWorkflowTest extends TestCase
{
    protected AccountingRepositoryInterface $accountingRepository;

    protected PostVoucherAction $postVoucherAction;

    protected ReverseVoucherAction $reverseVoucherAction;

    protected User $accountant;

    protected User $unauthorizedUser;

    protected Tenant $tenantA;

    protected Tenant $tenantB;

    protected LedgerAccount $cashAccount;

    protected LedgerAccount $salesAccount;

    protected LedgerAccount $expenseAccount;

    protected LedgerAccount $receivableAccount;

    protected LedgerAccount $payableAccount;

    protected function setUp(): void
    {
        parent::setUp();

        config(['tenancy.bootstrappers' => []]);
        Event::forget(TenantCreated::class);
        Event::forget(TenantDeleted::class);
        Event::forget(JobProcessing::class);
        Event::forget(JobProcessed::class);

        $this->createCentralTenantsTable();
        $this->createTenantTables();

        $this->tenantA = Tenant::create(['id' => 'tenant_a']);
        $this->tenantB = Tenant::create(['id' => 'tenant_b']);

        tenancy()->initialize($this->tenantA);

        $this->accountingRepository = new AccountingRepository;
        $this->app->instance(AccountingRepositoryInterface::class, $this->accountingRepository);

        $this->postVoucherAction = new PostVoucherAction($this->accountingRepository);
        $this->reverseVoucherAction = new ReverseVoucherAction($this->accountingRepository);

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
            $t->string('code')->nullable();
            $t->string('name');
            $t->string('type');
            $t->unsignedBigInteger('parent_id')->nullable();
            $t->boolean('is_active')->default(true);
            $t->softDeletes();
            $t->timestamps();
        });

        $create('ledger_accounts', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->unsignedBigInteger('account_group_id')->nullable();
            $t->string('code')->nullable();
            $t->string('name');
            $t->text('description')->nullable();
            $t->string('type'); // asset, liability, equity, revenue, expense
            $t->string('balance_type'); // debit, credit
            $t->decimal('opening_balance', 15, 2)->default(0);
            $t->decimal('current_balance', 15, 2)->default(0);
            $t->boolean('is_tax_related')->default(false);
            $t->boolean('is_system')->default(false);
            $t->boolean('is_active')->default(true);
            $t->boolean('is_control_account')->default(false);
            $t->integer('sort_order')->default(0);
            $t->softDeletes();
            $t->timestamps();
        });

        $create('sub_ledgers', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->unsignedBigInteger('ledger_account_id');
            $t->string('name');
            $t->string('code')->nullable();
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
            $t->string('idempotency_token')->nullable();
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
            $t->string('reference')->nullable();
            $t->integer('sort_order')->default(0);
            $t->timestamps();
        });

        $create('ledger_transactions', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->unsignedBigInteger('voucher_id')->nullable();
            $t->unsignedBigInteger('voucher_entry_id')->nullable();
            $t->unsignedBigInteger('ledger_account_id');
            $t->unsignedBigInteger('sub_ledger_id')->nullable();
            $t->date('transaction_date');
            $t->string('entry_type'); // debit, credit
            $t->decimal('amount', 15, 2);
            $t->decimal('balance_after', 15, 2)->nullable();
            $t->text('narration')->nullable();
            $t->string('reference')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        $create('accounting_years', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('year_name');
            $t->date('start_date');
            $t->date('end_date');
            $t->boolean('is_current')->default(false);
            $t->boolean('is_locked')->default(false);
            $t->unsignedBigInteger('closed_by')->nullable();
            $t->timestamp('closed_at')->nullable();
            $t->text('closing_notes')->nullable();
            $t->timestamps();
        });

        $create('accounting_audit_logs', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('action_type');
            $t->string('model_type')->nullable();
            $t->unsignedBigInteger('model_id')->nullable();
            $t->string('field_name')->nullable();
            $t->text('old_value')->nullable();
            $t->text('new_value')->nullable();
            $t->string('ip_address')->nullable();
            $t->text('user_agent')->nullable();
            $t->text('description')->nullable();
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

        $create('processed_events', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('event_id')->unique();
            $t->string('event_type');
            $t->string('aggregate_type')->nullable();
            $t->string('aggregate_id')->nullable();
            $t->timestamp('processed_at')->nullable();
            $t->timestamps();
        });
    }

    protected function setupUsersAndAccounts(): void
    {
        $this->accountant = User::create([
            'tenant_id' => 'tenant_a',
            'name' => 'Chief Accountant',
            'email' => 'accountant@example.com',
            'password' => bcrypt('secret'),
            'is_super_admin' => false,
        ]);

        $role = Role::create([
            'tenant_id' => 'tenant_a',
            'name' => 'Accountant Role',
            'slug' => 'accountant',
        ]);

        $permView = Permission::create(['tenant_id' => 'tenant_a', 'name' => 'View Accounting', 'slug' => 'accounting.view']);
        $permPost = Permission::create(['tenant_id' => 'tenant_a', 'name' => 'Post Accounting', 'slug' => 'accounting.post']);
        $permCreate = Permission::create(['tenant_id' => 'tenant_a', 'name' => 'Create Accounting', 'slug' => 'accounting.create']);

        $role->permissions()->attach([$permView->id, $permPost->id, $permCreate->id]);
        $this->accountant->roles()->attach($role->id);

        $this->unauthorizedUser = User::create([
            'tenant_id' => 'tenant_a',
            'name' => 'Unauthorized User',
            'email' => 'unauth@example.com',
            'password' => bcrypt('secret'),
            'is_super_admin' => false,
        ]);

        // Create Accounts for Tenant A
        $this->cashAccount = LedgerAccount::create([
            'tenant_id' => 'tenant_a',
            'code' => '1001',
            'name' => 'Cash in Hand',
            'type' => 'asset',
            'balance_type' => 'debit',
            'opening_balance' => 1000.00,
            'current_balance' => 1000.00,
            'is_active' => true,
        ]);

        $this->salesAccount = LedgerAccount::create([
            'tenant_id' => 'tenant_a',
            'code' => '4001',
            'name' => 'Sales Revenue',
            'type' => 'revenue',
            'balance_type' => 'credit',
            'opening_balance' => 0.00,
            'current_balance' => 0.00,
            'is_active' => true,
        ]);

        $this->expenseAccount = LedgerAccount::create([
            'tenant_id' => 'tenant_a',
            'code' => '5001',
            'name' => 'Office Rent Expense',
            'type' => 'expense',
            'balance_type' => 'debit',
            'opening_balance' => 0.00,
            'current_balance' => 0.00,
            'is_active' => true,
        ]);

        $this->receivableAccount = LedgerAccount::create([
            'tenant_id' => 'tenant_a',
            'code' => '1002',
            'name' => 'Accounts Receivable',
            'type' => 'asset',
            'balance_type' => 'debit',
            'opening_balance' => 0.00,
            'current_balance' => 0.00,
            'is_active' => true,
        ]);

        $this->payableAccount = LedgerAccount::create([
            'tenant_id' => 'tenant_a',
            'code' => '2001',
            'name' => 'Accounts Payable',
            'type' => 'liability',
            'balance_type' => 'credit',
            'opening_balance' => 0.00,
            'current_balance' => 0.00,
            'is_active' => true,
        ]);

        $this->actingAs($this->accountant);
    }

    // =========================================================================
    // SECTION 30 — TEST MATRIX: JOURNAL POSTING
    // =========================================================================

    public function test_1_valid_balanced_journal_posts_successfully(): void
    {
        Event::fake([VoucherPostedEvent::class]);

        $dto = new PostVoucherDto(
            voucher_type: 'journal',
            voucher_date: '2026-08-19',
            entries: [
                ['ledger_account_id' => $this->expenseAccount->id, 'entry_type' => 'debit', 'amount' => 500.00],
                ['ledger_account_id' => $this->cashAccount->id, 'entry_type' => 'credit', 'amount' => 500.00],
            ],
            narration: 'Office Rent Payment',
            reference_number: 'REF-RENT-001'
        );

        $voucher = $this->postVoucherAction->run($dto);

        $this->assertInstanceOf(Voucher::class, $voucher);
        $this->assertSame('posted', $voucher->status);
        $this->assertEquals(500.00, (float) $voucher->total_amount);
        $this->assertNotNull($voucher->posted_at);
        $this->assertSame($this->accountant->id, $voucher->posted_by);

        Event::assertDispatched(VoucherPostedEvent::class, function ($e) use ($voucher) {
            return $e->voucher->id === $voucher->id;
        });
    }

    public function test_2_unbalanced_journal_rejection(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Accounting integrity violation: Total Debit (500.00) does not equal Total Credit (499.00).');

        $dto = new PostVoucherDto(
            voucher_type: 'journal',
            voucher_date: '2026-08-19',
            entries: [
                ['ledger_account_id' => $this->expenseAccount->id, 'entry_type' => 'debit', 'amount' => 500.00],
                ['ledger_account_id' => $this->cashAccount->id, 'entry_type' => 'credit', 'amount' => 499.00],
            ],
        );

        $this->postVoucherAction->run($dto);
    }

    public function test_3_debit_only_invalid_journal_rejection(): void
    {
        $this->expectException(RuntimeException::class);

        $dto = new PostVoucherDto(
            voucher_type: 'journal',
            voucher_date: '2026-08-19',
            entries: [
                ['ledger_account_id' => $this->expenseAccount->id, 'entry_type' => 'debit', 'amount' => 200.00],
                ['ledger_account_id' => $this->cashAccount->id, 'entry_type' => 'debit', 'amount' => 200.00],
            ],
        );

        $this->postVoucherAction->run($dto);
    }

    public function test_4_credit_only_invalid_journal_rejection(): void
    {
        $this->expectException(RuntimeException::class);

        $dto = new PostVoucherDto(
            voucher_type: 'journal',
            voucher_date: '2026-08-19',
            entries: [
                ['ledger_account_id' => $this->salesAccount->id, 'entry_type' => 'credit', 'amount' => 300.00],
                ['ledger_account_id' => $this->payableAccount->id, 'entry_type' => 'credit', 'amount' => 300.00],
            ],
        );

        $this->postVoucherAction->run($dto);
    }

    public function test_5_negative_debit_rejection(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid line amount: each entry amount must be greater than zero.');

        $dto = new PostVoucherDto(
            voucher_type: 'journal',
            voucher_date: '2026-08-19',
            entries: [
                ['ledger_account_id' => $this->expenseAccount->id, 'entry_type' => 'debit', 'amount' => -100.00],
                ['ledger_account_id' => $this->cashAccount->id, 'entry_type' => 'credit', 'amount' => -100.00],
            ],
        );

        $this->postVoucherAction->run($dto);
    }

    public function test_6_negative_credit_rejection(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid line amount: each entry amount must be greater than zero.');

        $dto = new PostVoucherDto(
            voucher_type: 'journal',
            voucher_date: '2026-08-19',
            entries: [
                ['ledger_account_id' => $this->expenseAccount->id, 'entry_type' => 'debit', 'amount' => 100.00],
                ['ledger_account_id' => $this->cashAccount->id, 'entry_type' => 'credit', 'amount' => -100.00],
            ],
        );

        $this->postVoucherAction->run($dto);
    }

    public function test_7_invalid_entry_type_rejection(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("Invalid entry type 'invalid_type': must be either 'debit' or 'credit'.");

        $dto = new PostVoucherDto(
            voucher_type: 'journal',
            voucher_date: '2026-08-19',
            entries: [
                ['ledger_account_id' => $this->expenseAccount->id, 'entry_type' => 'invalid_type', 'amount' => 100.00],
                ['ledger_account_id' => $this->cashAccount->id, 'entry_type' => 'credit', 'amount' => 100.00],
            ],
        );

        $this->postVoucherAction->run($dto);
    }

    public function test_8_zero_line_rejection(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid line amount: each entry amount must be greater than zero.');

        $dto = new PostVoucherDto(
            voucher_type: 'journal',
            voucher_date: '2026-08-19',
            entries: [
                ['ledger_account_id' => $this->expenseAccount->id, 'entry_type' => 'debit', 'amount' => 0.00],
                ['ledger_account_id' => $this->cashAccount->id, 'entry_type' => 'credit', 'amount' => 0.00],
            ],
        );

        $this->postVoucherAction->run($dto);
    }

    public function test_9_invalid_account_rejection(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Ledger account ID 999999 not found.');

        $dto = new PostVoucherDto(
            voucher_type: 'journal',
            voucher_date: '2026-08-19',
            entries: [
                ['ledger_account_id' => 999999, 'entry_type' => 'debit', 'amount' => 100.00],
                ['ledger_account_id' => $this->cashAccount->id, 'entry_type' => 'credit', 'amount' => 100.00],
            ],
        );

        $this->postVoucherAction->run($dto);
    }

    public function test_10_inactive_account_rejection(): void
    {
        $inactiveAccount = LedgerAccount::create([
            'tenant_id' => 'tenant_a',
            'code' => '5099',
            'name' => 'Inactive Account',
            'type' => 'expense',
            'balance_type' => 'debit',
            'is_active' => false,
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('is inactive and cannot be used for posting.');

        $dto = new PostVoucherDto(
            voucher_type: 'journal',
            voucher_date: '2026-08-19',
            entries: [
                ['ledger_account_id' => $inactiveAccount->id, 'entry_type' => 'debit', 'amount' => 100.00],
                ['ledger_account_id' => $this->cashAccount->id, 'entry_type' => 'credit', 'amount' => 100.00],
            ],
        );

        $this->postVoucherAction->run($dto);
    }

    public function test_11_cross_tenant_account_rejection(): void
    {
        $tenantBAccount = LedgerAccount::create([
            'tenant_id' => 'tenant_b',
            'code' => '1001-B',
            'name' => 'Tenant B Cash',
            'type' => 'asset',
            'balance_type' => 'debit',
            'is_active' => true,
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('does not belong to the active tenant.');

        $dto = new PostVoucherDto(
            voucher_type: 'journal',
            voucher_date: '2026-08-19',
            entries: [
                ['ledger_account_id' => $this->expenseAccount->id, 'entry_type' => 'debit', 'amount' => 100.00],
                ['ledger_account_id' => $tenantBAccount->id, 'entry_type' => 'credit', 'amount' => 100.00],
            ],
        );

        $this->postVoucherAction->run($dto);
    }

    public function test_14_closed_locked_fiscal_period_rejection(): void
    {
        // Create a locked accounting year
        AccountingYear::create([
            'tenant_id' => 'tenant_a',
            'year_name' => 'FY 2025',
            'start_date' => '2025-01-01',
            'end_date' => '2025-12-31',
            'is_current' => false,
            'is_locked' => true,
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("Cannot post voucher to locked fiscal period 'FY 2025' for date 2025-06-15.");

        $dto = new PostVoucherDto(
            voucher_type: 'journal',
            voucher_date: '2025-06-15',
            entries: [
                ['ledger_account_id' => $this->expenseAccount->id, 'entry_type' => 'debit', 'amount' => 150.00],
                ['ledger_account_id' => $this->cashAccount->id, 'entry_type' => 'credit', 'amount' => 150.00],
            ],
        );

        $this->postVoucherAction->run($dto);
    }

    public function test_18_ledger_transaction_creation(): void
    {
        $dto = new PostVoucherDto(
            voucher_type: 'journal',
            voucher_date: '2026-08-19',
            entries: [
                ['ledger_account_id' => $this->expenseAccount->id, 'entry_type' => 'debit', 'amount' => 250.00, 'narration' => 'Rent expense line'],
                ['ledger_account_id' => $this->cashAccount->id, 'entry_type' => 'credit', 'amount' => 250.00, 'narration' => 'Cash credit line'],
            ],
            narration: 'Rent Voucher',
            reference_number: 'VOU-REF-18'
        );

        $voucher = $this->postVoucherAction->run($dto);

        $transactions = LedgerTransaction::where('voucher_id', $voucher->id)->get();
        $this->assertCount(2, $transactions);

        $debitTx = $transactions->firstWhere('entry_type', 'debit');
        $creditTx = $transactions->firstWhere('entry_type', 'credit');

        $this->assertEquals(250.00, (float) $debitTx->amount);
        $this->assertSame($this->expenseAccount->id, $debitTx->ledger_account_id);
        $this->assertSame('tenant_a', $debitTx->tenant_id);

        $this->assertEquals(250.00, (float) $creditTx->amount);
        $this->assertSame($this->cashAccount->id, $creditTx->ledger_account_id);
        $this->assertSame('tenant_a', $creditTx->tenant_id);
    }

    public function test_19_account_balance_updated_atomically(): void
    {
        // Initial cash balance = 1000.00 (debit nature)
        // Initial expense balance = 0.00 (debit nature)

        $dto = new PostVoucherDto(
            voucher_type: 'payment',
            voucher_date: '2026-08-19',
            entries: [
                ['ledger_account_id' => $this->expenseAccount->id, 'entry_type' => 'debit', 'amount' => 300.00],
                ['ledger_account_id' => $this->cashAccount->id, 'entry_type' => 'credit', 'amount' => 300.00],
            ],
        );

        $this->postVoucherAction->run($dto);

        $this->expenseAccount->refresh();
        $this->cashAccount->refresh();

        // Expense (debit type + debit entry) -> 0 + 300 = 300
        $this->assertEquals(300.00, (float) $this->expenseAccount->current_balance);
        // Cash (debit type + credit entry) -> 1000 - 300 = 700
        $this->assertEquals(700.00, (float) $this->cashAccount->current_balance);
    }

    public function test_22_transaction_rollback_on_failure(): void
    {
        $initialVoucherCount = Voucher::count();
        $initialEntryCount = VoucherEntry::count();
        $initialTxCount = LedgerTransaction::count();

        // Pass invalid secondary entry that triggers failure mid-way
        try {
            $dto = new PostVoucherDto(
                voucher_type: 'journal',
                voucher_date: '2026-08-19',
                entries: [
                    ['ledger_account_id' => $this->expenseAccount->id, 'entry_type' => 'debit', 'amount' => 100.00],
                    ['ledger_account_id' => 999999, 'entry_type' => 'credit', 'amount' => 100.00],
                ],
            );
            $this->postVoucherAction->run($dto);
        } catch (\Throwable) {
            // caught
        }

        $this->assertSame($initialVoucherCount, Voucher::count());
        $this->assertSame($initialEntryCount, VoucherEntry::count());
        $this->assertSame($initialTxCount, LedgerTransaction::count());
    }

    public function test_25_accounting_audit_log_recorded(): void
    {
        $dto = new PostVoucherDto(
            voucher_type: 'journal',
            voucher_date: '2026-08-19',
            entries: [
                ['ledger_account_id' => $this->expenseAccount->id, 'entry_type' => 'debit', 'amount' => 120.00],
                ['ledger_account_id' => $this->cashAccount->id, 'entry_type' => 'credit', 'amount' => 120.00],
            ],
        );

        $voucher = $this->postVoucherAction->run($dto);

        $audit = AccountingAuditLog::where('model_id', $voucher->id)
            ->where('action_type', 'post')
            ->first();

        $this->assertNotNull($audit);
        $this->assertStringContainsString($voucher->voucher_number, $audit->description);
    }

    // =========================================================================
    // SECTION 31 — TEST MATRIX: REVERSAL WORKFLOW
    // =========================================================================

    public function test_27_successful_reversal_creates_offsetting_voucher_and_reverses_balances(): void
    {
        Event::fake([VoucherReversedEvent::class]);

        // Step 1: Post original voucher (Debit Rent 400, Credit Cash 400)
        $dto = new PostVoucherDto(
            voucher_type: 'payment',
            voucher_date: '2026-08-19',
            entries: [
                ['ledger_account_id' => $this->expenseAccount->id, 'entry_type' => 'debit', 'amount' => 400.00],
                ['ledger_account_id' => $this->cashAccount->id, 'entry_type' => 'credit', 'amount' => 400.00],
            ],
            narration: 'Original rent payment'
        );
        $originalVoucher = $this->postVoucherAction->run($dto);

        $this->assertEquals(400.00, (float) $this->expenseAccount->fresh()->current_balance);
        $this->assertEquals(600.00, (float) $this->cashAccount->fresh()->current_balance);

        // Step 2: Reverse original voucher
        $reversalDto = new ReverseVoucherDto(
            reason: 'Entered under wrong cost center',
            reversal_date: '2026-08-19'
        );
        $reversalVoucher = $this->reverseVoucherAction->run($originalVoucher, $reversalDto);

        // Assert reversal voucher
        $this->assertInstanceOf(Voucher::class, $reversalVoucher);
        $this->assertSame('posted', $reversalVoucher->status);
        $this->assertSame($originalVoucher->id, $reversalVoucher->reversal_of);
        $this->assertEquals(400.00, (float) $reversalVoucher->total_amount);

        // Assert original voucher marked reversed
        $originalVoucher->refresh();
        $this->assertSame('reversed', $originalVoucher->status);
        $this->assertSame($reversalVoucher->id, $originalVoucher->reversal_of);
        $this->assertNotNull($originalVoucher->reversed_at);

        // Assert reversal entries are swapped (Credit Rent 400, Debit Cash 400)
        $reversalEntries = $reversalVoucher->entries;
        $rentEntry = $reversalEntries->firstWhere('ledger_account_id', $this->expenseAccount->id);
        $cashEntry = $reversalEntries->firstWhere('ledger_account_id', $this->cashAccount->id);

        $this->assertSame('credit', $rentEntry->entry_type);
        $this->assertSame('debit', $cashEntry->entry_type);

        // Assert balances are restored to original state (Expense = 0, Cash = 1000)
        $this->assertEquals(0.00, (float) $this->expenseAccount->fresh()->current_balance);
        $this->assertEquals(1000.00, (float) $this->cashAccount->fresh()->current_balance);

        Event::assertDispatched(VoucherReversedEvent::class);
    }

    public function test_28_reversal_of_draft_voucher_rejection(): void
    {
        $draftVoucher = Voucher::create([
            'tenant_id' => 'tenant_a',
            'voucher_number' => 'VOU-DRAFT-01',
            'voucher_type' => 'journal',
            'voucher_date' => '2026-08-19',
            'total_amount' => 100.00,
            'status' => 'draft',
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("Only posted vouchers can be reversed. Current status: 'draft'.");

        $reversalDto = new ReverseVoucherDto(reason: 'Test');
        $this->reverseVoucherAction->run($draftVoucher, $reversalDto);
    }

    public function test_29_duplicate_reversal_rejection(): void
    {
        $dto = new PostVoucherDto(
            voucher_type: 'journal',
            voucher_date: '2026-08-19',
            entries: [
                ['ledger_account_id' => $this->expenseAccount->id, 'entry_type' => 'debit', 'amount' => 100.00],
                ['ledger_account_id' => $this->cashAccount->id, 'entry_type' => 'credit', 'amount' => 100.00],
            ],
        );
        $voucher = $this->postVoucherAction->run($dto);

        // First reversal succeeds
        $reversalDto = new ReverseVoucherDto(reason: 'First reversal');
        $this->reverseVoucherAction->run($voucher, $reversalDto);

        // Second reversal must fail
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('has already been reversed.');

        $this->reverseVoucherAction->run($voucher->fresh(), new ReverseVoucherDto(reason: 'Second reversal'));
    }

    public function test_30_reversal_in_locked_fiscal_period_rejection(): void
    {
        // Post voucher in 2026
        $dto = new PostVoucherDto(
            voucher_type: 'journal',
            voucher_date: '2026-08-19',
            entries: [
                ['ledger_account_id' => $this->expenseAccount->id, 'entry_type' => 'debit', 'amount' => 100.00],
                ['ledger_account_id' => $this->cashAccount->id, 'entry_type' => 'credit', 'amount' => 100.00],
            ],
        );
        $voucher = $this->postVoucherAction->run($dto);

        // Create locked year for 2024
        AccountingYear::create([
            'tenant_id' => 'tenant_a',
            'year_name' => 'FY 2024',
            'start_date' => '2024-01-01',
            'end_date' => '2024-12-31',
            'is_locked' => true,
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("Cannot reverse voucher in locked fiscal period 'FY 2024'");

        $reversalDto = new ReverseVoucherDto(reason: 'Backdated reversal test', reversal_date: '2024-06-01');
        $this->reverseVoucherAction->run($voucher, $reversalDto);
    }

    public function test_31_immutability_of_posted_vouchers(): void
    {
        $dto = new PostVoucherDto(
            voucher_type: 'journal',
            voucher_date: '2026-08-19',
            entries: [
                ['ledger_account_id' => $this->expenseAccount->id, 'entry_type' => 'debit', 'amount' => 100.00],
                ['ledger_account_id' => $this->cashAccount->id, 'entry_type' => 'credit', 'amount' => 100.00],
            ],
        );
        $voucher = $this->postVoucherAction->run($dto);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('posted/reversed vouchers are immutable.');

        $this->accountingRepository->updateVoucher($voucher, ['narration' => 'Attempted direct mutation']);
    }

    public function test_31b_posted_voucher_deletion_rejected(): void
    {
        $dto = new PostVoucherDto(
            voucher_type: 'journal',
            voucher_date: '2026-08-19',
            entries: [
                ['ledger_account_id' => $this->expenseAccount->id, 'entry_type' => 'debit', 'amount' => 100.00],
                ['ledger_account_id' => $this->cashAccount->id, 'entry_type' => 'credit', 'amount' => 100.00],
            ],
        );
        $voucher = $this->postVoucherAction->run($dto);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('posted/reversed vouchers are immutable.');

        $this->accountingRepository->deleteVoucher($voucher);
    }

    // =========================================================================
    // SECTION 32 — TENANT ISOLATION
    // =========================================================================

    public function test_33_tenant_isolation_cross_tenant_denial(): void
    {
        // Tenant A creates voucher
        $dto = new PostVoucherDto(
            voucher_type: 'journal',
            voucher_date: '2026-08-19',
            entries: [
                ['ledger_account_id' => $this->expenseAccount->id, 'entry_type' => 'debit', 'amount' => 100.00],
                ['ledger_account_id' => $this->cashAccount->id, 'entry_type' => 'credit', 'amount' => 100.00],
            ],
        );
        $voucherTenantA = $this->postVoucherAction->run($dto);

        // Switch to Tenant B
        tenancy()->initialize($this->tenantB);

        // Tenant B searching vouchers should not find Tenant A voucher
        $voucherFound = $this->accountingRepository->findVoucherById($voucherTenantA->id);
        $this->assertNull($voucherFound);

        // Switch back to Tenant A
        tenancy()->initialize($this->tenantA);
        $voucherFoundAgain = $this->accountingRepository->findVoucherById($voucherTenantA->id);
        $this->assertNotNull($voucherFoundAgain);
    }

    public function test_15_backdated_posting_allowed_in_open_period(): void
    {
        $dto = new PostVoucherDto(
            voucher_type: 'journal',
            voucher_date: '2026-01-10',
            entries: [
                ['ledger_account_id' => $this->expenseAccount->id, 'entry_type' => 'debit', 'amount' => 150.00],
                ['ledger_account_id' => $this->cashAccount->id, 'entry_type' => 'credit', 'amount' => 150.00],
            ],
            narration: 'Backdated January Expense'
        );

        $voucher = $this->postVoucherAction->run($dto);

        $this->assertSame('posted', $voucher->status);
        $this->assertEquals('2026-01-10', $voucher->voucher_date->toDateString());
    }

    public function test_16_future_date_posting_allowed_in_open_period(): void
    {
        $dto = new PostVoucherDto(
            voucher_type: 'journal',
            voucher_date: '2026-12-31',
            entries: [
                ['ledger_account_id' => $this->receivableAccount->id, 'entry_type' => 'debit', 'amount' => 200.00],
                ['ledger_account_id' => $this->salesAccount->id, 'entry_type' => 'credit', 'amount' => 200.00],
            ],
            narration: 'Future End of Year Accrual'
        );

        $voucher = $this->postVoucherAction->run($dto);

        $this->assertSame('posted', $voucher->status);
        $this->assertEquals('2026-12-31', $voucher->voucher_date->toDateString());
    }

    public function test_20_post_draft_voucher_workflow(): void
    {
        // 1. Create draft voucher in repository
        $draft = Voucher::create([
            'tenant_id' => 'tenant_a',
            'voucher_number' => 'VOU-DRAFT-20',
            'voucher_type' => 'journal',
            'voucher_date' => '2026-08-19',
            'total_amount' => 350.00,
            'status' => 'draft',
            'created_by' => $this->accountant->id,
        ]);

        VoucherEntry::create([
            'tenant_id' => 'tenant_a',
            'voucher_id' => $draft->id,
            'ledger_account_id' => $this->expenseAccount->id,
            'entry_type' => 'debit',
            'amount' => 350.00,
            'narration' => 'Draft debit line',
        ]);

        VoucherEntry::create([
            'tenant_id' => 'tenant_a',
            'voucher_id' => $draft->id,
            'ledger_account_id' => $this->cashAccount->id,
            'entry_type' => 'credit',
            'amount' => 350.00,
            'narration' => 'Draft credit line',
        ]);

        $initialExpenseBalance = (float) $this->expenseAccount->fresh()->current_balance;
        $initialCashBalance = (float) $this->cashAccount->fresh()->current_balance;

        // 2. Post draft
        $posted = $this->postVoucherAction->postDraft($draft);

        $this->assertSame('posted', $posted->status);
        $this->assertNotNull($posted->posted_at);
        $this->assertSame($this->accountant->id, $posted->posted_by);

        // 3. Assert balances updated
        $this->assertEquals($initialExpenseBalance + 350.00, (float) $this->expenseAccount->fresh()->current_balance);
        $this->assertEquals($initialCashBalance - 350.00, (float) $this->cashAccount->fresh()->current_balance);

        // 4. Assert ledger transactions created
        $txs = LedgerTransaction::where('voucher_id', $draft->id)->get();
        $this->assertCount(2, $txs);
    }

    public function test_21_cannot_post_already_posted_draft_voucher(): void
    {
        $dto = new PostVoucherDto(
            voucher_type: 'journal',
            voucher_date: '2026-08-19',
            entries: [
                ['ledger_account_id' => $this->expenseAccount->id, 'entry_type' => 'debit', 'amount' => 100.00],
                ['ledger_account_id' => $this->cashAccount->id, 'entry_type' => 'credit', 'amount' => 100.00],
            ],
        );
        $voucher = $this->postVoucherAction->run($dto);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("Only draft vouchers can be posted. Current status: 'posted'.");

        $this->postVoucherAction->postDraft($voucher);
    }

    public function test_26_voucher_controller_store_json_response(): void
    {
        $controller = new VoucherController($this->accountingRepository);

        $request = Request::create('/api/accounting/vouchers', 'POST', [
            'voucher_type' => 'journal',
            'voucher_date' => '2026-08-19',
            'entries' => [
                ['ledger_account_id' => $this->expenseAccount->id, 'entry_type' => 'debit', 'amount' => 75.00],
                ['ledger_account_id' => $this->cashAccount->id, 'entry_type' => 'credit', 'amount' => 75.00],
            ],
            'narration' => 'API Controller Posting',
        ]);
        $request->setUserResolver(fn () => $this->accountant);
        $request->headers->set('Accept', 'application/json');

        $formRequest = PostVoucherRequest::createFrom($request);
        $formRequest->setUserResolver(fn () => $this->accountant);
        $formRequest->setContainer($this->app);
        $formRequest->validateResolved();

        $response = $controller->store($formRequest, $this->postVoucherAction);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(201, $response->getStatusCode());
        $data = $response->getData(true);
        $this->assertTrue($data['success']);
        $this->assertSame('posted', $data['data']['status']);
    }

    public function test_26b_voucher_controller_reverse_json_response(): void
    {
        $controller = new VoucherController($this->accountingRepository);

        // First post a voucher
        $dto = new PostVoucherDto(
            voucher_type: 'journal',
            voucher_date: '2026-08-19',
            entries: [
                ['ledger_account_id' => $this->expenseAccount->id, 'entry_type' => 'debit', 'amount' => 80.00],
                ['ledger_account_id' => $this->cashAccount->id, 'entry_type' => 'credit', 'amount' => 80.00],
            ],
        );
        $voucher = $this->postVoucherAction->run($dto);

        $request = Request::create("/api/accounting/vouchers/{$voucher->id}/reverse", 'POST', [
            'reason' => 'Accounting adjustment needed',
            'reversal_date' => '2026-08-19',
        ]);
        $request->setUserResolver(fn () => $this->accountant);
        $request->headers->set('Accept', 'application/json');

        $formRequest = ReverseVoucherRequest::createFrom($request);
        $formRequest->setUserResolver(fn () => $this->accountant);
        $formRequest->setContainer($this->app);
        $formRequest->validateResolved();

        $response = $controller->reverse($formRequest, $voucher, $this->reverseVoucherAction);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(201, $response->getStatusCode());
        $data = $response->getData(true);
        $this->assertTrue($data['success']);
        $this->assertSame('posted', $data['data']['status']);
        $this->assertSame($voucher->id, $data['data']['reversal_of']);
    }

    public function test_26c_voucher_controller_cancel_alias_response(): void
    {
        $controller = new VoucherController($this->accountingRepository);

        // First post a voucher
        $dto = new PostVoucherDto(
            voucher_type: 'journal',
            voucher_date: '2026-08-19',
            entries: [
                ['ledger_account_id' => $this->expenseAccount->id, 'entry_type' => 'debit', 'amount' => 90.00],
                ['ledger_account_id' => $this->cashAccount->id, 'entry_type' => 'credit', 'amount' => 90.00],
            ],
        );
        $voucher = $this->postVoucherAction->run($dto);

        $request = Request::create("/accounting/vouchers/{$voucher->id}/cancel", 'POST', [
            'reason' => 'Cancelled via UI button',
        ]);
        $request->setUserResolver(fn () => $this->accountant);
        $request->headers->set('Accept', 'application/json');

        $response = $controller->cancel($request, $voucher, $this->reverseVoucherAction);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(200, $response->getStatusCode());
        $data = $response->getData(true);
        $this->assertTrue($data['success']);
        $this->assertSame('reversed', $voucher->fresh()->status);
    }
}
