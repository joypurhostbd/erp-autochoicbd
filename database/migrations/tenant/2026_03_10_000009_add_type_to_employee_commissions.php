<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('employee_commissions') && ! Schema::hasColumn('employee_commissions', 'type')) {
            Schema::table('employee_commissions', function (Blueprint $table) {
                $table->string('type', 30)->default('sale')->after('customer_id')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('employee_commissions') && Schema::hasColumn('employee_commissions', 'type')) {
            Schema::table('employee_commissions', function (Blueprint $table) {
                $table->dropColumn('type');
            });
        }
    }
};
