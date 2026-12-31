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
        if (Schema::hasTable('customers') && ! Schema::hasColumn('customers', 'assigned_employee_id')) {
            Schema::table('customers', function (Blueprint $table) {
                $after = Schema::hasColumn('customers', 'assigned_user_id') ? 'assigned_user_id' : 'customer_group';
                $table->unsignedBigInteger('assigned_employee_id')->nullable()->after($after);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('customers') && Schema::hasColumn('customers', 'assigned_employee_id')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->dropColumn('assigned_employee_id');
            });
        }
    }
};
