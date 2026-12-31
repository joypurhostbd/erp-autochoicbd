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
                $table->string('payment_method', 64)->nullable()->after('note');
                $table->unsignedBigInteger('payment_bank_id')->nullable()->after('payment_method');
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
                $table->dropColumn(['payment_method', 'payment_bank_id']);
            });
        }
    }
};
