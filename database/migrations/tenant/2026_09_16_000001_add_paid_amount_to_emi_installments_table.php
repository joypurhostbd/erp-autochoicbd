<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('emi_installments', function (Blueprint $table) {
            if (! Schema::hasColumn('emi_installments', 'paid_amount')) {
                $table->decimal('paid_amount', 12, 2)->default(0.00)->after('amount');
            }
        });
    }

    public function down(): void
    {
        Schema::table('emi_installments', function (Blueprint $table) {
            if (Schema::hasColumn('emi_installments', 'paid_amount')) {
                $table->dropColumn('paid_amount');
            }
        });
    }
};
