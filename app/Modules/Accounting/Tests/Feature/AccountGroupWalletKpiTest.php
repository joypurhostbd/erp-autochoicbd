<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Tests\Feature;

use App\Modules\Accounting\Actions\GetWalletKpiDataAction;
use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Modules\Accounting\Models\AccountGroup;
use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\Accounting\Repositories\AccountingRepository;
use App\Modules\Accounting\UI\WEB\Controllers\AccountGroupController;
use App\Modules\Identity\Models\User;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Stancl\Tenancy\Events\TenantCreated;
use Stancl\Tenancy\Events\TenantDeleted;
use Tests\TestCase;

class AccountGroupWalletKpiTest extends TestCase
{
    protected AccountingRepositoryInterface $accountingRepository;

    protected AccountGroupController $controller;

    protected GetWalletKpiDataAction $getWalletKpiDataAction;

    protected User $user;

    protected Tenant $tenantA;

    protected Tenant $tenantB;

    protected AccountGroup $cashGroup;

    protected AccountGroup $bankGroup;

    protected AccountGroup $curAssetGroup;

    protected LedgerAccount $mainCash;

    protected LedgerAccount $pettyCash;

    protected LedgerAccount $bracBank;

    protected LedgerAccount $bkashWallet;

    protected LedgerAccount $nagadWallet;

