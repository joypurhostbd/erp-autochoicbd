<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Adds user_id foreign key column to central tenants table to link tenant owners.
     */
    public function up(): void
    {
        if (Schema::connection('central')->hasTable('tenants') && ! Schema::connection('central')->hasColumn('tenants', 'user_id')) {
            Schema::connection('central')->table('tenants', function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::connection('central')->hasTable('tenants') && Schema::connection('central')->hasColumn('tenants', 'user_id')) {
            Schema::connection('central')->table('tenants', function (Blueprint $table) {
                $table->dropForeign(['user_id']);
                $table->dropColumn('user_id');
            });
        }
    }
};
