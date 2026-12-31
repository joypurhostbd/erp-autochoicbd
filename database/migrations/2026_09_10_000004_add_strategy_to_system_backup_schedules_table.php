<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('system_backup_schedules', function (Blueprint $table) {
            $table->string('strategy', 40)->default('incremental_with_full')->after('mode');
        });

        // Sync existing record(s) based on current mode & full_backup_enabled flags
        DB::table('system_backup_schedules')->where('id', 1)->update([
            'strategy' => 'incremental_with_full',
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('system_backup_schedules', function (Blueprint $table) {
            $table->dropColumn('strategy');
        });
    }
};
