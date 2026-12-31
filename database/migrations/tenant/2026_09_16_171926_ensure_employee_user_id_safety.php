<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('employees') && Schema::hasColumn('employees', 'user_id')) {
            if (Schema::hasTable('users')) {
                // Nullify orphaned user_id references in employees where user no longer exists
                DB::table('employees')
                    ->whereNotNull('user_id')
                    ->whereNotIn('user_id', DB::table('users')->select('id'))
                    ->update(['user_id' => null]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Safe no-op: Cleaning orphaned references should not be reversed
    }
};
