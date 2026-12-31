<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Drop the existing check constraint if it exists
        DB::statement('
            ALTER TABLE sales_orders 
            DROP CONSTRAINT IF EXISTS sales_orders_payment_method_check;
        ');

        // Add new check constraint that includes store_credit
        DB::statement("
            ALTER TABLE sales_orders 
            ADD CONSTRAINT sales_orders_payment_method_check 
            CHECK (payment_method IN ('cash', 'card', 'bkash', 'nagad', 'rocket', 'sslcommerz', 'credit', 'mixed', 'store_credit'));
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop the check constraint
        DB::statement('
            ALTER TABLE sales_orders 
            DROP CONSTRAINT IF EXISTS sales_orders_payment_method_check;
        ');

        // Re-add the original constraint without store_credit
        DB::statement("
            ALTER TABLE sales_orders 
            ADD CONSTRAINT sales_orders_payment_method_check 
            CHECK (payment_method IN ('cash', 'card', 'bkash', 'nagad', 'rocket', 'sslcommerz', 'credit', 'mixed'));
        ");
    }
};
