<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE sales_orders DROP CONSTRAINT IF EXISTS sales_orders_payment_method_check');
        DB::statement("ALTER TABLE sales_orders ADD CONSTRAINT sales_orders_payment_method_check CHECK (payment_method IN ('cash', 'card', 'bkash', 'nagad', 'rocket', 'sslcommerz', 'credit', 'mixed', 'store_credit', 'bank', 'emi'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE sales_orders DROP CONSTRAINT IF EXISTS sales_orders_payment_method_check');
        DB::statement("ALTER TABLE sales_orders ADD CONSTRAINT sales_orders_payment_method_check CHECK (payment_method IN ('cash', 'card', 'bkash', 'nagad', 'rocket', 'sslcommerz', 'credit', 'mixed', 'store_credit', 'bank'))");
    }
};