    protected function setUp(): void
    {
        parent::setUp();

        config(['tenancy.bootstrappers' => []]);
        Event::forget(TenantCreated::class);
        Event::forget(TenantDeleted::class);

        $this->createCentralTenantsTable();
        $this->createTenantTables();

        $this->tenantA = Tenant::create(['id' => 'tenant_kpi_a']);
        $this->tenantB = Tenant::create(['id' => 'tenant_kpi_b']);

        tenancy()->initialize($this->tenantA);

        $this->accountingRepository = new AccountingRepository;
        $this->app->instance(AccountingRepositoryInterface::class, $this->accountingRepository);

        $this->getWalletKpiDataAction = new GetWalletKpiDataAction($this->accountingRepository);
        $this->controller = new AccountGroupController;

        $this->setupTestData();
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

        $create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('key')->unique();
            $t->text('value')->nullable();
            $t->string('type')->default('string');
            $t->string('group')->default('general');
            $t->text('description')->nullable();
            $t->timestamps();
        });

        $create('account_groups', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('code')->unique();
            $t->string('name');
            $t->text('description')->nullable();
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
            $t->string('code')->unique();
            $t->string('name');
            $t->text('description')->nullable();
            $t->string('type');
            $t->string('balance_type')->default('debit');
            $t->decimal('opening_balance', 15, 2)->default(0);
            $t->decimal('current_balance', 15, 2)->default(0);
            $t->boolean('is_tax_related')->default(false);
            $t->boolean('is_system')->default(false);
            $t->boolean('is_active')->default(true);
            $t->boolean('is_control_account')->default(false);
            $t->integer('sort_order')->default(0);
            $t->timestamps();
            $t->softDeletes();
        });

        $create('ledger_transactions', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->unsignedBigInteger('ledger_account_id');
            $t->unsignedBigInteger('sub_ledger_id')->nullable();
            $t->unsignedBigInteger('voucher_id')->nullable();
            $t->unsignedBigInteger('voucher_entry_id')->nullable();
            $t->date('transaction_date');
            $t->string('entry_type');
            $t->decimal('amount', 15, 2);
            $t->decimal('balance_after', 15, 2)->nullable();
            $t->string('narration')->nullable();
            $t->string('reference')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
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

    protected function setupTestData(): void
    {
        $this->user = User::create([
            'tenant_id' => 'tenant_kpi_a',
            'name' => 'Admin User',
            'email' => 'admin@maccpro.test',
            'password' => bcrypt('secret'),
        ]);

        $this->actingAs($this->user);

        // Create Groups
        $this->curAssetGroup = AccountGroup::create([
            'tenant_id' => 'tenant_kpi_a',
            'code' => 'CUR_ASSET',
            'name' => 'Current Assets',
            'type' => 'asset',
            'is_system' => true,
        ]);

        $this->cashGroup = AccountGroup::create([
            'tenant_id' => 'tenant_kpi_a',
            'code' => 'CASH',
            'name' => 'Cash in Hand',
            'type' => 'asset',
            'parent_id' => $this->curAssetGroup->id,
            'is_system' => true,
        ]);

        $this->bankGroup = AccountGroup::create([
            'tenant_id' => 'tenant_kpi_a',
            'code' => 'BANK',
            'name' => 'Bank Accounts',
            'type' => 'asset',
            'parent_id' => $this->curAssetGroup->id,
            'is_system' => true,
        ]);

        // Create Accounts with specific balances
        $this->mainCash = LedgerAccount::create([
            'tenant_id' => 'tenant_kpi_a',
            'account_group_id' => $this->cashGroup->id,
            'code' => 'CASH001',
            'name' => 'Main Cash Drawer',
            'type' => 'asset',
            'balance_type' => 'debit',
            'current_balance' => 25000.00,
            'is_active' => true,
        ]);

        $this->pettyCash = LedgerAccount::create([
            'tenant_id' => 'tenant_kpi_a',
            'account_group_id' => $this->cashGroup->id,
            'code' => 'CASH002',
            'name' => 'Petty Cash',
            'type' => 'asset',
            'balance_type' => 'debit',
            'current_balance' => 5000.00,
            'is_active' => true,
        ]);

        $this->bracBank = LedgerAccount::create([
            'tenant_id' => 'tenant_kpi_a',
            'account_group_id' => $this->bankGroup->id,
            'code' => 'BANK001',
            'name' => 'BRAC Bank Corporate',
            'type' => 'asset',
            'balance_type' => 'debit',
            'current_balance' => 150000.00,
            'is_active' => true,
        ]);

        $this->bkashWallet = LedgerAccount::create([
            'tenant_id' => 'tenant_kpi_a',
            'account_group_id' => $this->curAssetGroup->id,
            'code' => 'MFS001',
            'name' => 'bKash Merchant Wallet',
            'type' => 'asset',
            'balance_type' => 'debit',
            'current_balance' => 35000.00,
            'is_active' => true,
        ]);

        $this->nagadWallet = LedgerAccount::create([
            'tenant_id' => 'tenant_kpi_a',
            'account_group_id' => $this->curAssetGroup->id,
            'code' => 'MFS002',
            'name' => 'Nagad Business Account',
            'type' => 'asset',
            'balance_type' => 'debit',
            'current_balance' => 15000.00,
            'is_active' => true,
        ]);
    }

    public function test_01_wallet_kpi_action_returns_correct_aggregates(): void
    {
        $kpi = $this->getWalletKpiDataAction->run();

        $this->assertIsArray($kpi);
        $this->assertEquals(5, $kpi['wallets_count']);

        // Cash: 25,000 + 5,000 = 30,000
        $this->assertEquals(30000.00, $kpi['total_cash_balance']);

        // Bank: 150,000
        $this->assertEquals(150000.00, $kpi['total_bank_balance']);

        // Mobile Banking: 35,000 + 15,000 = 50,000
        $this->assertEquals(50000.00, $kpi['total_mobile_banking_balance']);

        // Total Liquid: 30,000 + 150,000 + 50,000 = 230,000
        $this->assertEquals(230000.00, $kpi['total_liquid_balance']);
        $this->assertEquals(5, $kpi['positive_wallets_count']);
    }

    public function test_02_wallet_kpi_categorizes_mobile_wallets_accurately(): void
    {
        $kpi = $this->getWalletKpiDataAction->run();
        $wallets = $kpi['wallets'];

        $bkash = $wallets->firstWhere('code', 'MFS001');
        $this->assertNotNull($bkash);
        $this->assertEquals('mobile_banking', $bkash['category']);
        $this->assertEquals('Mobile Banking', $bkash['category_label']);

        $brac = $wallets->firstWhere('code', 'BANK001');
        $this->assertNotNull($brac);
        $this->assertEquals('bank', $brac['category']);

        $mainCash = $wallets->firstWhere('code', 'CASH001');
        $this->assertNotNull($mainCash);
        $this->assertEquals('cash', $mainCash['category']);
    }

    public function test_03_account_group_controller_index_passes_wallet_kpi_to_view(): void
    {
        $request = Request::create('/account-groups', 'GET');
        $response = $this->controller->index($request, $this->getWalletKpiDataAction);

        $this->assertInstanceOf(View::class, $response);
        $viewData = $response->getData();

        $this->assertArrayHasKey('walletKpi', $viewData);
        $this->assertArrayHasKey('groups', $viewData);
        $this->assertArrayHasKey('stats', $viewData);
        $this->assertEquals(230000.00, $viewData['walletKpi']['total_liquid_balance']);
    }

    public function test_04_tenant_isolation_on_wallet_kpi(): void
    {
        // Switch to tenant B
        tenancy()->initialize($this->tenantB);

        $kpiTenantB = $this->getWalletKpiDataAction->run();
        $this->assertEquals(0, $kpiTenantB['wallets_count']);
        $this->assertEquals(0.00, $kpiTenantB['total_liquid_balance']);

        // Create wallet in Tenant B
        $tenantBCashGroup = AccountGroup::create([
            'tenant_id' => 'tenant_kpi_b',
            'code' => 'CASH_B',
            'name' => 'Cash Tenant B',
            'type' => 'asset',
            'is_system' => true,
        ]);

        LedgerAccount::create([
            'tenant_id' => 'tenant_kpi_b',
            'account_group_id' => $tenantBCashGroup->id,
            'code' => 'CASH_B_01',
            'name' => 'Tenant B Cash',
            'type' => 'asset',
            'balance_type' => 'debit',
            'current_balance' => 9999.00,
            'is_active' => true,
        ]);

        $kpiTenantBAfter = $this->getWalletKpiDataAction->run();
        $this->assertEquals(1, $kpiTenantBAfter['wallets_count']);
        $this->assertEquals(9999.00, $kpiTenantBAfter['total_liquid_balance']);

        // Switch back to Tenant A
        tenancy()->initialize($this->tenantA);
        $kpiTenantA = $this->getWalletKpiDataAction->run();
        $this->assertEquals(5, $kpiTenantA['wallets_count']);
        $this->assertEquals(230000.00, $kpiTenantA['total_liquid_balance']);
    }
}
