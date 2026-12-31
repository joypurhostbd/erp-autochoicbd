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
        if (Schema::hasTable('customer_due_transactions')) {
            Schema::table('customer_due_transactions', function (Blueprint $table) {
                $table->string('type', 20)->default('debit')->after('amount');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('customer_due_transactions')) {
            Schema::table('customer_due_transactions', function (Blueprint $table) {
                $table->dropColumn('type');
            });
        }
    }
};
