<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Add 'bank' to payment_method allowed values for sales_orders and payments.
     */
    public function up(): void
    {
        // sales_orders: allow 'bank'
        DB::statement('ALTER TABLE sales_orders DROP CONSTRAINT IF EXISTS sales_orders_payment_method_check');
        DB::statement("ALTER TABLE sales_orders ADD CONSTRAINT sales_orders_payment_method_check CHECK (payment_method IN ('cash', 'card', 'bkash', 'nagad', 'rocket', 'sslcommerz', 'credit', 'mixed', 'store_credit', 'bank'))");

        // payments: allow 'bank'
        DB::statement('ALTER TABLE payments DROP CONSTRAINT IF EXISTS payments_payment_method_check');
        DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_payment_method_check CHECK (payment_method IN ('cash', 'card', 'bkash', 'nagad', 'rocket', 'sslcommerz', 'credit', 'store_credit', 'bank'))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('ALTER TABLE sales_orders DROP CONSTRAINT IF EXISTS sales_orders_payment_method_check');
        DB::statement("ALTER TABLE sales_orders ADD CONSTRAINT sales_orders_payment_method_check CHECK (payment_method IN ('cash', 'card', 'bkash', 'nagad', 'rocket', 'sslcommerz', 'credit', 'mixed', 'store_credit'))");

        DB::statement('ALTER TABLE payments DROP CONSTRAINT IF EXISTS payments_payment_method_check');
        DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_payment_method_check CHECK (payment_method IN ('cash', 'card', 'bkash', 'nagad', 'rocket', 'sslcommerz', 'credit', 'store_credit'))");
    }
};
