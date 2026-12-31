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

        // Add partner columns to central tenants table
        if ($schema->hasTable('tenants')) {
            $schema->table('tenants', function (Blueprint $table) use ($schema) {
                if (! $schema->hasColumn('tenants', 'partner_id')) {
                    $table->foreignId('partner_id')
                        ->nullable()
                        ->after('user_id')
                        ->constrained('partners')
                        ->nullOnDelete();
                }
                if (! $schema->hasColumn('tenants', 'partner_package_id')) {
                    $table->foreignId('partner_package_id')
                        ->nullable()
                        ->after('partner_id')
                        ->constrained('partner_packages')
                        ->nullOnDelete();
                }
            });
        }

        // Add partner columns and entitlement snapshot to central subscriptions table
        if ($schema->hasTable('subscriptions')) {
            $schema->table('subscriptions', function (Blueprint $table) use ($schema) {
                if (! $schema->hasColumn('subscriptions', 'partner_id')) {
                    $table->foreignId('partner_id')
                        ->nullable()
                        ->after('plan_id')
                        ->constrained('partners')
                        ->nullOnDelete();
                }
                if (! $schema->hasColumn('subscriptions', 'partner_package_id')) {
                    $table->foreignId('partner_package_id')
                        ->nullable()
                        ->after('partner_id')
                        ->constrained('partner_packages')
                        ->nullOnDelete();
                }
                if (! $schema->hasColumn('subscriptions', 'entitlement_snapshot')) {
                    $table->json('entitlement_snapshot')
                        ->nullable()
                        ->after('metadata');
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

        if ($schema->hasTable('subscriptions')) {
            $schema->table('subscriptions', function (Blueprint $table) use ($schema) {
                if ($schema->hasColumn('subscriptions', 'partner_package_id')) {
                    $table->dropConstrainedForeignId('partner_package_id');
                }
                if ($schema->hasColumn('subscriptions', 'partner_id')) {
                    $table->dropConstrainedForeignId('partner_id');
                }
                if ($schema->hasColumn('subscriptions', 'entitlement_snapshot')) {
                    $table->dropColumn('entitlement_snapshot');
                }
            });
        }

        if ($schema->hasTable('tenants')) {
            $schema->table('tenants', function (Blueprint $table) use ($schema) {
                if ($schema->hasColumn('tenants', 'partner_package_id')) {
                    $table->dropConstrainedForeignId('partner_package_id');
                }
                if ($schema->hasColumn('tenants', 'partner_id')) {
                    $table->dropConstrainedForeignId('partner_id');
                }
            });
        }
    }
};
