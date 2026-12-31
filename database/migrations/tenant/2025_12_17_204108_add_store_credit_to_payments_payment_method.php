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
            ALTER TABLE payments 
            DROP CONSTRAINT IF EXISTS payments_payment_method_check;
        ');

        // Add new check constraint that includes store_credit
        DB::statement("
            ALTER TABLE payments 
            ADD CONSTRAINT payments_payment_method_check 
            CHECK (payment_method IN ('cash', 'card', 'bkash', 'nagad', 'rocket', 'sslcommerz', 'credit', 'store_credit'));
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop the check constraint
        DB::statement('
            ALTER TABLE payments 
            DROP CONSTRAINT IF EXISTS payments_payment_method_check;
        ');

        // Re-add the original constraint without store_credit
        DB::statement("
            ALTER TABLE payments 
            ADD CONSTRAINT payments_payment_method_check 
            CHECK (payment_method IN ('cash', 'card', 'bkash', 'nagad', 'rocket', 'sslcommerz', 'credit'));
        ");
    }
};
