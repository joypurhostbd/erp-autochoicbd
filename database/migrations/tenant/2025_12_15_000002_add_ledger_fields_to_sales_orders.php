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
            $table->timestamp('ledger_posted_at')->nullable()->after('completed_at');
            $table->foreignId('ledger_posted_by')->nullable()->after('ledger_posted_at')->constrained('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->dropForeign(['ledger_posted_by']);
            $table->dropColumn(['ledger_posted_at', 'ledger_posted_by']);
        });
    }
};
