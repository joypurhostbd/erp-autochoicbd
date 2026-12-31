<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('capital_amounts', function (Blueprint $table) {
            $table->string('deposit_type')->default('cash')->after('amount');
            $table->foreignId('deposit_bank_id')->nullable()->after('deposit_type')
                ->constrained('banks')->onDelete('set null');
            $table->foreignId('cashbank_movement_id')->nullable()->after('deposit_bank_id')
                ->constrained('cash_bank_movements')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('capital_amounts', function (Blueprint $table) {
            $table->dropForeign(['deposit_bank_id']);
            $table->dropForeign(['cashbank_movement_id']);
            $table->dropColumn(['deposit_type', 'deposit_bank_id', 'cashbank_movement_id']);
        });
    }
};
