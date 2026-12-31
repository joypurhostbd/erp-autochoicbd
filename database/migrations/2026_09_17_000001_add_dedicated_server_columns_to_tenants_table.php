<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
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
                if (! $schema->hasColumn('tenants', 'use_dedicated_server')) {
                    $table->boolean('use_dedicated_server')->default(false)->after('use_custom_db');
                }
                if (! $schema->hasColumn('tenants', 'server_deployment_mode')) {
                    $table->string('server_deployment_mode', 32)->nullable()->default('remote_ssh')->after('use_dedicated_server');
                }
                if (! $schema->hasColumn('tenants', 'ssh_host')) {
                    $table->string('ssh_host')->nullable()->after('server_deployment_mode');
                }
                if (! $schema->hasColumn('tenants', 'ssh_port')) {
                    $table->unsignedSmallInteger('ssh_port')->default(22)->after('ssh_host');
                }
                if (! $schema->hasColumn('tenants', 'ssh_username')) {
                    $table->string('ssh_username')->nullable()->default('root')->after('ssh_port');
                }
                if (! $schema->hasColumn('tenants', 'ssh_auth_type')) {
                    $table->string('ssh_auth_type', 16)->default('key')->after('ssh_username');
                }
                if (! $schema->hasColumn('tenants', 'ssh_credential')) {
                    $table->text('ssh_credential')->nullable()->after('ssh_auth_type');
                }
                if (! $schema->hasColumn('tenants', 'remote_app_path')) {
                    $table->string('remote_app_path')->nullable()->after('ssh_credential');
                }
                if (! $schema->hasColumn('tenants', 'git_branch')) {
                    $table->string('git_branch')->nullable()->after('remote_app_path');
                }
                if (! $schema->hasColumn('tenants', 'git_base_ref')) {
                    $table->string('git_base_ref')->nullable()->default('dev')->after('git_branch');
                }
                if (! $schema->hasColumn('tenants', 'auto_configure_vhost')) {
                    $table->boolean('auto_configure_vhost')->default(true)->after('git_base_ref');
                }
                if (! $schema->hasColumn('tenants', 'server_status')) {
                    $table->string('server_status', 32)->default('pending')->after('auto_configure_vhost');
                }
                if (! $schema->hasColumn('tenants', 'server_provisioned_at')) {
                    $table->timestamp('server_provisioned_at')->nullable()->after('server_status');
                }
                if (! $schema->hasColumn('tenants', 'server_last_heartbeat_at')) {
                    $table->timestamp('server_last_heartbeat_at')->nullable()->after('server_provisioned_at');
                }
                if (! $schema->hasColumn('tenants', 'server_error_log')) {
                    $table->text('server_error_log')->nullable()->after('server_last_heartbeat_at');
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
            $columnsToDrop = [];
            $targetColumns = [
                'server_error_log',
                'server_last_heartbeat_at',
                'server_provisioned_at',
                'server_status',
                'auto_configure_vhost',
                'git_base_ref',
                'git_branch',
                'remote_app_path',
                'ssh_credential',
                'ssh_auth_type',
                'ssh_username',
                'ssh_port',
                'ssh_host',
                'server_deployment_mode',
                'use_dedicated_server',
            ];

            foreach ($targetColumns as $col) {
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
