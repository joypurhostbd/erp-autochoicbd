<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_commissions', function (Blueprint $table) {
            $table->string('payment_method', 64)->nullable()->after('paid_by');
            $table->unsignedBigInteger('payment_bank_id')->nullable()->after('payment_method');
        });
    }

    public function down(): void
    {
        Schema::table('employee_commissions', function (Blueprint $table) {
            $table->dropColumn(['payment_method', 'payment_bank_id']);
        });
    }
};
