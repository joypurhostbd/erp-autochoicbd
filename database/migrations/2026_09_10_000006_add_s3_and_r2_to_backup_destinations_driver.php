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
        $driver = Schema::connection('central')->getConnection()->getDriverName();

        if ($driver === 'pgsql') {
            DB::connection('central')->statement('ALTER TABLE backup_destinations DROP CONSTRAINT IF EXISTS backup_destinations_driver_check');
            DB::connection('central')->statement("ALTER TABLE backup_destinations ADD CONSTRAINT backup_destinations_driver_check CHECK (driver::text = ANY (ARRAY['local'::character varying, 'ftp'::character varying, 'sftp'::character varying, 's3'::character varying, 'r2'::character varying]::text[]))");
        } elseif ($driver === 'mysql') {
            DB::connection('central')->statement("ALTER TABLE backup_destinations MODIFY COLUMN driver ENUM('local', 'ftp', 'sftp', 's3', 'r2') NOT NULL");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = Schema::connection('central')->getConnection()->getDriverName();

        if ($driver === 'pgsql') {
            DB::connection('central')->statement('ALTER TABLE backup_destinations DROP CONSTRAINT IF EXISTS backup_destinations_driver_check');
            DB::connection('central')->statement("ALTER TABLE backup_destinations ADD CONSTRAINT backup_destinations_driver_check CHECK (driver::text = ANY (ARRAY['local'::character varying, 'ftp'::character varying, 'sftp'::character varying]::text[]))");
        } elseif ($driver === 'mysql') {
            DB::connection('central')->statement("ALTER TABLE backup_destinations MODIFY COLUMN driver ENUM('local', 'ftp', 'sftp') NOT NULL");
        }
    }
};
