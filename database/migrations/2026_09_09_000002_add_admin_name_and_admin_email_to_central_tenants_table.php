<?php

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
                if (! $schema->hasColumn('tenants', 'admin_name')) {
                    $table->string('admin_name')->nullable()->after('user_id');
                }
                if (! $schema->hasColumn('tenants', 'admin_email')) {
                    $table->string('admin_email')->nullable()->after('admin_name');
                    $table->index('admin_email');
                }
            });

            // Backfill existing admin_name and admin_email from JSON data column if present
            $tenants = DB::connection($conn)->table('tenants')->get();
            foreach ($tenants as $tenant) {
                $data = [];
                if (! empty($tenant->data)) {
                    $data = is_array($tenant->data) ? $tenant->data : (json_decode((string) $tenant->data, true) ?? []);
                }

                $adminName = $data['admin_name'] ?? null;
                $adminEmail = $data['admin_email'] ?? null;

                if (! empty($adminName) || ! empty($adminEmail)) {
                    $updates = [];
                    if (! empty($adminName) && (empty($tenant->admin_name) || ! isset($tenant->admin_name))) {
                        $updates['admin_name'] = (string) $adminName;
                    }
                    if (! empty($adminEmail) && (empty($tenant->admin_email) || ! isset($tenant->admin_email))) {
                        $updates['admin_email'] = (string) $adminEmail;
                    }
                    if (! empty($updates)) {
                        DB::connection($conn)->table('tenants')->where('id', $tenant->id)->update($updates);
                    }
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
            if ($schema->hasColumn('tenants', 'admin_email')) {
                $columnsToDrop[] = 'admin_email';
            }
            if ($schema->hasColumn('tenants', 'admin_name')) {
                $columnsToDrop[] = 'admin_name';
            }

            if (! empty($columnsToDrop)) {
                $schema->table('tenants', function (Blueprint $table) use ($columnsToDrop, $schema) {
                    if ($schema->hasColumn('tenants', 'admin_email')) {
                        $table->dropIndex(['admin_email']);
                    }
                    $table->dropColumn($columnsToDrop);
                });
            }
        }
    }
};
