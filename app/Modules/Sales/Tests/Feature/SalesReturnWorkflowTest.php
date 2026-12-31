<?php

declare(strict_types=1);

namespace App\Modules\Sales\Tests\Feature;

use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\Accounting\Models\Voucher;
use App\Modules\Accounting\Models\VoucherEntry;
use App\Modules\Crm\Models\Customer;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Product\Models\Product;
use App\Modules\Sales\Actions\ApproveSalesReturnAction;
use App\Modules\Sales\Actions\CancelSalesReturnAction;
use App\Modules\Sales\Actions\CreateSalesOrderAction;
use App\Modules\Sales\Actions\PosCheckoutAction;
use App\Modules\Sales\Actions\ProcessSalesReturnAction;
use App\Modules\Sales\Actions\QcSalesReturnAction;
use App\Modules\Sales\Actions\ReceiveSalesReturnAction;
use App\Modules\Sales\Actions\RefundSalesReturnAction;
use App\Modules\Sales\Actions\ReverseSalesReturnRefundAction;
use App\Modules\Sales\Contracts\SalesRepositoryInterface;
use App\Modules\Sales\Dtos\ApproveSalesReturnDto;
use App\Modules\Sales\Dtos\CancelSalesReturnDto;
use App\Modules\Sales\Dtos\CreateSalesOrderDto;
use App\Modules\Sales\Dtos\PosCheckoutDto;
use App\Modules\Sales\Dtos\QcSalesReturnDto;
use App\Modules\Sales\Dtos\ReceiveSalesReturnDto;
use App\Modules\Sales\Dtos\RefundSalesReturnDto;
use App\Modules\Sales\Dtos\ReturnSaleDto;
use App\Modules\Sales\Events\SaleReturnedEvent;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderItem;
use App\Modules\Sales\Models\SalesReturn;
use App\Modules\Sales\Models\SalesReturnRefund;
use App\Modules\Sales\Models\StoreCreditTransaction;
use App\Modules\Sales\Policies\SalesReturnPolicy;
use App\Modules\Sales\Services\SalesReturnService;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Events\JobRetryRequested;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Stancl\Tenancy\Events\TenantCreated;
use Stancl\Tenancy\Events\TenantDeleted;
use Tests\TestCase;

/**
 * Executable Sales Return workflow tests.
 *
 * Covers: full/partial return, authorization, tenant isolation, invalid/non-
 * completed sales, excessive quantity, duplicate/idempotent return, rollback,
 * stock restoration, customer balance/refund, double-entry accounting,
 * Debit=Credit, event dispatch, outbox, idempotency and concurrency guard.
 */
class SalesReturnWorkflowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Keep tenancy context usable in tests without real database switching.
        config(['tenancy.bootstrappers' => []]);

        // Disable tenant-provisioning job pipelines (create DB, migrate, seed admin)
        // so that creating a Tenant model only establishes the context.
        Event::forget(TenantCreated::class);
        Event::forget(TenantDeleted::class);

        // The QueueTenancyBootstrapper registers JobProcessing/JobProcessed listeners
        // at app boot. With bootstrappers disabled the queue payload generator never
        // runs, so dispatched jobs carry no tenant_id and the listener would call
        // tenancy()->end(). Unregister them for deterministic tenant-context tests.
        Event::forget(JobProcessing::class);
        Event::forget(JobProcessed::class);
        Event::forget(JobFailed::class);
        Event::forget(JobRetryRequested::class);

        $this->createCentralTenantsTable();
        $this->createTenantTables();
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }
        parent::tearDown();
    }

    // ---------------------------------------------------------------
    // Setup helpers
    // ---------------------------------------------------------------

    protected function createCentralTenantsTable(): void
    {
        Schema::connection('central')->dropIfExists('plans');
        Schema::connection('central')->create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name')->default('Basic');
            $table->string('slug')->default('basic');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::connection('central')->dropIfExists('tenants');
        Schema::connection('central')->create('tenants', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->json('data')->nullable();
            $table->string('plan')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_suspended')->default(false);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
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

        $create('employees', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('name')->nullable();
            $t->string('email')->nullable();
            $t->softDeletes();
            $t->timestamps();
        });

        $create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('name');
            $t->timestamps();
        });

        $create('products', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->unsignedBigInteger('category_id')->nullable();
            $t->string('name');
            $t->string('sku')->unique();
            $t->decimal('cost_price', 15, 2)->default(0);
            $t->decimal('selling_price', 15, 2)->default(0);
            $t->decimal('stock_quantity', 15, 2)->default(0);
            $t->decimal('min_stock_level', 15, 2)->default(0);
            $t->boolean('is_active')->default(true);
            $t->boolean('track_inventory')->default(true);
            $t->string('inventory_method')->default('fifo');
            $t->integer('version')->default(0);
            $t->softDeletes();
            $t->timestamps();
        });

        $create('product_variants', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->unsignedBigInteger('product_id');
            $t->string('name')->nullable();
            $t->string('sku')->nullable();
            $t->decimal('cost', 15, 2)->default(0);
            $t->decimal('price', 15, 2)->default(0);
            $t->timestamps();
        });

        $create('product_serials', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->unsignedBigInteger('product_id');
            $t->string('serial_number')->nullable();
            $t->string('status')->default('available');
            $t->timestamps();
        });

        $create('archived_documents', function (Blueprint $t) {
            $t->id();
            $t->morphs('documentable');
            $t->string('document_type', 50);
            $t->string('document_number', 100);
            $t->string('storage_driver', 50)->default('local');
            $t->string('storage_path')->nullable();
            $t->unsignedBigInteger('file_size_bytes')->default(0);
            $t->string('mime_type', 100)->default('application/pdf');
            $t->string('sha256_hash', 64)->nullable();
            $t->json('metadata')->nullable();
            $t->boolean('is_locked')->default(true);
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        $create('warehouses', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('name');
            $t->string('code')->nullable();
            $t->boolean('is_active')->default(true);
            $t->softDeletes();
            $t->timestamps();
        });

        $create('customers', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('name');
            $t->string('phone')->nullable();
            $t->decimal('due_balance', 15, 2)->default(0);
            $t->decimal('store_credit_balance', 15, 2)->default(0);
            $t->decimal('total_spent', 15, 2)->default(0);
            $t->integer('total_orders')->default(0);
            $t->integer('loyalty_points')->default(0);
            $t->string('loyalty_level')->nullable();
            $t->softDeletes();
            $t->timestamps();
        });

        $create('payments', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->unsignedBigInteger('cash_register_session_id')->nullable();
            $t->unsignedBigInteger('sales_order_id');
            $t->string('payment_number')->nullable();
            $t->decimal('amount', 15, 2)->default(0);
            $t->string('payment_method')->nullable();
            $t->string('status')->nullable();
            $t->string('reference_no')->nullable();
            $t->string('reference_number')->nullable();
            $t->text('notes')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamp('payment_date')->nullable();
            $t->string('transaction_type')->nullable();
            $t->unsignedBigInteger('processed_by')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->unsignedInteger('version')->default(0);
            $t->timestamps();
        });

        $create('sales_orders', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->unsignedBigInteger('cash_register_session_id')->nullable();
            $t->unsignedBigInteger('customer_id')->nullable();
            $t->unsignedBigInteger('warehouse_id')->nullable();
            $t->string('order_number')->nullable();
            $t->date('order_date')->nullable();
            $t->string('order_type')->default('pos');
            $t->string('status')->default('draft');
            $t->decimal('subtotal', 15, 2)->default(0);
            $t->decimal('discount_rate', 10, 2)->default(0);
            $t->decimal('discount_amount', 15, 2)->default(0);
            $t->decimal('coupon_discount', 15, 2)->default(0);
            $t->decimal('tax_rate', 10, 2)->default(0);
            $t->decimal('tax_amount', 15, 2)->default(0);
            $t->decimal('total_amount', 15, 2)->default(0);
            $t->decimal('paid_amount', 15, 2)->default(0);
            $t->decimal('due_amount', 15, 2)->default(0);
            $t->decimal('loyalty_points_used', 15, 2)->default(0);
            $t->decimal('loyalty_points_earned', 15, 2)->default(0);
            $t->boolean('is_loyalty_eligible')->default(true);
            $t->decimal('round_off_amount', 15, 2)->default(0);
            $t->unsignedBigInteger('salesperson_id')->nullable();
            $t->string('salesperson')->nullable();
            $t->string('fulfillment_status')->nullable();
            $t->string('payment_type')->nullable();
            $t->string('discount_type')->nullable();
            $t->decimal('shipping_cost', 15, 2)->default(0);
            $t->timestamp('completed_at')->nullable();
            $t->string('payment_status')->nullable();
            $t->string('payment_method')->nullable();
            $t->unsignedBigInteger('bank_id')->nullable();
            $t->text('notes')->nullable();
            $t->unsignedBigInteger('emi_plan_id')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->integer('version')->default(0);
            $t->softDeletes();
            $t->timestamps();
        });

        $create('emi_plans', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('name')->default('Test EMI');
            $t->integer('months')->default(6);
            $t->decimal('interest_rate', 5, 2)->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        $create('emi_installments', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->unsignedBigInteger('sales_order_id');
            $t->unsignedBigInteger('customer_id')->nullable();
            $t->integer('installment_number')->default(1);
            $t->date('due_date')->nullable();
            $t->decimal('amount', 12, 2)->default(0);
            $t->decimal('paid_amount', 12, 2)->default(0);
            $t->decimal('late_fee', 12, 2)->default(0);
            $t->string('status', 20)->default('pending');
            $t->timestamp('paid_at')->nullable();
            $t->unsignedBigInteger('payment_id')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        $create('sales_order_items', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->unsignedBigInteger('sales_order_id');
            $t->unsignedBigInteger('product_id');
            $t->unsignedBigInteger('variant_id')->nullable();
            $t->unsignedBigInteger('batch_id')->nullable();
            $t->string('product_name')->nullable();
            $t->string('product_sku')->nullable();
            $t->decimal('quantity', 15, 3)->default(0);
            $t->decimal('delivered_quantity', 15, 3)->nullable();
            $t->decimal('backorder_quantity', 15, 3)->nullable();
            $t->decimal('unit_price', 15, 2)->default(0);
            $t->decimal('unit_cost', 15, 2)->default(0);
            $t->decimal('discount_rate', 10, 2)->default(0);
            $t->decimal('discount_amount', 15, 2)->default(0);
            $t->decimal('tax_rate', 10, 2)->default(0);
            $t->decimal('tax_amount', 15, 2)->default(0);
            $t->string('serial_imei')->nullable();
            $t->json('batch_numbers')->nullable();
            $t->text('notes')->nullable();
            $t->decimal('subtotal', 15, 2)->default(0);
            $t->decimal('total_amount', 15, 2)->default(0);
            $t->timestamps();
        });

        $create('sales_returns', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->index();
            $t->string('return_number', 64)->index();
            $t->unsignedBigInteger('sales_order_id');
            $t->unsignedBigInteger('replacement_sales_order_id')->nullable();
            $t->unsignedBigInteger('customer_id')->nullable();
            $t->unsignedBigInteger('warehouse_id');
            $t->string('status', 32)->default('draft');
            $t->string('return_mode', 32)->default('refund');
            $t->string('reason_summary', 255)->nullable();
            $t->text('customer_note')->nullable();
            $t->text('staff_note')->nullable();
            $t->text('qc_note')->nullable();
            $t->decimal('subtotal', 12, 2)->default(0);
            $t->decimal('discount_deduction', 12, 2)->default(0);
            $t->decimal('tax_adjustment', 12, 2)->default(0);
            $t->decimal('restocking_fee', 12, 2)->default(0);
            $t->decimal('net_return_amount', 12, 2)->default(0);
            $t->boolean('is_stock_posted')->default(false);
            $t->timestamp('stock_posted_at')->nullable();
            $t->unsignedBigInteger('stock_posted_by')->nullable();
            $t->string('idempotency_token', 128)->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->unsignedBigInteger('approved_by')->nullable();
            $t->unsignedBigInteger('received_by')->nullable();
            $t->unsignedBigInteger('inspected_by')->nullable();
            $t->unsignedBigInteger('refunded_by')->nullable();
            $t->unsignedBigInteger('cancelled_by')->nullable();
            $t->unsignedBigInteger('rejected_by')->nullable();
            $t->timestamp('approved_at')->nullable();
            $t->timestamp('received_at')->nullable();
            $t->timestamp('inspected_at')->nullable();
            $t->timestamp('refunded_at')->nullable();
            $t->timestamp('cancelled_at')->nullable();
            $t->timestamp('rejected_at')->nullable();
            $t->unsignedBigInteger('restock_voucher_id')->nullable();
            $t->softDeletes();
            $t->timestamps();
        });

        $create('sales_return_items', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->index();
            $t->unsignedBigInteger('sales_return_id');
            $t->unsignedBigInteger('sales_order_item_id');
            $t->unsignedBigInteger('product_id');
            $t->unsignedBigInteger('product_variant_id')->nullable();
            $t->unsignedBigInteger('batch_id')->nullable();
            $t->decimal('unit_price', 12, 2)->default(0);
            $t->decimal('unit_cost', 12, 2)->default(0);
            $t->decimal('return_quantity', 12, 2)->default(0);
            $t->decimal('received_quantity', 12, 2)->default(0);
            $t->decimal('inspected_quantity', 12, 2)->default(0);
            $t->decimal('stock_posted_quantity', 12, 2)->default(0);
            $t->decimal('discount_amount', 12, 2)->default(0);
            $t->decimal('tax_amount', 12, 2)->default(0);
            $t->decimal('line_total', 12, 2)->default(0);
            $t->string('settlement_type', 32)->default('refund');
            $t->string('condition', 32)->nullable();
            $t->string('disposition', 32)->nullable();
            $t->string('serial_imei', 255)->nullable();
            $t->string('return_reason', 255)->nullable();
            $t->timestamps();
        });

        $create('sales_return_refunds', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->index();
            $t->unsignedBigInteger('sales_return_id');
            $t->unsignedBigInteger('original_payment_id')->nullable();
            $t->string('payment_method', 32)->default('cash');
            $t->unsignedBigInteger('bank_id')->nullable();
            $t->unsignedBigInteger('voucher_id')->nullable();
            $t->decimal('amount', 12, 2)->default(0);
            $t->string('reference_no', 128)->nullable();
            $t->string('status', 32)->default('completed');
            $t->unsignedBigInteger('processed_by')->nullable();
            $t->timestamp('processed_at')->nullable();
            $t->string('reversal_reason', 500)->nullable();
            $t->unsignedBigInteger('reversed_by')->nullable();
            $t->timestamp('reversed_at')->nullable();
            $t->unsignedBigInteger('reversal_voucher_id')->nullable();
            $t->timestamps();
        });

        $create('stock_ledgers', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->unsignedBigInteger('product_id');
            $t->unsignedBigInteger('batch_id')->nullable();
            $t->unsignedBigInteger('warehouse_id')->nullable();
            $t->string('transaction_type', 32);
            $t->string('reference_type')->nullable();
            $t->unsignedBigInteger('reference_id')->nullable();
            $t->decimal('quantity', 15, 2)->default(0);
            $t->decimal('unit_cost', 15, 2)->default(0);
            $t->decimal('total_cost', 15, 2)->default(0);
            $t->decimal('balance_quantity', 15, 2)->default(0);
            $t->decimal('balance_cost', 15, 2)->default(0);
            $t->string('inventory_method')->nullable();
            $t->date('transaction_date')->nullable();
            $t->string('notes')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->integer('version')->default(0);
            $t->timestamps();
        });

        $create('batches', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->unsignedBigInteger('product_id')->nullable();
            $t->string('batch_number')->nullable();
            $t->decimal('quantity', 15, 2)->default(0);
            $t->timestamps();
        });

        $create('cash_register_sessions', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('status')->default('open');
            $t->decimal('expected_cash', 15, 2)->default(0);
            $t->timestamps();
        });
        $create('customer_due_transactions', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->unsignedBigInteger('customer_id');
            $t->decimal('amount', 15, 2)->default(0);
            $t->string('type')->nullable();
            $t->string('payment_method')->nullable();
            $t->unsignedBigInteger('payment_bank_id')->nullable();
            $t->string('note')->nullable();
            $t->string('reference_type')->nullable();
            $t->unsignedBigInteger('reference_id')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        $create('customer_store_credit_transactions', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->unsignedBigInteger('customer_id');
            $t->string('type');
            $t->decimal('amount', 15, 2)->default(0);
            $t->decimal('balance_before', 15, 2)->nullable();
            $t->decimal('balance_after', 15, 2)->nullable();
            $t->string('reference_type')->nullable();
            $t->unsignedBigInteger('reference_id')->nullable();
            $t->string('notes')->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        $create('sales_order_refunds', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->unsignedBigInteger('sales_order_id');
            $t->decimal('amount', 15, 2)->default(0);
            $t->string('payment_method')->nullable();
            $t->string('status')->nullable();
            $t->timestamps();
        });

        $create('vouchers', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('voucher_number');
            $t->string('voucher_type');
            $t->date('voucher_date')->nullable();
            $t->string('reference_number')->nullable();
            $t->string('narration')->nullable();
            $t->decimal('total_amount', 15, 2)->default(0);
            $t->string('status')->default('draft');
            $t->unsignedBigInteger('posted_by')->nullable();
            $t->timestamp('posted_at')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->softDeletes();
            $t->timestamps();
        });

        $create('voucher_entries', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->unsignedBigInteger('voucher_id');
            $t->unsignedBigInteger('ledger_account_id');
            $t->unsignedBigInteger('sub_ledger_id')->nullable();
            $t->string('entry_type', 10);
            $t->decimal('amount', 15, 2)->default(0);
            $t->string('narration')->nullable();
            $t->string('description')->nullable();
            $t->integer('sort_order')->default(0);
            $t->timestamps();
        });

        $create('ledger_accounts', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('code')->nullable();
            $t->string('name');
            $t->string('type', 32);
            $t->string('balance_type', 16)->default('debit');
            $t->decimal('opening_balance', 15, 2)->default(0);
            $t->decimal('current_balance', 15, 2)->default(0);
            $t->boolean('is_active')->default(true);
            $t->boolean('is_system')->default(false);
            $t->boolean('is_control_account')->default(false);
            $t->boolean('is_tax_related')->default(false);
            $t->integer('sort_order')->default(0);
            $t->softDeletes();
            $t->timestamps();
        });

        $create('ledger_transactions', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->unsignedBigInteger('voucher_id');
            $t->unsignedBigInteger('voucher_entry_id')->nullable();
            $t->unsignedBigInteger('ledger_account_id');
            $t->unsignedBigInteger('sub_ledger_id')->nullable();
            $t->date('transaction_date')->nullable();
            $t->string('entry_type', 10);
            $t->decimal('amount', 15, 2)->default(0);
            $t->decimal('balance_after', 15, 2)->default(0);
            $t->string('narration')->nullable();
            $t->string('reference')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        $create('outbox_events', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('event_id');
            $t->string('event_type');
            $t->string('aggregate_type')->nullable();
            $t->string('aggregate_id')->nullable();
            $t->text('payload')->nullable();
            $t->string('status')->default('pending');
            $t->integer('retry_count')->default(0);
            $t->integer('max_retries')->default(5);
            $t->timestamp('next_retry_at')->nullable();
            $t->timestamp('published_at')->nullable();
            $t->string('error_message')->nullable();
            $t->timestamps();
        });

        $create('processed_events', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('event_id');
            $t->string('event_type');
            $t->string('aggregate_type')->nullable();
            $t->string('aggregate_id')->nullable();
            $t->timestamp('processed_at')->nullable();
            $t->timestamps();
        });

        $create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('user_type')->nullable();
            $t->string('action');
            $t->string('model_type')->nullable();
            $t->unsignedBigInteger('model_id')->nullable();
            $t->string('model_name')->nullable();
            $t->text('old_values')->nullable();
            $t->text('new_values')->nullable();
            $t->text('changes')->nullable();
            $t->string('description')->nullable();
            $t->string('ip_address')->nullable();
            $t->string('user_agent')->nullable();
            $t->string('route')->nullable();
            $t->string('method')->nullable();
            $t->text('request_data')->nullable();
            $t->string('status')->default('success');
            $t->string('error_message')->nullable();
            $t->timestamps();
        });

        $create('customer_adjustment_pools', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->index();
            $t->unsignedBigInteger('customer_id')->index();
            $t->decimal('total_amount', 18, 2)->default(0.00);
            $t->decimal('consumed_amount', 18, 2)->default(0.00);
            $t->decimal('available_amount', 18, 2)->default(0.00);
            $t->string('status', 20)->default('active');
            $t->timestamps();
        });
    }

    protected function initTenant(string $id): Tenant
    {
        $tenant = Tenant::firstOrCreate(['id' => $id], ['id' => $id]);
        tenancy()->initialize($tenant);

        return $tenant;
    }

    protected function actingUser(string $tenantId, bool $superAdmin = true): User
    {
        $user = User::create([
            'tenant_id' => $tenantId,
            'name' => 'Test User '.$tenantId,
            'email' => 'user-'.$tenantId.'-'.uniqid().'@example.test',
            'password' => bcrypt('secret'),
            'is_super_admin' => $superAdmin,
        ]);
        $this->actingAs($user);

        return $user;
    }

    protected function makeProduct(string $tenantId, string $sku, float $stock = 100, float $cost = 50, float $price = 100): Product
    {
        return Product::create([
            'tenant_id' => $tenantId,
            'name' => 'Product '.$sku,
            'sku' => $sku,
            'cost_price' => $cost,
            'selling_price' => $price,
            'stock_quantity' => $stock,
            'is_active' => true,
            'track_inventory' => true,
        ]);
    }

    protected function makeWarehouse(string $tenantId): Warehouse
    {
        return Warehouse::create([
            'tenant_id' => $tenantId,
            'name' => 'Main WH',
            'code' => 'WH-1',
            'is_active' => true,
        ]);
    }

    protected function makeCustomer(string $tenantId): Customer
    {
        return Customer::create([
            'tenant_id' => $tenantId,
            'name' => 'Customer',
            'phone' => '01'.substr(uniqid(), 0, 9),
        ]);
    }

    protected function makeLedgerAccounts(string $tenantId): array
    {
        $sales = LedgerAccount::create([
            'tenant_id' => $tenantId,
            'code' => 'SALES001',
            'name' => 'Sales Revenue',
            'type' => 'income',
            'balance_type' => 'credit',
            'is_active' => true,
        ]);
        $cash = LedgerAccount::create([
            'tenant_id' => $tenantId,
            'code' => 'CASH001',
            'name' => 'Cash',
            'type' => 'asset',
            'balance_type' => 'debit',
            'is_active' => true,
        ]);

        return ['sales' => $sales, 'cash' => $cash];
    }

    /**
     * Build a completed, fully-paid sales order with one item.
     */
    protected function makeCompletedSale(string $tenantId, Product $product, int $qty = 5, float $unitPrice = 100, float $paid = 500): array
    {
        $warehouse = $this->makeWarehouse($tenantId);
        $customer = $this->makeCustomer($tenantId);

        $order = SalesOrder::create([
            'tenant_id' => $tenantId,
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'order_type' => SalesOrder::TYPE_POS,
            'status' => SalesOrder::STATUS_COMPLETED,
            'order_date' => now(),
            'subtotal' => $qty * $unitPrice,
            'total_amount' => $qty * $unitPrice,
            'paid_amount' => $paid,
            'due_amount' => max(0, $qty * $unitPrice - $paid),
            'payment_status' => 'paid',
        ]);

        $item = SalesOrderItem::create([
            'tenant_id' => $tenantId,
            'sales_order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => $qty,
            'unit_price' => $unitPrice,
            'unit_cost' => $product->cost_price,
            'subtotal' => $qty * $unitPrice,
            'total_amount' => $qty * $unitPrice,
        ]);

        return ['order' => $order, 'item' => $item, 'warehouse' => $warehouse, 'customer' => $customer];
    }

    protected function makeReturnDto(int $orderId, int $itemId, float $qty, ?string $token = null): ReturnSaleDto
    {
        return new ReturnSaleDto(
            sales_order_id: $orderId,
            restocking_fee: 0.0,
            reason_summary: 'Defective',
            idempotency_token: $token,
            items: [
                [
                    'sales_order_item_id' => $itemId,
                    'return_quantity' => $qty,
                    'settlement_type' => 'refund',
                    'condition' => 'sellable',
                    'disposition' => 'restore_to_stock',
                ],
            ]
        );
    }

    protected function runCreateReturn(SalesOrder $order, SalesOrderItem $item, float $qty, ?string $token = null): SalesReturn
    {
        $dto = $this->makeReturnDto($order->id, $item->id, $qty, $token);

        return app(ProcessSalesReturnAction::class)->run($dto);
    }

    protected function runFullWorkflow(SalesReturn $return, User $user): SalesReturn
    {
        app(ApproveSalesReturnAction::class)->run($return, new ApproveSalesReturnDto);
        $return = $return->fresh();

        $received = [];
        foreach ($return->items as $it) {
            $received[$it->id] = $it->return_quantity;
        }
        app(ReceiveSalesReturnAction::class)->run($return, new ReceiveSalesReturnDto(received_quantity: $received));
        $return = $return->fresh();

        $qc = [];
        foreach ($return->items as $it) {
            $qc[$it->id] = [
                'inspected_quantity' => $it->return_quantity,
                'condition' => 'sellable',
                'disposition' => 'restore_to_stock',
            ];
        }
        app(QcSalesReturnAction::class)->run($return, new QcSalesReturnDto(qc_items: $qc));
        $return = $return->fresh();

        return $return;
    }

    protected function refundFully(SalesReturn $return, User $user): SalesReturn
    {
        $amount = (float) $return->net_return_amount;
        $dto = new RefundSalesReturnDto(refund_splits: [
            ['payment_method' => 'cash', 'amount' => $amount],
        ]);

        return app(RefundSalesReturnAction::class)->run($return, $dto);
    }

    // ---------------------------------------------------------------
    // 1. Successful full return
    // ---------------------------------------------------------------

    public function test_successful_full_return_reaches_completed_status(): void
    {
        $this->initTenant('tenant-full');
        $user = $this->actingUser('tenant-full');
        $product = $this->makeProduct('tenant-full', 'SKU-FULL', 100);
        $sale = $this->makeCompletedSale('tenant-full', $product, 5, 100, 500);

        $return = $this->runCreateReturn($sale['order'], $sale['item'], 5);

        $this->assertNotNull($return->id);
        $this->assertSame(SalesReturn::STATUS_PENDING_APPROVAL, $return->status);
        $this->assertSame('SR-'.date('Y').'-000001', $return->return_number);
        $this->assertEquals(500.0, (float) $return->net_return_amount);
        $this->assertCount(1, $return->items);
        $this->assertEquals(5.0, (float) $return->items->first()->return_quantity);

        $processed = $this->runFullWorkflow($return, $user);
        $this->assertSame(SalesReturn::STATUS_INSPECTED, $processed->status);

        $refunded = $this->refundFully($processed, $user);
        $this->assertSame(SalesReturn::STATUS_COMPLETED, $refunded->status);
    }

    // ---------------------------------------------------------------
    // 2. Successful partial return
    // ---------------------------------------------------------------

    public function test_successful_partial_return(): void
    {
        $this->initTenant('tenant-partial');
        $this->actingUser('tenant-partial');
        $product = $this->makeProduct('tenant-partial', 'SKU-PART', 100);
        $sale = $this->makeCompletedSale('tenant-partial', $product, 5, 100, 500);

        $return = $this->runCreateReturn($sale['order'], $sale['item'], 2);

        $this->assertEquals(200.0, (float) $return->net_return_amount);
        $this->assertEquals(2.0, (float) $return->items->first()->return_quantity);

        // Return the remaining quantity through a second return.
        $second = $this->runCreateReturn($sale['order'], $sale['item'], 3);

        $this->assertNotEquals($return->id, $second->id);
        $this->assertEquals(300.0, (float) $second->net_return_amount);
    }

    // ---------------------------------------------------------------
    // 3. Unauthorized return (policy)
    // ---------------------------------------------------------------

    public function test_policy_denies_user_without_permission(): void
    {
        $this->initTenant('tenant-authz');
        $user = $this->actingUser('tenant-authz', false);
        $product = $this->makeProduct('tenant-authz', 'SKU-AUTHZ', 100);
        $sale = $this->makeCompletedSale('tenant-authz', $product, 3, 100, 300);

        $return = $this->runCreateReturn($sale['order'], $sale['item'], 1);

        $policy = new SalesReturnPolicy;

        $this->assertFalse($policy->approve($user, $return));
        $this->assertFalse($policy->refund($user, $return));
        $this->assertFalse($policy->create($user, $sale['order']));
    }

    public function test_policy_allows_super_admin(): void
    {
        $this->initTenant('tenant-authz2');
        $user = $this->actingUser('tenant-authz2', true);
        $product = $this->makeProduct('tenant-authz2', 'SKU-AUTHZ2', 100);
        $sale = $this->makeCompletedSale('tenant-authz2', $product, 3, 100, 300);

        $return = $this->runCreateReturn($sale['order'], $sale['item'], 1);

        $this->assertTrue((new SalesReturnPolicy)->approve($user, $return));
    }

    // ---------------------------------------------------------------
    // 4. Wrong tenant return
    // ---------------------------------------------------------------

    public function test_wrong_tenant_return_is_rejected(): void
    {
        $this->initTenant('tenant-a');
        $userA = $this->actingUser('tenant-a');
        $productA = $this->makeProduct('tenant-a', 'SKU-A', 100);
        $saleA = $this->makeCompletedSale('tenant-a', $productA, 4, 100, 400);

        // Tenant B tries to return Tenant A's sale.
        $this->initTenant('tenant-b');
        $this->actingUser('tenant-b');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Sales order not found');

        $this->runCreateReturn($saleA['order'], $saleA['item'], 1);
    }

    public function test_tenant_a_return_works_after_switch_back(): void
    {
        $this->initTenant('tenant-c');
        $this->actingUser('tenant-c');
        $product = $this->makeProduct('tenant-c', 'SKU-C', 100);
        $sale = $this->makeCompletedSale('tenant-c', $product, 2, 100, 200);

        $this->initTenant('tenant-d');
        $this->actingUser('tenant-d');

        // tenant-d cannot see tenant-c data.
        $this->assertNull(SalesOrder::find($sale['order']->id));

        $this->initTenant('tenant-c');
        $this->actingUser('tenant-c');

        $return = $this->runCreateReturn($sale['order'], $sale['item'], 1);
        $this->assertSame('tenant-c', $return->tenant_id);
    }

    // ---------------------------------------------------------------
    // 5. Invalid sale
    // ---------------------------------------------------------------

    public function test_return_for_nonexistent_sale_is_rejected(): void
    {
        $this->initTenant('tenant-invalid');
        $this->actingUser('tenant-invalid');

        $dto = new ReturnSaleDto(
            sales_order_id: 999999,
            items: [['sales_order_item_id' => 1, 'return_quantity' => 1, 'settlement_type' => 'refund']]
        );

        $this->expectException(RuntimeException::class);
        app(ProcessSalesReturnAction::class)->run($dto);
    }

    // ---------------------------------------------------------------
    // 6. Non-completed sale
    // ---------------------------------------------------------------

    public function test_return_for_non_completed_sale_is_rejected(): void
    {
        $this->initTenant('tenant-draft');
        $this->actingUser('tenant-draft');
        $product = $this->makeProduct('tenant-draft', 'SKU-DRAFT', 100);
        $warehouse = $this->makeWarehouse('tenant-draft');

        $order = SalesOrder::create([
            'tenant_id' => 'tenant-draft',
            'warehouse_id' => $warehouse->id,
            'order_type' => SalesOrder::TYPE_POS,
            'status' => SalesOrder::STATUS_DRAFT,
            'total_amount' => 100,
            'paid_amount' => 0,
        ]);
        $item = SalesOrderItem::create([
            'tenant_id' => 'tenant-draft',
            'sales_order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 100,
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Only completed sales can be returned');

        $this->runCreateReturn($order, $item, 1);
    }

    // ---------------------------------------------------------------
    // 7. Excessive return quantity
    // ---------------------------------------------------------------

    public function test_return_quantity_exceeding_sold_is_rejected(): void
    {
        $this->initTenant('tenant-excess');
        $this->actingUser('tenant-excess');
        $product = $this->makeProduct('tenant-excess', 'SKU-EXCESS', 100);
        $sale = $this->makeCompletedSale('tenant-excess', $product, 3, 100, 300);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('exceeds max returnable quantity');

        $this->runCreateReturn($sale['order'], $sale['item'], 4);
    }

    // ---------------------------------------------------------------
    // 8. Duplicate / repeated return
    // ---------------------------------------------------------------

    public function test_idempotency_token_returns_existing_return(): void
    {
        $this->initTenant('tenant-idem');
        $this->actingUser('tenant-idem');
        $product = $this->makeProduct('tenant-idem', 'SKU-IDEM', 100);
        $sale = $this->makeCompletedSale('tenant-idem', $product, 3, 100, 300);

        $first = $this->runCreateReturn($sale['order'], $sale['item'], 2, 'token-abc');
        $second = $this->runCreateReturn($sale['order'], $sale['item'], 2, 'token-abc');

        $this->assertSame($first->id, $second->id);
        $this->assertEquals(1, SalesReturn::count());
    }

    public function test_repeated_return_exceeding_remaining_quantity_is_rejected(): void
    {
        $this->initTenant('tenant-dup');
        $this->actingUser('tenant-dup');
        $product = $this->makeProduct('tenant-dup', 'SKU-DUP', 100);
        $sale = $this->makeCompletedSale('tenant-dup', $product, 3, 100, 300);

        $this->runCreateReturn($sale['order'], $sale['item'], 2);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('exceeds max returnable quantity');

        $this->runCreateReturn($sale['order'], $sale['item'], 2);
    }

    // ---------------------------------------------------------------
    // 9. Rollback on failure
    // ---------------------------------------------------------------

    public function test_failed_return_rolls_back_all_writes(): void
    {
        $this->initTenant('tenant-rollback');
        $this->actingUser('tenant-rollback');
        $productA = $this->makeProduct('tenant-rollback', 'SKU-RB-A', 100);
        $productB = $this->makeProduct('tenant-rollback', 'SKU-RB-B', 100);

        $warehouse = $this->makeWarehouse('tenant-rollback');
        $customer = $this->makeCustomer('tenant-rollback');

        $order = SalesOrder::create([
            'tenant_id' => 'tenant-rollback',
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'order_type' => SalesOrder::TYPE_POS,
            'status' => SalesOrder::STATUS_COMPLETED,
            'subtotal' => 400,
            'total_amount' => 400,
            'paid_amount' => 400,
            'payment_status' => 'paid',
        ]);

        $itemA = SalesOrderItem::create([
            'tenant_id' => 'tenant-rollback',
            'sales_order_id' => $order->id,
            'product_id' => $productA->id,
            'quantity' => 3,
            'unit_price' => 100,
            'subtotal' => 300,
        ]);
        $itemB = SalesOrderItem::create([
            'tenant_id' => 'tenant-rollback',
            'sales_order_id' => $order->id,
            'product_id' => $productB->id,
            'quantity' => 3,
            'unit_price' => 100,
            'subtotal' => 300,
        ]);

        // First line is valid (2 of 3); second line exceeds the sold quantity (5 > 3).
        $dto = new ReturnSaleDto(
            sales_order_id: $order->id,
            idempotency_token: 'rb-token',
            items: [
                ['sales_order_item_id' => $itemA->id, 'return_quantity' => 2, 'settlement_type' => 'refund'],
                ['sales_order_item_id' => $itemB->id, 'return_quantity' => 5, 'settlement_type' => 'refund'],
            ]
        );

        try {
            app(ProcessSalesReturnAction::class)->run($dto);
            $this->fail('Expected a RuntimeException');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('max returnable quantity', $e->getMessage());
        }

        $this->assertEquals(0, SalesReturn::count());
        $this->assertEquals(0, DB::table('outbox_events')->count());
        $this->assertNull(SalesReturn::where('idempotency_token', 'rb-token')->first());
    }

    // ---------------------------------------------------------------
    // 10. Stock restoration
    // ---------------------------------------------------------------

    public function test_stock_restoration_after_qc(): void
    {
        $this->initTenant('tenant-stock');
        $this->actingUser('tenant-stock');
        $product = $this->makeProduct('tenant-stock', 'SKU-STOCK', 10);
        $sale = $this->makeCompletedSale('tenant-stock', $product, 3, 100, 300);

        $return = $this->runCreateReturn($sale['order'], $sale['item'], 3);
        app(ApproveSalesReturnAction::class)->run($return, new ApproveSalesReturnDto);

        $return = $return->fresh();
        $received = [$return->items->first()->id => 3];
        app(ReceiveSalesReturnAction::class)->run($return, new ReceiveSalesReturnDto(received_quantity: $received));

        $return = $return->fresh();
        $qc = [$return->items->first()->id => ['inspected_quantity' => 3, 'condition' => 'sellable', 'disposition' => 'restore_to_stock']];
        app(QcSalesReturnAction::class)->run($return, new QcSalesReturnDto(qc_items: $qc));

        $this->assertEquals(13.0, (float) $product->fresh()->stock_quantity);
        $this->assertTrue((bool) $return->fresh()->is_stock_posted);

        $movement = StockLedger::where('reference_type', SalesReturn::class)
            ->where('reference_id', $return->id)
            ->where('transaction_type', StockLedger::TYPE_IN)
            ->first();
        $this->assertNotNull($movement);
        $this->assertEquals(3.0, (float) $movement->quantity);
    }

    public function test_damaged_disposition_does_not_restore_stock(): void
    {
        $this->initTenant('tenant-dmg');
        $this->actingUser('tenant-dmg');
        $product = $this->makeProduct('tenant-dmg', 'SKU-DMG', 10);
        $sale = $this->makeCompletedSale('tenant-dmg', $product, 2, 100, 200);

        $return = $this->runCreateReturn($sale['order'], $sale['item'], 2);
        app(ApproveSalesReturnAction::class)->run($return, new ApproveSalesReturnDto);
        $return = $return->fresh();
        app(ReceiveSalesReturnAction::class)->run($return, new ReceiveSalesReturnDto(received_quantity: [$return->items->first()->id => 2]));
        $return = $return->fresh();
        app(QcSalesReturnAction::class)->run($return, new QcSalesReturnDto(qc_items: [
            $return->items->first()->id => ['inspected_quantity' => 2, 'condition' => 'damaged', 'disposition' => 'damaged_inventory'],
        ]));

        $this->assertEquals(10.0, (float) $product->fresh()->stock_quantity);
        $this->assertEquals(0.0, (float) $return->fresh()->items->first()->stock_posted_quantity);
    }

    // ---------------------------------------------------------------
    // 11. Customer balance / refund
    // ---------------------------------------------------------------

    public function test_store_credit_refund_updates_customer_balance_and_ledger(): void
    {
        $this->initTenant('tenant-credit');
        $this->actingUser('tenant-credit');
        $product = $this->makeProduct('tenant-credit', 'SKU-CREDIT', 100);
        $sale = $this->makeCompletedSale('tenant-credit', $product, 2, 100, 200);

        $return = $this->runCreateReturn($sale['order'], $sale['item'], 2);

        $dto = new RefundSalesReturnDto(refund_splits: [
            ['payment_method' => 'store_credit', 'amount' => 200],
        ]);
        app(RefundSalesReturnAction::class)->run($return, $dto);

        $customer = $sale['customer']->fresh();
        $this->assertEquals(200.0, (float) $customer->store_credit_balance);

        $txn = StoreCreditTransaction::where('customer_id', $customer->id)
            ->where('reference_type', SalesReturn::class)
            ->where('reference_id', $return->id)
            ->first();
        $this->assertNotNull($txn);
        $this->assertEquals(200.0, (float) $txn->amount);
    }

    public function test_refund_cannot_exceed_approved_amount(): void
    {
        $this->initTenant('tenant-over');
        $this->actingUser('tenant-over');
        $product = $this->makeProduct('tenant-over', 'SKU-OVER', 100);
        $sale = $this->makeCompletedSale('tenant-over', $product, 2, 100, 200);

        $return = $this->runCreateReturn($sale['order'], $sale['item'], 1);

        $dto = new RefundSalesReturnDto(refund_splits: [
            ['payment_method' => 'cash', 'amount' => 500],
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('exceeds remaining approved refundable limit');

        app(RefundSalesReturnAction::class)->run($return, $dto);
    }

    // ---------------------------------------------------------------
    // 12-13. Accounting entry + Debit = Credit
    // ---------------------------------------------------------------

    public function test_refund_posts_balanced_voucher_and_ledger_entries(): void
    {
        $this->initTenant('tenant-acc');
        $user = $this->actingUser('tenant-acc');
        $accounts = $this->makeLedgerAccounts('tenant-acc');
        $product = $this->makeProduct('tenant-acc', 'SKU-ACC', 100);
        $sale = $this->makeCompletedSale('tenant-acc', $product, 4, 100, 400);

        $return = $this->runCreateReturn($sale['order'], $sale['item'], 2);
        $refunded = $this->refundFully($return, $user);

        $this->assertSame(SalesReturn::STATUS_PARTIALLY_REFUNDED, $refunded->status);

        $voucher = Voucher::where('reference_number', $return->return_number)->first();
        $this->assertNotNull($voucher);
        $this->assertEquals('posted', $voucher->status);

        $entries = VoucherEntry::where('voucher_id', $voucher->id)->get();
        $this->assertCount(2, $entries);

        $debit = $entries->where('entry_type', 'debit')->sum('amount');
        $credit = $entries->where('entry_type', 'credit')->sum('amount');
        $this->assertEquals($debit, $credit);
        $this->assertEquals(200.0, (float) $debit);
        $this->assertTrue($voucher->validateBalance());

        // Ledger balances updated (sales revenue debited, cash credited).
        $this->assertEquals(-200.0, (float) $accounts['sales']->fresh()->current_balance);
        $this->assertEquals(-200.0, (float) $accounts['cash']->fresh()->current_balance);
    }

    // ---------------------------------------------------------------
    // 14. Event dispatch
    // ---------------------------------------------------------------

    public function test_sale_returned_event_is_dispatched(): void
    {
        Event::fake([SaleReturnedEvent::class]);

        $this->initTenant('tenant-event');
        $this->actingUser('tenant-event');
        $product = $this->makeProduct('tenant-event', 'SKU-EVENT', 100);
        $sale = $this->makeCompletedSale('tenant-event', $product, 2, 100, 200);

        $return = $this->runCreateReturn($sale['order'], $sale['item'], 1);

        Event::assertDispatched(SaleReturnedEvent::class, fn ($e) => $e->salesReturn->id === $return->id);
    }

    // ---------------------------------------------------------------
    // 15. Outbox
    // ---------------------------------------------------------------

    public function test_return_creation_records_outbox_event(): void
    {
        $this->initTenant('tenant-outbox');
        $this->actingUser('tenant-outbox');
        $product = $this->makeProduct('tenant-outbox', 'SKU-OBX', 100);
        $sale = $this->makeCompletedSale('tenant-outbox', $product, 2, 100, 200);

        $return = $this->runCreateReturn($sale['order'], $sale['item'], 1);

        $outbox = DB::table('outbox_events')
            ->where('event_type', 'SaleReturned')
            ->where('aggregate_id', (string) $return->id)
            ->first();
        $this->assertNotNull($outbox);
        $this->assertEquals('pending', $outbox->status);
    }

    // ---------------------------------------------------------------
    // 16. Concurrency protection
    // ---------------------------------------------------------------

    public function test_concurrent_returns_cannot_exceed_sold_quantity(): void
    {
        $this->initTenant('tenant-conc');
        $this->actingUser('tenant-conc');
        $product = $this->makeProduct('tenant-conc', 'SKU-CONC', 100);
        $sale = $this->makeCompletedSale('tenant-conc', $product, 10, 100, 1000);

        // First return of 8 (of 10) succeeds.
        $first = $this->runCreateReturn($sale['order'], $sale['item'], 8);
        $this->assertNotNull($first->id);

        // Second return of 5 would exceed sold quantity (8 already returned) -> rejected.
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('exceeds max returnable quantity');

        $this->runCreateReturn($sale['order'], $sale['item'], 5);
    }

    public function test_inventory_listener_is_idempotent(): void
    {
        $this->initTenant('tenant-listen');
        $this->actingUser('tenant-listen');
        $product = $this->makeProduct('tenant-listen', 'SKU-LISTEN', 10);
        $sale = $this->makeCompletedSale('tenant-listen', $product, 2, 100, 200);

        $return = $this->runCreateReturn($sale['order'], $sale['item'], 2);
        app(ApproveSalesReturnAction::class)->run($return, new ApproveSalesReturnDto);
        $return = $return->fresh();
        app(ReceiveSalesReturnAction::class)->run($return, new ReceiveSalesReturnDto(received_quantity: [$return->items->first()->id => 2]));
        $return = $return->fresh();

        // QC dispatches SaleReturnedEvent; the listener must not double-restore stock.
        app(QcSalesReturnAction::class)->run($return, new QcSalesReturnDto(qc_items: [
            $return->items->first()->id => ['inspected_quantity' => 2, 'condition' => 'sellable', 'disposition' => 'restore_to_stock'],
        ]));

        $inMovements = StockLedger::where('reference_type', SalesReturn::class)
            ->where('reference_id', $return->id)
            ->where('transaction_type', StockLedger::TYPE_IN)
            ->count();
        $this->assertEquals(1, $inMovements);

        $this->assertEquals(12.0, (float) $product->fresh()->stock_quantity);
    }

    public function test_cancel_after_stock_posted_reverses_stock_with_override_permission(): void
    {
        $this->initTenant('tenant-cancel');
        $this->actingUser('tenant-cancel');
        $product = $this->makeProduct('tenant-cancel', 'SKU-CANCEL', 10);
        $sale = $this->makeCompletedSale('tenant-cancel', $product, 2, 100, 200);

        $return = $this->runCreateReturn($sale['order'], $sale['item'], 2);
        app(ApproveSalesReturnAction::class)->run($return, new ApproveSalesReturnDto);
        $return = $return->fresh();
        app(ReceiveSalesReturnAction::class)->run($return, new ReceiveSalesReturnDto(received_quantity: [$return->items->first()->id => 2]));
        $return = $return->fresh();
        app(QcSalesReturnAction::class)->run($return, new QcSalesReturnDto(qc_items: [
            $return->items->first()->id => ['inspected_quantity' => 2, 'condition' => 'sellable', 'disposition' => 'restore_to_stock'],
        ]));

        $return = $return->fresh();
        $cancelled = app(CancelSalesReturnAction::class)->run($return, new CancelSalesReturnDto(reason: 'Customer changed mind'));

        $this->assertSame(SalesReturn::STATUS_CANCELLED, $cancelled->status);
        // Stock restored at QC then reversed on cancel.
        $this->assertEquals(10.0, (float) $product->fresh()->stock_quantity);
    }

    public function test_search_order_for_return_finds_by_order_number_and_returns_data(): void
    {
        $this->initTenant('tenant-search');
        $user = $this->actingUser('tenant-search');
        $product = $this->makeProduct('tenant-search', 'SKU-SRCH', 10);
        $sale = $this->makeCompletedSale('tenant-search', $product, 2, 100, 200);

        $repo = app(SalesRepositoryInterface::class);
        $data = $repo->getOrderForReturnForm($sale['order']->order_number);

        $this->assertNotNull($data);
        $this->assertEquals($sale['order']->id, $data['id']);
        $this->assertEquals($sale['order']->order_number, $data['order_number']);
        $this->assertCount(1, $data['items']);
        $this->assertEquals(2.0, (float) $data['items'][0]['returnable_quantity']);
    }

    public function test_return_with_item_level_discount_prorates_accurately(): void
    {
        $this->initTenant('tenant-item-disc');
        $this->actingUser('tenant-item-disc');
        $product = $this->makeProduct('tenant-item-disc', 'SKU-ITEMDISC', 10);

        $warehouse = $this->makeWarehouse('tenant-item-disc');
        $customer = $this->makeCustomer('tenant-item-disc');

        // Sold 5 items at 100 BDT with 50 BDT total line item discount (10 BDT discount/item, net price 90 BDT)
        $order = SalesOrder::create([
            'tenant_id' => 'tenant-item-disc',
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'order_type' => SalesOrder::TYPE_POS,
            'status' => SalesOrder::STATUS_COMPLETED,
            'order_date' => now(),
            'subtotal' => 500,
            'total_amount' => 450,
            'paid_amount' => 450,
            'due_amount' => 0,
            'payment_status' => 'paid',
        ]);

        $item = SalesOrderItem::create([
            'tenant_id' => 'tenant-item-disc',
            'sales_order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 5,
            'unit_price' => 100,
            'unit_cost' => 50,
            'discount_amount' => 50,
            'discount_rate' => 10,
            'subtotal' => 450,
            'total_amount' => 450,
        ]);

        // Return 2 items: Raw Subtotal = 200 BDT, Pro-rated Line Discount = (2/5) * 50 = 20 BDT. Net Return = 180 BDT
        $return = $this->runCreateReturn($order, $item, 2);

        $this->assertEquals(200.0, (float) $return->subtotal);
        $this->assertEquals(20.0, (float) $return->discount_deduction);
        $this->assertEquals(180.0, (float) $return->net_return_amount);
    }

    public function test_return_with_order_discount_and_coupon_prorates_accurately(): void
    {
        $this->initTenant('tenant-ord-coupon');
        $this->actingUser('tenant-ord-coupon');
        $product = $this->makeProduct('tenant-ord-coupon', 'SKU-ORDCOUPON', 10);

        $warehouse = $this->makeWarehouse('tenant-ord-coupon');
        $customer = $this->makeCustomer('tenant-ord-coupon');

        // Sold 4 items at 100 BDT = Gross 400 BDT. Order discount 40 BDT + Coupon 20 BDT = Total Global 60 BDT
        $order = SalesOrder::create([
            'tenant_id' => 'tenant-ord-coupon',
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'order_type' => SalesOrder::TYPE_POS,
            'status' => SalesOrder::STATUS_COMPLETED,
            'order_date' => now(),
            'subtotal' => 400,
            'discount_amount' => 40,
            'coupon_discount' => 20,
            'total_amount' => 340,
            'paid_amount' => 340,
            'due_amount' => 0,
            'payment_status' => 'paid',
        ]);

        $item = SalesOrderItem::create([
            'tenant_id' => 'tenant-ord-coupon',
            'sales_order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 4,
            'unit_price' => 100,
            'unit_cost' => 50,
            'discount_amount' => 0,
            'subtotal' => 400,
            'total_amount' => 400,
        ]);

        // Return 2 items: Raw Subtotal = 200 BDT. Global Share = (200 / 400) * 60 = 30 BDT. Net Return = 170 BDT
        $return = $this->runCreateReturn($order, $item, 2);

        $this->assertEquals(200.0, (float) $return->subtotal);
        $this->assertEquals(30.0, (float) $return->discount_deduction);
        $this->assertEquals(170.0, (float) $return->net_return_amount);
    }

    public function test_return_refund_double_entry_accounting_matches_exact_discounted_net_return(): void
    {
        $this->initTenant('tenant-gl-disc');
        $user = $this->actingUser('tenant-gl-disc');
        $product = $this->makeProduct('tenant-gl-disc', 'SKU-GLDISC', 10);

        $warehouse = $this->makeWarehouse('tenant-gl-disc');
        $customer = $this->makeCustomer('tenant-gl-disc');

        $order = SalesOrder::create([
            'tenant_id' => 'tenant-gl-disc',
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'order_type' => SalesOrder::TYPE_POS,
            'status' => SalesOrder::STATUS_COMPLETED,
            'order_date' => now(),
            'subtotal' => 500,
            'discount_amount' => 50,
            'total_amount' => 450,
            'paid_amount' => 450,
            'due_amount' => 0,
            'payment_status' => 'paid',
        ]);

        $item = SalesOrderItem::create([
            'tenant_id' => 'tenant-gl-disc',
            'sales_order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 5,
            'unit_price' => 100,
            'unit_cost' => 50,
            'subtotal' => 500,
            'total_amount' => 500,
        ]);

        // Return 2 items: 2 * 100 = 200, discount share = (200/500)*50 = 20, Net = 180 BDT
        $return = $this->runCreateReturn($order, $item, 2);
        app(ApproveSalesReturnAction::class)->run($return, new ApproveSalesReturnDto);
        $return = $return->fresh();
        app(ReceiveSalesReturnAction::class)->run($return, new ReceiveSalesReturnDto(received_quantity: [$return->items->first()->id => 2]));
        $return = $return->fresh();
        app(QcSalesReturnAction::class)->run($return, new QcSalesReturnDto(qc_items: [
            $return->items->first()->id => ['inspected_quantity' => 2, 'condition' => 'sellable', 'disposition' => 'restore_to_stock'],
        ]));

        $accounts = $this->makeLedgerAccounts('tenant-gl-disc');

        $return = $return->fresh();
        $refunded = app(RefundSalesReturnAction::class)->run($return, new RefundSalesReturnDto(refund_splits: [
            ['payment_method' => 'cash', 'amount' => 180.0],
        ]));

        $this->assertSame(SalesReturn::STATUS_COMPLETED, $refunded->status);

        $voucher = Voucher::where('reference_number', $return->return_number)->first();
        $this->assertNotNull($voucher);
        $this->assertEquals(180.0, (float) $voucher->total_amount);

        $debitEntry = VoucherEntry::where('voucher_id', $voucher->id)->where('entry_type', 'debit')->first();
        $creditEntry = VoucherEntry::where('voucher_id', $voucher->id)->where('entry_type', 'credit')->first();

        $this->assertEquals($accounts['sales']->id, $debitEntry->ledger_account_id);
        $this->assertEquals(180.0, (float) $debitEntry->amount);

        $this->assertEquals($accounts['cash']->id, $creditEntry->ledger_account_id);
        $this->assertEquals(180.0, (float) $creditEntry->amount);
    }

    public function test_unpaid_invoice_full_return_blocks_cash_and_adjusts_due_to_zero_and_status_refunded(): void
    {
        $this->initTenant('tenant-unpaid-full');
        $user = $this->actingUser('tenant-unpaid-full');
        $product = $this->makeProduct('tenant-unpaid-full', 'SKU-UNPAID-1', 10);
        $warehouse = $this->makeWarehouse('tenant-unpaid-full');
        $customer = $this->makeCustomer('tenant-unpaid-full');

        // Order total 300, paid 0, due 300 (100% credit order)
        $order = SalesOrder::create([
            'tenant_id' => 'tenant-unpaid-full',
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'order_type' => SalesOrder::TYPE_POS,
            'status' => SalesOrder::STATUS_COMPLETED,
            'order_date' => now(),
            'subtotal' => 300,
            'total_amount' => 300,
            'paid_amount' => 0,
            'due_amount' => 300,
            'payment_status' => 'pending',
        ]);

        $item = SalesOrderItem::create([
            'tenant_id' => 'tenant-unpaid-full',
            'sales_order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 3,
            'unit_price' => 100,
            'unit_cost' => 50,
            'subtotal' => 300,
            'total_amount' => 300,
        ]);

        $return = $this->runCreateReturn($order, $item, 3);
        app(ApproveSalesReturnAction::class)->run($return, new ApproveSalesReturnDto);
        $return = $return->fresh();
        app(ReceiveSalesReturnAction::class)->run($return, new ReceiveSalesReturnDto(received_quantity: [$return->items->first()->id => 3]));
        $return = $return->fresh();
        app(QcSalesReturnAction::class)->run($return, new QcSalesReturnDto(qc_items: [
            $return->items->first()->id => ['inspected_quantity' => 3, 'condition' => 'sellable', 'disposition' => 'restore_to_stock'],
        ]));

        $accounts = $this->makeLedgerAccounts('tenant-unpaid-full');

        // 1. Cash refund should be BLOCKED because paid_amount is 0
        $return = $return->fresh();
        try {
            app(RefundSalesReturnAction::class)->run($return, new RefundSalesReturnDto(refund_splits: [
                ['payment_method' => 'cash', 'amount' => 300.0],
            ]));
            $this->fail('Cash payout on unpaid invoice should have thrown RuntimeException.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('maximum refundable paid money for this invoice is BDT 0.00', $e->getMessage());
        }

        // 2. Settle via adjust_due
        $refunded = app(RefundSalesReturnAction::class)->run($return, new RefundSalesReturnDto(refund_splits: [
            ['payment_method' => 'adjust_due', 'amount' => 300.0],
        ]));

        $this->assertSame(SalesReturn::STATUS_COMPLETED, $refunded->status);

        // Order due must be 0, payment status must be 'refunded' (NOT 'partial'), order status must be 'refunded'
        $order = $order->fresh();
        $this->assertEquals(0.0, (float) $order->due_amount);
        $this->assertSame('refunded', $order->payment_status);
        $this->assertSame(SalesOrder::STATUS_REFUNDED, $order->status);
    }

    public function test_partially_paid_invoice_return_with_split_settlement(): void
    {
        $this->initTenant('tenant-partial-split');
        $user = $this->actingUser('tenant-partial-split');
        $product = $this->makeProduct('tenant-partial-split', 'SKU-PARTIAL-1', 10);
        $warehouse = $this->makeWarehouse('tenant-partial-split');
        $customer = $this->makeCustomer('tenant-partial-split');

        // Order total 400, paid 100, due 300
        $order = SalesOrder::create([
            'tenant_id' => 'tenant-partial-split',
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'order_type' => SalesOrder::TYPE_POS,
            'status' => SalesOrder::STATUS_COMPLETED,
            'order_date' => now(),
            'subtotal' => 400,
            'total_amount' => 400,
            'paid_amount' => 100,
            'due_amount' => 300,
            'payment_status' => 'partial',
        ]);

        $item = SalesOrderItem::create([
            'tenant_id' => 'tenant-partial-split',
            'sales_order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 4,
            'unit_price' => 100,
            'unit_cost' => 50,
            'subtotal' => 400,
            'total_amount' => 400,
        ]);

        // Return 2 items = 200 BDT
        $return = $this->runCreateReturn($order, $item, 2);
        app(ApproveSalesReturnAction::class)->run($return, new ApproveSalesReturnDto);
        $return = $return->fresh();
        app(ReceiveSalesReturnAction::class)->run($return, new ReceiveSalesReturnDto(received_quantity: [$return->items->first()->id => 2]));
        $return = $return->fresh();
        app(QcSalesReturnAction::class)->run($return, new QcSalesReturnDto(qc_items: [
            $return->items->first()->id => ['inspected_quantity' => 2, 'condition' => 'sellable', 'disposition' => 'restore_to_stock'],
        ]));

        $accounts = $this->makeLedgerAccounts('tenant-partial-split');

        // Settle 200 via adjust_due
        $refunded = app(RefundSalesReturnAction::class)->run($return, new RefundSalesReturnDto(refund_splits: [
            ['payment_method' => 'adjust_due', 'amount' => 200.0],
        ]));

        $this->assertSame(SalesReturn::STATUS_COMPLETED, $refunded->status);

        // Due was 300, now should be 300 - 200 = 100
        $order = $order->fresh();
        $this->assertEquals(100.0, (float) $order->due_amount);
        $this->assertSame('partial', $order->payment_status);
    }

    public function test_exchange_replacement_on_unpaid_order_offsets_due_first(): void
    {
        $this->initTenant('tenant-exch-due');
        $user = $this->actingUser('tenant-exch-due');
        $productA = $this->makeProduct('tenant-exch-due', 'SKU-EXCH-A', 10, 50, 200);
        $productB = $this->makeProduct('tenant-exch-due', 'SKU-EXCH-B', 10, 50, 300);
        $warehouse = $this->makeWarehouse('tenant-exch-due');
        $customer = $this->makeCustomer('tenant-exch-due');

        // Order has 1 item A for 200, paid 0, due 200
        $order = SalesOrder::create([
            'tenant_id' => 'tenant-exch-due',
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'order_type' => SalesOrder::TYPE_POS,
            'status' => SalesOrder::STATUS_COMPLETED,
            'order_date' => now(),
            'subtotal' => 200,
            'total_amount' => 200,
            'paid_amount' => 0,
            'due_amount' => 200,
            'payment_status' => 'pending',
        ]);

        $item = SalesOrderItem::create([
            'tenant_id' => 'tenant-exch-due',
            'sales_order_id' => $order->id,
            'product_id' => $productA->id,
            'quantity' => 1,
            'unit_price' => 200,
            'unit_cost' => 50,
            'subtotal' => 200,
            'total_amount' => 200,
        ]);

        $return = $this->runCreateReturn($order, $item, 1);
        app(ApproveSalesReturnAction::class)->run($return, new ApproveSalesReturnDto);
        $return = $return->fresh();
        app(ReceiveSalesReturnAction::class)->run($return, new ReceiveSalesReturnDto(received_quantity: [$return->items->first()->id => 1]));
        $return = $return->fresh();
        app(QcSalesReturnAction::class)->run($return, new QcSalesReturnDto(qc_items: [
            $return->items->first()->id => ['inspected_quantity' => 1, 'condition' => 'sellable', 'disposition' => 'restore_to_stock'],
        ]));

        // Exchange for Product B costing 300 BDT
        // Since original order had 200 due, the 200 return offsets original order due first (leaving 0 excess exchange credit)
        // Replacement order for 300 should therefore have 0 paid and 300 due!
        $return = $return->fresh();
        $replacementOrder = app(SalesReturnService::class)->processExchangeReplacement($return, [
            [
                'product_id' => $productB->id,
                'quantity' => 1,
                'unit_price' => 300,
                'unit_cost' => 50,
            ],
        ], $user);

        $this->assertNotNull($replacementOrder);
        $this->assertEquals(300.0, (float) $replacementOrder->total_amount);
        $this->assertEquals(0.0, (float) $replacementOrder->paid_amount);
        $this->assertEquals(300.0, (float) $replacementOrder->due_amount);

        // Original order due should now be 0
        $order = $order->fresh();
        $this->assertEquals(0.0, (float) $order->due_amount);
        $this->assertSame('refunded', $order->payment_status);
    }

    public function test_qc_restock_posts_inventory_and_cogs_reversal_voucher(): void
    {
        $this->initTenant('tenant-restock-gl');
        $user = $this->actingUser('tenant-restock-gl');
        $product = $this->makeProduct('tenant-restock-gl', 'SKU-RESTOCK-1', 10, 60, 100);
        $warehouse = $this->makeWarehouse('tenant-restock-gl');
        $customer = $this->makeCustomer('tenant-restock-gl');

        // Create INV001 and COGS001 accounts
        $inv = LedgerAccount::create([
            'tenant_id' => 'tenant-restock-gl',
            'code' => 'INV001',
            'name' => 'Inventory',
            'type' => 'asset',
            'balance_type' => 'debit',
            'is_active' => true,
        ]);
        $cogs = LedgerAccount::create([
            'tenant_id' => 'tenant-restock-gl',
            'code' => 'COGS001',
            'name' => 'Cost of Goods Sold',
            'type' => 'expense',
            'balance_type' => 'debit',
            'is_active' => true,
        ]);

        $order = SalesOrder::create([
            'tenant_id' => 'tenant-restock-gl',
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'order_type' => SalesOrder::TYPE_POS,
            'status' => SalesOrder::STATUS_COMPLETED,
            'order_date' => now(),
            'subtotal' => 200,
            'total_amount' => 200,
            'paid_amount' => 200,
            'due_amount' => 0,
            'payment_status' => 'paid',
        ]);

        $item = SalesOrderItem::create([
            'tenant_id' => 'tenant-restock-gl',
            'sales_order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 100,
            'unit_cost' => 60,
            'subtotal' => 200,
            'total_amount' => 200,
        ]);

        $return = $this->runCreateReturn($order, $item, 2);
        app(ApproveSalesReturnAction::class)->run($return, new ApproveSalesReturnDto);
        $return = $return->fresh();
        app(ReceiveSalesReturnAction::class)->run($return, new ReceiveSalesReturnDto(received_quantity: [$return->items->first()->id => 2]));
        $return = $return->fresh();

        // QC inspection with restore_to_stock -> 2 pcs * 60 unit cost = 120 total cost
        app(QcSalesReturnAction::class)->run($return, new QcSalesReturnDto(qc_items: [
            $return->items->first()->id => ['inspected_quantity' => 2, 'condition' => 'sellable', 'disposition' => 'restore_to_stock'],
        ]));

        $voucher = Voucher::where('reference_number', $return->return_number.'-RESTOCK')->first();
        $this->assertNotNull($voucher);
        $this->assertEquals(120.0, (float) $voucher->total_amount);

        $debitEntry = VoucherEntry::where('voucher_id', $voucher->id)->where('entry_type', 'debit')->first();
        $creditEntry = VoucherEntry::where('voucher_id', $voucher->id)->where('entry_type', 'credit')->first();

        $this->assertEquals($inv->id, $debitEntry->ledger_account_id);
        $this->assertEquals(120.0, (float) $debitEntry->amount);

        $this->assertEquals($cogs->id, $creditEntry->ledger_account_id);
        $this->assertEquals(120.0, (float) $creditEntry->amount);
    }

    public function test_tax_allocation_and_reversal_on_unpaid_return(): void
    {
        $this->initTenant('tenant-tax-return');
        $user = $this->actingUser('tenant-tax-return');
        $product = $this->makeProduct('tenant-tax-return', 'SKU-TAX-1', 10, 50, 100);
        $warehouse = $this->makeWarehouse('tenant-tax-return');
        $customer = $this->makeCustomer('tenant-tax-return', 115.0);

        // Standard accounts
        $sales = LedgerAccount::create([
            'tenant_id' => 'tenant-tax-return',
            'code' => 'SALES001',
            'name' => 'Sales Revenue',
            'type' => 'income',
            'balance_type' => 'credit',
            'is_active' => true,
        ]);
        $rec = LedgerAccount::create([
            'tenant_id' => 'tenant-tax-return',
            'code' => 'REC001',
            'name' => 'Accounts Receivable',
            'type' => 'asset',
            'balance_type' => 'debit',
            'is_active' => true,
        ]);
        $taxPayable = LedgerAccount::create([
            'tenant_id' => 'tenant-tax-return',
            'code' => 'TAX001',
            'name' => 'Tax Payable',
            'type' => 'liability',
            'balance_type' => 'credit',
            'is_active' => true,
        ]);

        // Unpaid order with 100 subtotal + 15% VAT (15) = 115 total amount, 0 paid, 115 due
        $order = SalesOrder::create([
            'tenant_id' => 'tenant-tax-return',
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'order_type' => SalesOrder::TYPE_POS,
            'status' => SalesOrder::STATUS_COMPLETED,
            'order_date' => now(),
            'subtotal' => 100,
            'tax_rate' => 15,
            'tax_amount' => 15,
            'total_amount' => 115,
            'paid_amount' => 0,
            'due_amount' => 115,
            'payment_status' => 'pending',
        ]);

        $item = SalesOrderItem::create([
            'tenant_id' => 'tenant-tax-return',
            'sales_order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 100,
            'unit_cost' => 50,
            'tax_rate' => 15,
            'tax_amount' => 15,
            'subtotal' => 100,
            'total_amount' => 115,
        ]);

        // Return the 1 item
        $service = app(SalesReturnService::class);
        $return = $service->createReturnRequest([
            'sales_order_id' => $order->id,
            'items' => [
                [
                    'sales_order_item_id' => $item->id,
                    'return_quantity' => 1,
                    'settlement_type' => 'adjust_due',
                ],
            ],
            'restocking_fee' => 0,
        ], $user);

        // Net return amount must include the 15 BDT tax adjustment!
        $this->assertEquals(100.0, (float) $return->subtotal);
        $this->assertEquals(15.0, (float) $return->tax_adjustment);
        $this->assertEquals(115.0, (float) $return->net_return_amount);

        // Execute return approval and settlement
        app(ApproveSalesReturnAction::class)->run($return, new ApproveSalesReturnDto);
        $return = $return->fresh();
        app(ReceiveSalesReturnAction::class)->run($return, new ReceiveSalesReturnDto(received_quantity: [$return->items->first()->id => 1]));
        $return = $return->fresh();
        app(QcSalesReturnAction::class)->run($return, new QcSalesReturnDto(qc_items: [
            $return->items->first()->id => ['inspected_quantity' => 1, 'condition' => 'sellable', 'disposition' => 'restore_to_stock'],
        ]));
        $return = $return->fresh();

        app(RefundSalesReturnAction::class)->run($return, new RefundSalesReturnDto(refund_splits: [
            ['payment_method' => 'adjust_due', 'amount' => 115.0],
        ]));

        // Order due should now be completely 0
        $order = $order->fresh();
        $this->assertEquals(0.0, (float) $order->due_amount);
        $this->assertSame('refunded', $order->payment_status);

        // Verify accounting voucher: Debit Sales (100) + Debit Tax Payable (15) = Credit Receivable (115)
        $voucher = Voucher::where('reference_number', $return->return_number)->first();
        $this->assertNotNull($voucher);
        $this->assertEquals(115.0, (float) $voucher->total_amount);

        $salesDebit = VoucherEntry::where('voucher_id', $voucher->id)->where('ledger_account_id', $sales->id)->where('entry_type', 'debit')->first();
        $taxDebit = VoucherEntry::where('voucher_id', $voucher->id)->where('ledger_account_id', $taxPayable->id)->where('entry_type', 'debit')->first();
        $recCredit = VoucherEntry::where('voucher_id', $voucher->id)->where('ledger_account_id', $rec->id)->where('entry_type', 'credit')->first();

        $this->assertNotNull($salesDebit);
        $this->assertEquals(100.0, (float) $salesDebit->amount);

        $this->assertNotNull($taxDebit);
        $this->assertEquals(15.0, (float) $taxDebit->amount);

        $this->assertNotNull($recCredit);
        $this->assertEquals(115.0, (float) $recCredit->amount);
    }

    public function test_tax_payable_is_auto_created_when_missing_and_debited_on_return(): void
    {
        $this->initTenant('tenant-tax-autocreate');
        $user = $this->actingUser('tenant-tax-autocreate');
        $product = $this->makeProduct('tenant-tax-autocreate', 'SKU-TAX-AUTO', 10, 50, 100);
        $warehouse = $this->makeWarehouse('tenant-tax-autocreate');
        $customer = $this->makeCustomer('tenant-tax-autocreate');

        $sales = LedgerAccount::create([
            'tenant_id' => 'tenant-tax-autocreate',
            'code' => 'SALES001',
            'name' => 'Sales',
            'type' => 'income',
            'balance_type' => 'credit',
            'is_active' => true,
        ]);
        $rec = LedgerAccount::create([
            'tenant_id' => 'tenant-tax-autocreate',
            'code' => 'REC001',
            'name' => 'Receivable',
            'type' => 'asset',
            'balance_type' => 'debit',
            'is_active' => true,
        ]);

        // Note: TAX001 is intentionally NOT created beforehand to test auto-creation fallback!

        $order = SalesOrder::create([
            'tenant_id' => 'tenant-tax-autocreate',
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'order_type' => SalesOrder::TYPE_POS,
            'status' => SalesOrder::STATUS_COMPLETED,
            'order_date' => now(),
            'subtotal' => 200,
            'tax_rate' => 10,
            'tax_amount' => 20,
            'total_amount' => 220,
            'paid_amount' => 0,
            'due_amount' => 220,
            'payment_status' => 'pending',
        ]);

        $item = SalesOrderItem::create([
            'tenant_id' => 'tenant-tax-autocreate',
            'sales_order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 100,
            'unit_cost' => 50,
            'tax_rate' => 10,
            'tax_amount' => 20,
            'subtotal' => 200,
            'total_amount' => 220,
        ]);

        $return = app(SalesReturnService::class)->createReturnRequest([
            'sales_order_id' => $order->id,
            'items' => [
                [
                    'sales_order_item_id' => $item->id,
                    'return_quantity' => 2,
                    'settlement_type' => 'adjust_due',
                ],
            ],
            'restocking_fee' => 0,
        ], $user);

        app(ApproveSalesReturnAction::class)->run($return, new ApproveSalesReturnDto);
        $return = $return->fresh();
        app(ReceiveSalesReturnAction::class)->run($return, new ReceiveSalesReturnDto(received_quantity: [$return->items->first()->id => 2]));
        $return = $return->fresh();
        app(QcSalesReturnAction::class)->run($return, new QcSalesReturnDto(qc_items: [
            $return->items->first()->id => ['inspected_quantity' => 2, 'condition' => 'sellable', 'disposition' => 'restore_to_stock'],
        ]));
        $return = $return->fresh();

        app(RefundSalesReturnAction::class)->run($return, new RefundSalesReturnDto(refund_splits: [
            ['payment_method' => 'adjust_due', 'amount' => 220.0],
        ]));

        // Verify TAX001 was auto-created
        $autoTaxAccount = LedgerAccount::where('tenant_id', 'tenant-tax-autocreate')
            ->where('code', 'TAX001')
            ->first();
        $this->assertNotNull($autoTaxAccount);
        $this->assertSame('Tax / VAT Payable', $autoTaxAccount->name);
        $this->assertSame('liability', $autoTaxAccount->type);

        // Verify voucher entry debit to TAX001
        $voucher = Voucher::where('reference_number', $return->return_number)->first();
        $this->assertNotNull($voucher);
        $taxDebit = VoucherEntry::where('voucher_id', $voucher->id)
            ->where('ledger_account_id', $autoTaxAccount->id)
            ->where('entry_type', 'debit')
            ->first();
        $this->assertNotNull($taxDebit);
        $this->assertEquals(20.0, (float) $taxDebit->amount);
    }

    public function test_multi_item_exchange_deducts_stock_and_records_payment(): void
    {
        $this->initTenant('tenant-exchange-multi');
        $user = $this->actingUser('tenant-exchange-multi');
        $productOriginal = $this->makeProduct('tenant-exchange-multi', 'SKU-ORIG', 10, 100, 200);
        $productNew1 = $this->makeProduct('tenant-exchange-multi', 'SKU-NEW1', 20, 50, 150);
        $productNew2 = $this->makeProduct('tenant-exchange-multi', 'SKU-NEW2', 20, 80, 200);
        $warehouse = $this->makeWarehouse('tenant-exchange-multi');
        $customer = $this->makeCustomer('tenant-exchange-multi');

        $order = SalesOrder::create([
            'tenant_id' => 'tenant-exchange-multi',
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'order_type' => SalesOrder::TYPE_POS,
            'status' => SalesOrder::STATUS_COMPLETED,
            'order_date' => now(),
            'total_amount' => 200,
            'paid_amount' => 200,
            'due_amount' => 0,
            'payment_status' => 'paid',
        ]);

        $item = SalesOrderItem::create([
            'tenant_id' => 'tenant-exchange-multi',
            'sales_order_id' => $order->id,
            'product_id' => $productOriginal->id,
            'quantity' => 1,
            'unit_price' => 200,
            'unit_cost' => 100,
            'subtotal' => 200,
            'total_amount' => 200,
        ]);

        $return = $this->runCreateReturn($order, $item, 1);
        app(ApproveSalesReturnAction::class)->run($return, new ApproveSalesReturnDto);
        $return = $return->fresh();
        app(ReceiveSalesReturnAction::class)->run($return, new ReceiveSalesReturnDto(received_quantity: [$return->items->first()->id => 1]));
        $return = $return->fresh();
        app(QcSalesReturnAction::class)->run($return, new QcSalesReturnDto(qc_items: [
            $return->items->first()->id => ['inspected_quantity' => 1, 'condition' => 'sellable', 'disposition' => 'restore_to_stock'],
        ]));
        $return = $return->fresh();

        // Customer buys 2 products: ProductNew1 (qty 1 @ 150) + ProductNew2 (qty 1 @ 200) = 350 BDT
        // Return credit covers 200 BDT. Remaining difference is 150 BDT.
        // Customer pays 100 BDT cash now; remaining 50 BDT is due.
        $replacementOrder = app(SalesReturnService::class)->processExchangeReplacement(
            $return,
            [
                [
                    'product_id' => $productNew1->id,
                    'quantity' => 1,
                    'unit_price' => 150,
                    'unit_cost' => 50,
                ],
                [
                    'product_id' => $productNew2->id,
                    'quantity' => 1,
                    'unit_price' => 200,
                    'unit_cost' => 80,
                ],
            ],
            $user,
            [
                'method' => 'cash',
                'amount' => 100,
            ]
        );

        $this->assertNotNull($replacementOrder);
        $this->assertEquals(350.0, (float) $replacementOrder->total_amount);
        $this->assertEquals(300.0, (float) $replacementOrder->paid_amount); // 200 credit + 100 cash
        $this->assertEquals(50.0, (float) $replacementOrder->due_amount);
        $this->assertSame('partial', $replacementOrder->payment_status);

        // Verify stock was deducted for both replacement items
        $this->assertEquals(19.0, (float) $productNew1->fresh()->stock_quantity);
        $this->assertEquals(19.0, (float) $productNew2->fresh()->stock_quantity);

        // Verify Return is marked completed and linked
        $return = $return->fresh();
        $this->assertSame(SalesReturn::STATUS_COMPLETED, $return->status);
        $this->assertEquals($replacementOrder->id, $return->replacement_sales_order_id);
    }

    public function test_pos_checkout_with_exchange_return_id_settles_voucher_and_deducts_credit(): void
    {
        $this->initTenant('tenant-exchange-pos');
        $user = $this->actingUser('tenant-exchange-pos');
        $productOriginal = $this->makeProduct('tenant-exchange-pos', 'SKU-ORIG-P', 10, 100, 250);
        $productNew = $this->makeProduct('tenant-exchange-pos', 'SKU-NEW-P', 20, 150, 400);
        $warehouse = $this->makeWarehouse('tenant-exchange-pos');
        $customer = $this->makeCustomer('tenant-exchange-pos');

        $order = SalesOrder::create([
            'tenant_id' => 'tenant-exchange-pos',
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'order_type' => SalesOrder::TYPE_POS,
            'status' => SalesOrder::STATUS_COMPLETED,
            'order_date' => now(),
            'total_amount' => 250,
            'paid_amount' => 250,
            'due_amount' => 0,
            'payment_status' => 'paid',
        ]);

        $item = SalesOrderItem::create([
            'tenant_id' => 'tenant-exchange-pos',
            'sales_order_id' => $order->id,
            'product_id' => $productOriginal->id,
            'quantity' => 1,
            'unit_price' => 250,
            'unit_cost' => 100,
            'subtotal' => 250,
            'total_amount' => 250,
        ]);

        $return = $this->runCreateReturn($order, $item, 1);
        app(ApproveSalesReturnAction::class)->run($return, new ApproveSalesReturnDto);
        $return = $return->fresh();
        app(ReceiveSalesReturnAction::class)->run($return, new ReceiveSalesReturnDto(received_quantity: [$return->items->first()->id => 1]));
        $return = $return->fresh();
        app(QcSalesReturnAction::class)->run($return, new QcSalesReturnDto(qc_items: [
            $return->items->first()->id => ['inspected_quantity' => 1, 'condition' => 'sellable', 'disposition' => 'restore_to_stock'],
        ]));
        $return = $return->fresh();

        $checkoutDto = new PosCheckoutDto(
            customer_id: $customer->id,
            warehouse_id: $warehouse->id,
            items: [
                [
                    'product_id' => $productNew->id,
                    'quantity' => 1,
                    'unit_price' => 400.0,
                ],
            ],
            payment_method: 'cash',
            payment_amount: 150.0, // Remaining difference after 250 credit
            exchange_return_id: $return->id,
        );

        $result = app(PosCheckoutAction::class)->run($checkoutDto);
        $this->assertTrue($result['success']);
        $newOrderId = $result['data']['order']['id'];

        $newOrder = SalesOrder::find($newOrderId);
        $this->assertNotNull($newOrder);
        $this->assertEquals(400.0, (float) $newOrder->total_amount);
        $this->assertEquals(400.0, (float) $newOrder->paid_amount); // 250 credit + 150 cash
        $this->assertEquals(0.0, (float) $newOrder->due_amount);
        $this->assertSame('paid', $newOrder->payment_status);

        // Verify return voucher is completed and linked
        $return = $return->fresh();
        $this->assertSame(SalesReturn::STATUS_COMPLETED, $return->status);
        $this->assertEquals($newOrder->id, $return->replacement_sales_order_id);
    }

    public function test_sales_order_create_with_exchange_return_id_settles_voucher_and_deducts_credit(): void
    {
        $this->initTenant('tenant-exchange-so');
        $user = $this->actingUser('tenant-exchange-so');
        $productOriginal = $this->makeProduct('tenant-exchange-so', 'SKU-SO-ORIG', 10, 100, 200);
        $productNew = $this->makeProduct('tenant-exchange-so', 'SKU-SO-NEW', 20, 150, 350);
        $warehouse = $this->makeWarehouse('tenant-exchange-so');
        $customer = $this->makeCustomer('tenant-exchange-so');

        StockLedger::create([
            'tenant_id' => 'tenant-exchange-so',
            'product_id' => $productNew->id,
            'warehouse_id' => $warehouse->id,
            'transaction_type' => StockLedger::TYPE_IN,
            'quantity' => 20,
            'balance_quantity' => 20,
            'unit_cost' => 150,
            'total_cost' => 3000,
            'transaction_date' => now(),
        ]);

        $order = SalesOrder::create([
            'tenant_id' => 'tenant-exchange-so',
            'warehouse_id' => $warehouse->id,
            'customer_id' => $customer->id,
            'order_type' => SalesOrder::TYPE_RETAIL,
            'status' => SalesOrder::STATUS_COMPLETED,
            'order_date' => now(),
            'total_amount' => 200.0,
            'paid_amount' => 200.0,
            'due_amount' => 0.0,
            'payment_status' => 'paid',
        ]);

        $item = SalesOrderItem::create([
            'tenant_id' => 'tenant-exchange-so',
            'sales_order_id' => $order->id,
            'product_id' => $productOriginal->id,
            'quantity' => 1,
            'unit_price' => 200.0,
            'unit_cost' => 100.0,
            'subtotal' => 200.0,
            'total_amount' => 200.0,
        ]);

        $return = SalesReturn::create([
            'tenant_id' => 'tenant-exchange-so',
            'return_number' => 'SR-TEST-SO-001',
            'sales_order_id' => $order->id,
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'status' => SalesReturn::STATUS_INSPECTED,
            'return_mode' => SalesReturn::MODE_EXCHANGE,
            'subtotal' => 200.0,
            'net_return_amount' => 200.0,
            'is_stock_posted' => true,
            'created_by' => $user->id,
        ]);

        $dto = new CreateSalesOrderDto(
            customer_id: $customer->id,
            warehouse_id: $warehouse->id,
            order_type: 'retail',
            status: SalesOrder::STATUS_COMPLETED,
            total_amount: 350.0,
            paid_amount: 150.0, // Remaining difference after 200 return credit
            payment_method: 'cash',
            exchange_return_id: $return->id,
            items: [
                [
                    'product_id' => $productNew->id,
                    'quantity' => 1,
                    'unit_price' => 350.0,
                ],
            ],
        );

        $newOrder = app(CreateSalesOrderAction::class)->run($dto);

        $this->assertNotNull($newOrder);
        $this->assertEquals(350.0, (float) $newOrder->total_amount);
        $this->assertEquals(350.0, (float) $newOrder->paid_amount); // 200 exchange credit + 150 cash
        $this->assertEquals(0.0, (float) $newOrder->due_amount);
        $this->assertSame('paid', $newOrder->payment_status);

        // Verify return voucher is completed and linked
        $return = $return->fresh();
        $this->assertSame(SalesReturn::STATUS_COMPLETED, $return->status);
        $this->assertEquals($newOrder->id, $return->replacement_sales_order_id);

        // Verify SalesReturnRefund record exists with exchange method
        $refund = SalesReturnRefund::where('sales_return_id', $return->id)->first();
        $this->assertNotNull($refund);
        $this->assertSame(SalesReturnRefund::METHOD_EXCHANGE, $refund->payment_method);
        $this->assertEquals(200.0, (float) $refund->amount);
        $this->assertEquals($newOrder->order_number, $refund->reference_no);

        // Verify Payment records exist (one store_credit for 200, one cash for 150)
        $exchangePayment = Payment::where('sales_order_id', $newOrder->id)
            ->where('payment_method', Payment::METHOD_STORE_CREDIT)
            ->first();
        $this->assertNotNull($exchangePayment);
        $this->assertEquals(200.0, (float) $exchangePayment->amount);
        $this->assertEquals($return->return_number, $exchangePayment->reference_number);

        $cashPayment = Payment::where('sales_order_id', $newOrder->id)
            ->where('payment_method', Payment::METHOD_CASH)
            ->first();
        $this->assertNotNull($cashPayment);
        $this->assertEquals(150.0, (float) $cashPayment->amount);
    }

    public function test_get_return_index_data_includes_warehouses_and_extended_stats(): void
    {
        $tenantId = 'tenant-repo-idx';
        $this->initTenant($tenantId);
        $user = $this->actingUser($tenantId);
        $product = $this->makeProduct($tenantId, 'SKU-REPO-IDX', 10, 50.0, 100.0);
        $sale = $this->makeCompletedSale($tenantId, $product, 2, 100.0, 200.0);
        $order = $sale['order'];
        $item = $sale['item'];
        $warehouse = $sale['warehouse'];

        $return = $this->runCreateReturn($order, $item, 1);

        SalesReturnRefund::create([
            'tenant_id' => $tenantId,
            'sales_return_id' => $return->id,
            'payment_method' => SalesReturnRefund::METHOD_ADJUST_DUE,
            'amount' => 50.0,
            'status' => SalesReturnRefund::STATUS_COMPLETED,
        ]);

        $repo = app(SalesRepositoryInterface::class);
        $data = $repo->getReturnIndexData(['warehouse_id' => $warehouse->id]);

        $this->assertArrayHasKey('returns', $data);
        $this->assertArrayHasKey('stats', $data);
        $this->assertArrayHasKey('warehouses', $data);
        $this->assertArrayHasKey('total_due_adjusted', $data['stats']);
        $this->assertEquals(50.0, $data['stats']['total_due_adjusted']);
        $this->assertArrayHasKey('unsettled_amount', $data['stats']);
        $this->assertArrayHasKey('restocked_valuation_bdt', $data['stats']);
        $this->assertCount(1, $data['returns']);
        $this->assertSame($return->id, $data['returns']->first()->id);
    }

    public function test_get_return_detail_eager_loads_gl_vouchers_and_relations(): void
    {
        $tenantId = 'tenant-repo-detail';
        $this->initTenant($tenantId);
        $user = $this->actingUser($tenantId);
        $this->makeLedgerAccounts($tenantId);
        LedgerAccount::create([
            'tenant_id' => $tenantId,
            'code' => 'INV001',
            'name' => 'Inventory',
            'type' => 'asset',
            'balance_type' => 'debit',
            'is_active' => true,
        ]);
        LedgerAccount::create([
            'tenant_id' => $tenantId,
            'code' => 'COGS001',
            'name' => 'Cost of Goods Sold',
            'type' => 'expense',
            'balance_type' => 'debit',
            'is_active' => true,
        ]);

        $product = $this->makeProduct($tenantId, 'SKU-REPO-DET', 10, 50.0, 100.0);
        $sale = $this->makeCompletedSale($tenantId, $product, 1, 100.0, 100.0);
        $order = $sale['order'];
        $item = $sale['item'];

        $return = $this->runCreateReturn($order, $item, 1);

        app(ApproveSalesReturnAction::class)->run($return, new ApproveSalesReturnDto);
        $return = $return->fresh();
        app(ReceiveSalesReturnAction::class)->run($return, new ReceiveSalesReturnDto(received_quantity: [$return->items->first()->id => 1]));
        $return = $return->fresh();

        app(QcSalesReturnAction::class)->run($return, new QcSalesReturnDto(qc_items: [
            $return->items->first()->id => ['inspected_quantity' => 1, 'condition' => 'sellable', 'disposition' => 'restore_to_stock'],
        ]));
        $return = $return->fresh();

        app(RefundSalesReturnAction::class)->run($return, new RefundSalesReturnDto(refund_splits: [
            ['payment_method' => 'cash', 'amount' => 100.0],
        ]));

        $repo = app(SalesRepositoryInterface::class);
        $detail = $repo->getReturnDetail($return->id);

        $this->assertNotNull($detail);
        $this->assertNotNull($detail->restockVoucher);
        $this->assertNotEmpty($detail->refunds);
        $this->assertNotNull($detail->refunds->first()->voucher);
        $this->assertTrue($detail->relationLoaded('stockMovements'));
        $this->assertTrue($detail->relationLoaded('dueTransactions'));
        $this->assertCount(1, $detail->stockMovements);
        $this->assertEquals(50.0, (float) $detail->stockMovements->first()->unit_cost);
    }

    public function test_adjust_due_cascades_across_multiple_unpaid_orders_and_reversal(): void
    {
        $tenantId = 'tenant-fifo-cascade';
        $this->initTenant($tenantId);
        $user = $this->actingUser($tenantId);
        $warehouse = $this->makeWarehouse($tenantId);
        $customer = $this->makeCustomer($tenantId);
        $customer->update(['due_balance' => 100.0]);

        $product = $this->makeProduct($tenantId, 'SKU-FIFO-1', 50, 50.0, 100.0);

        // Seed orders inside transaction
        DB::transaction(function () use ($tenantId, $customer, $warehouse, $product, &$order1, &$item1, &$order2, &$order3) {
            // Order 1: Returned Order (Total 500, Paid 300, Due 200)
            $order1 = SalesOrder::create([
                'tenant_id' => $tenantId,
                'customer_id' => $customer->id,
                'warehouse_id' => $warehouse->id,
                'order_number' => 'ORD-FIFO-001',
                'order_type' => SalesOrder::TYPE_RETAIL,
                'status' => SalesOrder::STATUS_COMPLETED,
                'order_date' => now()->subDays(3),
                'total_amount' => 500.0,
                'paid_amount' => 300.0,
                'due_amount' => 200.0,
                'payment_status' => 'partial',
            ]);
            $item1 = SalesOrderItem::create([
                'tenant_id' => $tenantId,
                'sales_order_id' => $order1->id,
                'product_id' => $product->id,
                'quantity' => 5,
                'unit_price' => 100.0,
                'subtotal' => 500.0,
                'total' => 500.0,
            ]);

            // Order 2: Other unpaid order (Total 300, Paid 0, Due 300)
            $order2 = SalesOrder::create([
                'tenant_id' => $tenantId,
                'customer_id' => $customer->id,
                'warehouse_id' => $warehouse->id,
                'order_number' => 'ORD-FIFO-002',
                'order_type' => SalesOrder::TYPE_RETAIL,
                'status' => SalesOrder::STATUS_COMPLETED,
                'order_date' => now()->subDays(2),
                'total_amount' => 300.0,
                'paid_amount' => 0.0,
                'due_amount' => 300.0,
                'payment_status' => 'pending',
            ]);

            // Order 3: Other unpaid order (Total 500, Paid 0, Due 500)
            $order3 = SalesOrder::create([
                'tenant_id' => $tenantId,
                'customer_id' => $customer->id,
                'warehouse_id' => $warehouse->id,
                'order_number' => 'ORD-FIFO-003',
                'order_type' => SalesOrder::TYPE_RETAIL,
                'status' => SalesOrder::STATUS_COMPLETED,
                'order_date' => now()->subDay(),
                'total_amount' => 500.0,
                'paid_amount' => 0.0,
                'due_amount' => 500.0,
                'payment_status' => 'pending',
            ]);
        });

        // Create return of 5 items from Order 1 (net return: 500)
        $return = $this->runCreateReturn($order1, $item1, 5);
        app(ApproveSalesReturnAction::class)->run($return, new ApproveSalesReturnDto);
        $return = $return->fresh();
        app(ReceiveSalesReturnAction::class)->run($return, new ReceiveSalesReturnDto(received_quantity: [$return->items->first()->id => 5]));
        $return = $return->fresh();
        app(QcSalesReturnAction::class)->run($return, new QcSalesReturnDto(qc_items: [
            $return->items->first()->id => ['inspected_quantity' => 5, 'condition' => 'sellable', 'disposition' => 'restore_to_stock'],
        ]));
        $return = $return->fresh();

        // Net return value is 500. Settle full 500 via adjust_due:
        // Tier 1: Order 1 due (200) -> 0
        // Tier 2: Order 2 due (300) -> 0
        app(RefundSalesReturnAction::class)->run($return, new RefundSalesReturnDto(refund_splits: [
            ['payment_method' => 'adjust_due', 'amount' => 500.0],
        ]));

        $order1->refresh();
        $order2->refresh();
        $order3->refresh();

        $this->assertEquals(0.0, (float) $order1->due_amount);
        $this->assertEquals(0.0, (float) $order2->due_amount);
        $this->assertEquals('paid', $order2->payment_status);
        $this->assertEquals(300.0, (float) $order2->paid_amount);
        $this->assertEquals(500.0, (float) $order3->due_amount);

        // Verify recalculateDueAndPaymentStatus preserves paid status on Order 2
        $order2->recalculateDueAndPaymentStatus();
        $order2->refresh();
        $this->assertEquals(0.0, (float) $order2->due_amount);
        $this->assertEquals('paid', $order2->payment_status);

        // Verify Payment record was created for Order 2
        $payment2 = Payment::where('sales_order_id', $order2->id)->first();
        $this->assertNotNull($payment2);
        $this->assertEquals(Payment::METHOD_CREDIT, $payment2->payment_method);
        $this->assertEquals(300.0, (float) $payment2->amount);
        $this->assertStringStartsWith('RET-ADJ-', $payment2->reference_number);

        // Test Reversal
        $refund = $return->refunds()->first();
        $this->assertNotNull($refund);
        app(ReverseSalesReturnRefundAction::class)->run($return, $refund, 'Testing reversal');

        $order1->refresh();
        $order2->refresh();
        $payment2->refresh();

        $this->assertEquals(Payment::STATUS_CANCELLED, $payment2->status);
        $this->assertEquals(0.0, (float) $order2->paid_amount);
        $this->assertEquals(300.0, (float) $order2->due_amount);
        $this->assertEquals(200.0, (float) $order1->due_amount);
    }
}
