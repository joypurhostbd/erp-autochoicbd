<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 18: Performance — Add critical indexes for query optimization.
 *
 * These indexes target the most frequently queried columns
 * identified during the performance audit.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Sales Orders — most queried table
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->index(['status', 'created_at'], 'idx_so_status_created');
            $table->index(['customer_id', 'status'], 'idx_so_customer_status');
            $table->index(['payment_status'], 'idx_so_payment_status');
            $table->index(['order_date'], 'idx_so_order_date');
        });

        // Purchase Orders
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->index(['status', 'created_at'], 'idx_po_status_created');
            $table->index(['supplier_id', 'status'], 'idx_po_supplier_status');
        });

        // Products — frequent lookups
        Schema::table('products', function (Blueprint $table) {
            $table->index(['category_id', 'is_active'], 'idx_prod_category_active');
            $table->index(['sku'], 'idx_prod_sku');
            $table->index(['barcode'], 'idx_prod_barcode');
            $table->index(['stock_quantity'], 'idx_prod_stock');
        });

        // Stock Ledger — high volume
        Schema::table('stock_ledgers', function (Blueprint $table) {
            $table->index(['product_id', 'created_at'], 'idx_sl_product_created');
            $table->index(['warehouse_id', 'created_at'], 'idx_sl_warehouse_created');
            $table->index(['reference_type', 'reference_id'], 'idx_sl_reference');
        });

        // Customers — frequent lookups
        Schema::table('customers', function (Blueprint $table) {
            $table->index(['email'], 'idx_cust_email');
            $table->index(['phone'], 'idx_cust_phone');
            $table->index(['is_active'], 'idx_cust_active');
        });

        // Vouchers — accounting queries
        Schema::table('vouchers', function (Blueprint $table) {
            $table->index(['voucher_type', 'voucher_date'], 'idx_vouch_type_date');
            $table->index(['status'], 'idx_vouch_status');
            $table->index(['reference_number'], 'idx_vouch_reference');
        });

        // Payments — frequent lookups
        Schema::table('payments', function (Blueprint $table) {
            $table->index(['sales_order_id'], 'idx_pay_sales_order');
            $table->index(['payment_method'], 'idx_pay_method');
            $table->index(['created_at'], 'idx_pay_created');
        });
    }

    public function down(): void
    {
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->dropIndex('idx_so_status_created');
            $table->dropIndex('idx_so_customer_status');
            $table->dropIndex('idx_so_payment_status');
            $table->dropIndex('idx_so_order_date');
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropIndex('idx_po_status_created');
            $table->dropIndex('idx_po_supplier_status');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('idx_prod_category_active');
            $table->dropIndex('idx_prod_sku');
            $table->dropIndex('idx_prod_barcode');
            $table->dropIndex('idx_prod_stock');
        });

        Schema::table('stock_ledgers', function (Blueprint $table) {
            $table->dropIndex('idx_sl_product_created');
            $table->dropIndex('idx_sl_warehouse_created');
            $table->dropIndex('idx_sl_reference');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex('idx_cust_email');
            $table->dropIndex('idx_cust_phone');
            $table->dropIndex('idx_cust_active');
        });

        Schema::table('vouchers', function (Blueprint $table) {
            $table->dropIndex('idx_vouch_type_date');
            $table->dropIndex('idx_vouch_status');
            $table->dropIndex('idx_vouch_reference');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex('idx_pay_sales_order');
            $table->dropIndex('idx_pay_method');
            $table->dropIndex('idx_pay_created');
        });
    }
};
