<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('capital_amounts', function (Blueprint $table) {
            if (! Schema::hasColumn('capital_amounts', 'voucher_id')) {
                $table->foreignId('voucher_id')->nullable()->after('cashbank_movement_id')
                    ->constrained('vouchers')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('capital_amounts', function (Blueprint $table) {
            if (Schema::hasColumn('capital_amounts', 'voucher_id')) {
                $table->dropForeign(['voucher_id']);
                $table->dropColumn(['voucher_id']);
            }
        });
    }
};
