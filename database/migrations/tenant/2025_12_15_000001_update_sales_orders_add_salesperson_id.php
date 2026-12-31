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
        Schema::table('sales_orders', function (Blueprint $table) {
            // Add salesperson_id column
            $table->foreignId('salesperson_id')->nullable()->after('created_by')->constrained('users')->onDelete('set null');

            // Keep salesperson as nullable string for backward compatibility (can be removed later)
            // $table->dropColumn('salesperson'); // Uncomment after data migration if needed
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->dropForeign(['salesperson_id']);
            $table->dropColumn('salesperson_id');
        });
    }
};
