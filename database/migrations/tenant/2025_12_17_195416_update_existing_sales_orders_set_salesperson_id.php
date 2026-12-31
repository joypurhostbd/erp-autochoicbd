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
        // Update existing sales orders to set salesperson_id = created_by if salesperson_id is null
        // created_by is stored as string, so we need to cast it to integer
        DB::statement("
            UPDATE sales_orders 
            SET salesperson_id = created_by::bigint 
            WHERE salesperson_id IS NULL 
            AND created_by IS NOT NULL
            AND created_by ~ '^[0-9]+$'
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // This migration cannot be reversed as we don't know which orders originally had null salesperson_id
    }
};
