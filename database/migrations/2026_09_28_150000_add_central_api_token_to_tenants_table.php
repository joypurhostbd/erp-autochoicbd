<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    protected function getConnectionName(): string
    {
        return config('tenancy.database.central_connection') ?? 'central';
    }

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $conn = $this->getConnectionName();
        $schema = Schema::connection($conn);

        if ($schema->hasTable('tenants')) {
            $schema->table('tenants', function (Blueprint $table) use ($schema) {
                if (! $schema->hasColumn('tenants', 'central_api_token')) {
                    $table->string('central_api_token', 80)->nullable()->unique()->after('remote_app_path');
                }
            });

            // Backfill tokens for existing tenants that do not have one
            $tenants = DB::connection($conn)->table('tenants')->whereNull('central_api_token')->get(['id']);
            foreach ($tenants as $t) {
                DB::connection($conn)->table('tenants')->where('id', $t->id)->update([
                    'central_api_token' => 'maccpro_sec_'.Str::random(40),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $conn = $this->getConnectionName();
        $schema = Schema::connection($conn);

        if ($schema->hasTable('tenants')) {
            $schema->table('tenants', function (Blueprint $table) use ($schema) {
                if ($schema->hasColumn('tenants', 'central_api_token')) {
                    $table->dropColumn('central_api_token');
                }
            });
        }
    }
};
