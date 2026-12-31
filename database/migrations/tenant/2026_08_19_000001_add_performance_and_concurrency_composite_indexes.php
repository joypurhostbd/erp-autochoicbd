<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Sales Orders Composite Indexes
        if (Schema::hasTable('sales_orders')) {
            Schema::table('sales_orders', function (Blueprint $table) {
                $table->index(['tenant_id', 'status', 'order_date'], 'so_tenant_status_date_idx');
                $table->index(['tenant_id', 'warehouse_id', 'order_date'], 'so_tenant_wh_date_idx');
                $table->index(['tenant_id', 'customer_id', 'order_date'], 'so_tenant_cust_date_idx');
            });
        }

        // 2. Sales Order Items Composite Indexes
        if (Schema::hasTable('sales_order_items')) {
            Schema::table('sales_order_items', function (Blueprint $table) {
                $table->index(['tenant_id', 'sales_order_id', 'product_id'], 'soi_tenant_so_prod_idx');
            });
        }

        // 3. Purchase Orders Composite Indexes
        if (Schema::hasTable('purchase_orders')) {
            Schema::table('purchase_orders', function (Blueprint $table) {
                $table->index(['tenant_id', 'status', 'order_date'], 'po_tenant_status_date_idx');
                $table->index(['tenant_id', 'warehouse_id', 'order_date'], 'po_tenant_wh_date_idx');
                $table->index(['tenant_id', 'supplier_id', 'order_date'], 'po_tenant_supp_date_idx');
            });
        }

        // 4. Stock Ledgers Composite Indexes
        if (Schema::hasTable('stock_ledgers')) {
            Schema::table('stock_ledgers', function (Blueprint $table) {
                $table->index(['tenant_id', 'product_id', 'warehouse_id', 'transaction_date'], 'sl_tenant_prod_wh_date_idx');
                $table->index(['tenant_id', 'transaction_type', 'transaction_date'], 'sl_tenant_type_date_idx');
            });
        }

        // 5. Voucher Entries Composite Indexes
        if (Schema::hasTable('voucher_entries')) {
            Schema::table('voucher_entries', function (Blueprint $table) {
                $table->index(['tenant_id', 'ledger_account_id', 'entry_type'], 've_tenant_acct_type_idx');
            });
        }

        // 6. Vouchers Idempotency Token & Composite Indexes
        if (Schema::hasTable('vouchers')) {
            Schema::table('vouchers', function (Blueprint $table) {
                if (! Schema::hasColumn('vouchers', 'idempotency_token')) {
                    $table->string('idempotency_token', 128)->nullable()->index('vouchers_idempotency_token_idx');
                }
                $table->index(['tenant_id', 'voucher_type', 'voucher_date'], 'vouchers_tenant_type_date_idx');
                $table->index(['tenant_id', 'status', 'voucher_date'], 'vouchers_tenant_status_date_idx');
            });
        }

        // 7. Payments Composite Indexes
        if (Schema::hasTable('payments')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->index(['tenant_id', 'sales_order_id', 'status'], 'payments_tenant_so_status_idx');
            });
        }

        // 8. Sales Returns Composite Indexes
        if (Schema::hasTable('sales_returns')) {
            Schema::table('sales_returns', function (Blueprint $table) {
                $table->index(['tenant_id', 'sales_order_id', 'status'], 'sr_tenant_so_status_idx');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('sales_returns')) {
            Schema::table('sales_returns', function (Blueprint $table) {
                $table->dropIndex('sr_tenant_so_status_idx');
            });
        }

        if (Schema::hasTable('payments')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->dropIndex('payments_tenant_so_status_idx');
            });
        }

        if (Schema::hasTable('vouchers')) {
            Schema::table('vouchers', function (Blueprint $table) {
                $table->dropIndex('vouchers_tenant_status_date_idx');
                $table->dropIndex('vouchers_tenant_type_date_idx');
                if (Schema::hasColumn('vouchers', 'idempotency_token')) {
                    $table->dropIndex('vouchers_idempotency_token_idx');
                    $table->dropColumn('idempotency_token');
                }
            });
        }

        if (Schema::hasTable('voucher_entries')) {
            Schema::table('voucher_entries', function (Blueprint $table) {
                $table->dropIndex('ve_tenant_acct_type_idx');
            });
        }

        if (Schema::hasTable('stock_ledgers')) {
            Schema::table('stock_ledgers', function (Blueprint $table) {
                $table->dropIndex('sl_tenant_type_date_idx');
                $table->dropIndex('sl_tenant_prod_wh_date_idx');
            });
        }

        if (Schema::hasTable('purchase_orders')) {
            Schema::table('purchase_orders', function (Blueprint $table) {
                $table->dropIndex('po_tenant_supp_date_idx');
                $table->dropIndex('po_tenant_wh_date_idx');
                $table->dropIndex('po_tenant_status_date_idx');
            });
        }

        if (Schema::hasTable('sales_order_items')) {
            Schema::table('sales_order_items', function (Blueprint $table) {
                $table->dropIndex('soi_tenant_so_prod_idx');
            });
        }

        if (Schema::hasTable('sales_orders')) {
            Schema::table('sales_orders', function (Blueprint $table) {
                $table->dropIndex('so_tenant_cust_date_idx');
                $table->dropIndex('so_tenant_wh_date_idx');
                $table->dropIndex('so_tenant_status_date_idx');
            });
        }
    }
};
