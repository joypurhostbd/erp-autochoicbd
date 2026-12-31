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
        Schema::create('system_backup_schedules', function (Blueprint $table) {
            $table->id();

            // 1. Primary Automated Schedule
            $table->boolean('is_active')->default(true);
            $table->string('frequency', 20)->default('daily'); // 'hourly', 'daily', 'weekly', 'monthly'
            $table->string('time', 10)->default('03:15'); // '03:15'
            $table->unsignedTinyInteger('day_of_week')->default(0); // 0 = Sunday, 1 = Monday, etc.
            $table->unsignedTinyInteger('day_of_month')->default(1); // 1-28
            $table->enum('mode', ['incremental', 'full'])->default('incremental');
            $table->enum('type', ['all', 'db', 'files'])->default('all');
            $table->enum('scope', ['system_wide', 'central_only'])->default('system_wide');

            // 2. Periodic Full Base Snapshot (Recommended companion for incremental chains)
            $table->boolean('full_backup_enabled')->default(true);
            $table->string('full_backup_frequency', 20)->default('weekly'); // 'weekly', 'monthly'
            $table->unsignedTinyInteger('full_backup_day_of_week')->default(0); // Sunday
            $table->unsignedTinyInteger('full_backup_day_of_month')->default(1);
            $table->string('full_backup_time', 10)->default('01:00');

            // 3. Retention & Pruning Limits
            $table->boolean('retention_enabled')->default(true);
            $table->unsignedSmallInteger('retention_days')->default(30);
            $table->unsignedSmallInteger('keep_minimum_count')->default(14);
            $table->string('prune_time', 10)->default('04:30');

            // 4. Target Destinations
            $table->string('destinations')->default('all');

            // 5. Meta / History
            $table->timestamp('last_run_at')->nullable();
            $table->string('last_run_status', 20)->nullable();
            $table->timestamps();
        });

        // Seed initial default configuration record
        DB::table('system_backup_schedules')->insert([
            'id' => 1,
            'is_active' => true,
            'frequency' => 'daily',
            'time' => '03:15',
            'day_of_week' => 0,
            'day_of_month' => 1,
            'mode' => 'incremental',
            'type' => 'all',
            'scope' => 'system_wide',
            'full_backup_enabled' => true,
            'full_backup_frequency' => 'weekly',
            'full_backup_day_of_week' => 0,
            'full_backup_day_of_month' => 1,
            'full_backup_time' => '01:00',
            'retention_enabled' => true,
            'retention_days' => 30,
            'keep_minimum_count' => 14,
            'prune_time' => '04:30',
            'destinations' => 'all',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('system_backup_schedules');
    }
};
