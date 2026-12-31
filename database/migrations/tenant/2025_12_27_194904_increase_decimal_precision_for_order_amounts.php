<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Update purchase_order_items table
        if (Schema::hasTable('purchase_order_items')) {
            DB::statement('ALTER TABLE purchase_order_items ALTER COLUMN subtotal TYPE DECIMAL(18,2)');
            DB::statement('ALTER TABLE purchase_order_items ALTER COLUMN total_amount TYPE DECIMAL(18,2)');
            DB::statement('ALTER TABLE purchase_order_items ALTER COLUMN discount_amount TYPE DECIMAL(18,2)');
            DB::statement('ALTER TABLE purchase_order_items ALTER COLUMN tax_amount TYPE DECIMAL(18,2)');
        }

        // Update purchase_orders table
        if (Schema::hasTable('purchase_orders')) {
            DB::statement('ALTER TABLE purchase_orders ALTER COLUMN subtotal TYPE DECIMAL(18,2)');
            DB::statement('ALTER TABLE purchase_orders ALTER COLUMN total_amount TYPE DECIMAL(18,2)');
            DB::statement('ALTER TABLE purchase_orders ALTER COLUMN discount_amount TYPE DECIMAL(18,2)');
            DB::statement('ALTER TABLE purchase_orders ALTER COLUMN tax_amount TYPE DECIMAL(18,2)');
            DB::statement('ALTER TABLE purchase_orders ALTER COLUMN shipping_cost TYPE DECIMAL(18,2)');
            DB::statement('ALTER TABLE purchase_orders ALTER COLUMN paid_amount TYPE DECIMAL(18,2)');
            DB::statement('ALTER TABLE purchase_orders ALTER COLUMN due_amount TYPE DECIMAL(18,2)');
        }

        // Update sales_order_items table (for consistency)
        if (Schema::hasTable('sales_order_items')) {
            DB::statement('ALTER TABLE sales_order_items ALTER COLUMN subtotal TYPE DECIMAL(18,2)');
            DB::statement('ALTER TABLE sales_order_items ALTER COLUMN total_amount TYPE DECIMAL(18,2)');
            DB::statement('ALTER TABLE sales_order_items ALTER COLUMN discount_amount TYPE DECIMAL(18,2)');
            DB::statement('ALTER TABLE sales_order_items ALTER COLUMN tax_amount TYPE DECIMAL(18,2)');
        }

        // Update sales_orders table (for consistency)
        if (Schema::hasTable('sales_orders')) {
            DB::statement('ALTER TABLE sales_orders ALTER COLUMN subtotal TYPE DECIMAL(18,2)');
            DB::statement('ALTER TABLE sales_orders ALTER COLUMN total_amount TYPE DECIMAL(18,2)');
            DB::statement('ALTER TABLE sales_orders ALTER COLUMN discount_amount TYPE DECIMAL(18,2)');
            DB::statement('ALTER TABLE sales_orders ALTER COLUMN tax_amount TYPE DECIMAL(18,2)');
            DB::statement('ALTER TABLE sales_orders ALTER COLUMN shipping_cost TYPE DECIMAL(18,2)');
            DB::statement('ALTER TABLE sales_orders ALTER COLUMN paid_amount TYPE DECIMAL(18,2)');
            DB::statement('ALTER TABLE sales_orders ALTER COLUMN due_amount TYPE DECIMAL(18,2)');
            DB::statement('ALTER TABLE sales_orders ALTER COLUMN loyalty_points_used TYPE DECIMAL(18,2)');
            DB::statement('ALTER TABLE sales_orders ALTER COLUMN loyalty_points_earned TYPE DECIMAL(18,2)');
            DB::statement('ALTER TABLE sales_orders ALTER COLUMN coupon_discount TYPE DECIMAL(18,2)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert purchase_order_items table
        if (Schema::hasTable('purchase_order_items')) {
            DB::statement('ALTER TABLE purchase_order_items ALTER COLUMN subtotal TYPE DECIMAL(10,2)');
            DB::statement('ALTER TABLE purchase_order_items ALTER COLUMN total_amount TYPE DECIMAL(10,2)');
            DB::statement('ALTER TABLE purchase_order_items ALTER COLUMN discount_amount TYPE DECIMAL(10,2)');
            DB::statement('ALTER TABLE purchase_order_items ALTER COLUMN tax_amount TYPE DECIMAL(10,2)');
        }

        // Revert purchase_orders table
        if (Schema::hasTable('purchase_orders')) {
            DB::statement('ALTER TABLE purchase_orders ALTER COLUMN subtotal TYPE DECIMAL(10,2)');
            DB::statement('ALTER TABLE purchase_orders ALTER COLUMN total_amount TYPE DECIMAL(10,2)');
            DB::statement('ALTER TABLE purchase_orders ALTER COLUMN discount_amount TYPE DECIMAL(10,2)');
            DB::statement('ALTER TABLE purchase_orders ALTER COLUMN tax_amount TYPE DECIMAL(10,2)');
            DB::statement('ALTER TABLE purchase_orders ALTER COLUMN shipping_cost TYPE DECIMAL(10,2)');
            DB::statement('ALTER TABLE purchase_orders ALTER COLUMN paid_amount TYPE DECIMAL(10,2)');
            DB::statement('ALTER TABLE purchase_orders ALTER COLUMN due_amount TYPE DECIMAL(10,2)');
        }

        // Revert sales_order_items table
        if (Schema::hasTable('sales_order_items')) {
            DB::statement('ALTER TABLE sales_order_items ALTER COLUMN subtotal TYPE DECIMAL(10,2)');
            DB::statement('ALTER TABLE sales_order_items ALTER COLUMN total_amount TYPE DECIMAL(10,2)');
            DB::statement('ALTER TABLE sales_order_items ALTER COLUMN discount_amount TYPE DECIMAL(10,2)');
            DB::statement('ALTER TABLE sales_order_items ALTER COLUMN tax_amount TYPE DECIMAL(10,2)');
        }

        // Revert sales_orders table
        if (Schema::hasTable('sales_orders')) {
            DB::statement('ALTER TABLE sales_orders ALTER COLUMN subtotal TYPE DECIMAL(10,2)');
            DB::statement('ALTER TABLE sales_orders ALTER COLUMN total_amount TYPE DECIMAL(10,2)');
            DB::statement('ALTER TABLE sales_orders ALTER COLUMN discount_amount TYPE DECIMAL(10,2)');
            DB::statement('ALTER TABLE sales_orders ALTER COLUMN tax_amount TYPE DECIMAL(10,2)');
            DB::statement('ALTER TABLE sales_orders ALTER COLUMN shipping_cost TYPE DECIMAL(10,2)');
            DB::statement('ALTER TABLE sales_orders ALTER COLUMN paid_amount TYPE DECIMAL(10,2)');
            DB::statement('ALTER TABLE sales_orders ALTER COLUMN due_amount TYPE DECIMAL(10,2)');
            DB::statement('ALTER TABLE sales_orders ALTER COLUMN loyalty_points_used TYPE DECIMAL(10,2)');
            DB::statement('ALTER TABLE sales_orders ALTER COLUMN loyalty_points_earned TYPE DECIMAL(10,2)');
            DB::statement('ALTER TABLE sales_orders ALTER COLUMN coupon_discount TYPE DECIMAL(10,2)');
        }
    }
};
