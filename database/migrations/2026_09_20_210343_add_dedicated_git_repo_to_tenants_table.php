<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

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
                if (! $schema->hasColumn('tenants', 'git_repository_url')) {
                    $table->string('git_repository_url', 500)->nullable()->after('remote_app_path');
                }
                if (! $schema->hasColumn('tenants', 'git_deploy_key_public')) {
                    $table->text('git_deploy_key_public')->nullable()->after('git_repository_url');
                }
                if (! $schema->hasColumn('tenants', 'git_deploy_key_private')) {
                    $table->text('git_deploy_key_private')->nullable()->after('git_deploy_key_public');
                }
                if (! $schema->hasColumn('tenants', 'git_last_sync_at')) {
                    $table->timestamp('git_last_sync_at')->nullable()->after('git_deploy_key_private');
                }
                if (! $schema->hasColumn('tenants', 'git_last_deployed_commit')) {
                    $table->string('git_last_deployed_commit', 50)->nullable()->after('git_last_sync_at');
                }
            });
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
                $columns = [
                    'git_repository_url',
                    'git_deploy_key_public',
                    'git_deploy_key_private',
                    'git_last_sync_at',
                    'git_last_deployed_commit',
                ];

                foreach ($columns as $column) {
                    if ($schema->hasColumn('tenants', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
