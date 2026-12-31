<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // For PostgreSQL, we need to alter the enum type
        if (DB::getDriverName() === 'pgsql') {
            // Drop the check constraint
            DB::statement('ALTER TABLE accounting_audit_logs DROP CONSTRAINT IF EXISTS accounting_audit_logs_action_type_check');

            // Alter the column type to add 'lock'
            DB::statement('ALTER TABLE accounting_audit_logs ALTER COLUMN action_type TYPE VARCHAR(255)');
            DB::statement("ALTER TABLE accounting_audit_logs ADD CONSTRAINT accounting_audit_logs_action_type_check CHECK (action_type IN ('create', 'update', 'delete', 'post', 'cancel', 'approve', 'lock'))");
        } else {
            // For MySQL, alter the enum
            DB::statement("ALTER TABLE accounting_audit_logs MODIFY COLUMN action_type ENUM('create', 'update', 'delete', 'post', 'cancel', 'approve', 'lock')");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            // Drop the check constraint
            DB::statement('ALTER TABLE accounting_audit_logs DROP CONSTRAINT IF EXISTS accounting_audit_logs_action_type_check');

            // Alter the column type to remove 'lock'
            DB::statement('ALTER TABLE accounting_audit_logs ALTER COLUMN action_type TYPE VARCHAR(255)');
            DB::statement("ALTER TABLE accounting_audit_logs ADD CONSTRAINT accounting_audit_logs_action_type_check CHECK (action_type IN ('create', 'update', 'delete', 'post', 'cancel', 'approve'))");
        } else {
            // For MySQL, alter the enum
            DB::statement("ALTER TABLE accounting_audit_logs MODIFY COLUMN action_type ENUM('create', 'update', 'delete', 'post', 'cancel', 'approve')");
        }
    }
};
