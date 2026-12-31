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
        if (Schema::hasTable('customers') && ! Schema::hasColumn('customers', 'assigned_user_id')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->unsignedBigInteger('assigned_user_id')->nullable()->after('customer_group');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('customers') && Schema::hasColumn('customers', 'assigned_user_id')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->dropColumn('assigned_user_id');
            });
        }
    }
};
