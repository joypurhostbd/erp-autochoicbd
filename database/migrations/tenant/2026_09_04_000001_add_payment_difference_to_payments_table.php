<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            // Customer paid LESS than due — the unpaid difference recorded as Payment Difference (NOT a discount).
            $table->decimal('settlement_adjustment', 18, 2)->default(0.00)->after('amount');
            // Direction: 'under_paid' | 'over_paid' | null
            $table->string('settlement_type', 20)->nullable()->after('settlement_adjustment');
            // Reference to customer-level adjustment pool record
            $table->unsignedBigInteger('customer_adjustment_id')->nullable()->after('settlement_type');

            $table->index(['tenant_id', 'settlement_type']);
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'settlement_type']);
            $table->dropColumn(['customer_adjustment_id', 'settlement_type', 'settlement_adjustment']);
        });
    }
};
