<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Get the database connection for this migration.
     */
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
                if (! $schema->hasColumn('tenants', 'storage_driver')) {
                    $table->string('storage_driver', 32)->default('local')->after('notes');
                }
                if (! $schema->hasColumn('tenants', 'storage_config')) {
                    $table->text('storage_config')->nullable()->after('storage_driver');
                }
                if (! $schema->hasColumn('tenants', 'storage_migrated_at')) {
                    $table->timestamp('storage_migrated_at')->nullable()->after('storage_config');
                }
                if (! $schema->hasColumn('tenants', 'storage_bytes_used')) {
                    $table->unsignedBigInteger('storage_bytes_used')->default(0)->after('storage_migrated_at');
                }
            });

            // Backfill existing storage settings from JSON data column if present
            $tenants = DB::connection($conn)->table('tenants')->get();
            foreach ($tenants as $tenant) {
                $data = [];
                if (! empty($tenant->data)) {
                    $data = is_array($tenant->data) ? $tenant->data : (json_decode((string) $tenant->data, true) ?? []);
                }

                $storageDriver = $data['storage_driver'] ?? null;
                $storageConfig = $data['storage_config'] ?? null;

                $updates = [];
                if (! empty($storageDriver) && (empty($tenant->storage_driver) || $tenant->storage_driver === 'local')) {
                    $updates['storage_driver'] = (string) $storageDriver;
                }
                if (! empty($storageConfig) && empty($tenant->storage_config)) {
                    $updates['storage_config'] = is_array($storageConfig) ? json_encode($storageConfig) : (string) $storageConfig;
                }

                if (! empty($updates)) {
                    DB::connection($conn)->table('tenants')->where('id', $tenant->id)->update($updates);
                }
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
            $columnsToDrop = [];
            foreach (['storage_bytes_used', 'storage_migrated_at', 'storage_config', 'storage_driver'] as $col) {
                if ($schema->hasColumn('tenants', $col)) {
                    $columnsToDrop[] = $col;
                }
            }

            if (! empty($columnsToDrop)) {
                $schema->table('tenants', function (Blueprint $table) use ($columnsToDrop) {
                    $table->dropColumn($columnsToDrop);
                });
            }
        }
    }
};
