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
        $schema = Schema::connection($this->getConnectionName());

        // Composite index on central tenants table for partner fleet queries & renewals
        if ($schema->hasTable('tenants')) {
            $schema->table('tenants', function (Blueprint $table) {
                $table->index(['partner_id', 'is_active', 'subscription_ends_at'], 'tenants_partner_fleet_idx');
                $table->index(['partner_id', 'partner_package_id'], 'tenants_partner_package_idx');
            });
        }

        // Composite index on partner wallet transactions for ledger timelines & burn rate
        if ($schema->hasTable('partner_wallet_transactions')) {
            $schema->table('partner_wallet_transactions', function (Blueprint $table) {
                $table->index(['partner_id', 'created_at'], 'pwt_partner_created_idx');
            });
        }

        // Composite index on partner support sessions for active session audits
        if ($schema->hasTable('partner_support_sessions')) {
            $schema->table('partner_support_sessions', function (Blueprint $table) {
                $table->index(['partner_id', 'status', 'expires_at'], 'pss_partner_status_expires_idx');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $schema = Schema::connection($this->getConnectionName());

        if ($schema->hasTable('tenants')) {
            $schema->table('tenants', function (Blueprint $table) {
                $table->dropIndex('tenants_partner_fleet_idx');
                $table->dropIndex('tenants_partner_package_idx');
            });
        }

        if ($schema->hasTable('partner_wallet_transactions')) {
            $schema->table('partner_wallet_transactions', function (Blueprint $table) {
                $table->dropIndex('pwt_partner_created_idx');
            });
        }

        if ($schema->hasTable('partner_support_sessions')) {
            $schema->table('partner_support_sessions', function (Blueprint $table) {
                $table->dropIndex('pss_partner_status_expires_idx');
            });
        }
    }
};
