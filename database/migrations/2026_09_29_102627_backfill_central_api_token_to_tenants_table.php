<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $schema = Schema::connection('central');

        if (! $schema->hasTable('tenants')) {
            return;
        }

        if (! $schema->hasColumn('tenants', 'central_api_token')) {
            $schema->table('tenants', function (Blueprint $table) {
                $table->string('central_api_token', 128)->nullable()->unique()->after('remote_app_path');
            });
        }

        // Backfill cryptographic tokens for all tenants without an API token safely
        $driver = DB::connection('central')->getDriverName();
        if ($driver === 'sqlite') {
            $rows = DB::connection('central')->table('tenants')
                ->whereNull('central_api_token')
                ->orWhere('central_api_token', '')
                ->get(['id']);
            foreach ($rows as $row) {
                DB::connection('central')->table('tenants')
                    ->where('id', $row->id)
                    ->update(['central_api_token' => 'cpt_'.Str::random(64)]);
            }
        } elseif ($driver === 'pgsql') {
            DB::connection('central')->statement("
                UPDATE tenants 
                SET central_api_token = CONCAT('cpt_', md5(random()::text || id::text), md5(random()::text))
                WHERE central_api_token IS NULL OR central_api_token = ''
            ");
        } else {
            DB::connection('central')->statement("
                UPDATE tenants 
                SET central_api_token = CONCAT('cpt_', MD5(CONCAT(RAND(), id, UUID())), MD5(CONCAT(RAND(), UUID())))
                WHERE central_api_token IS NULL OR central_api_token = ''
            ");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $schema = Schema::connection('central');

        if ($schema->hasTable('tenants') && $schema->hasColumn('tenants', 'central_api_token')) {
            $schema->table('tenants', function (Blueprint $table) {
                $table->dropColumn('central_api_token');
            });
        }
    }
};
