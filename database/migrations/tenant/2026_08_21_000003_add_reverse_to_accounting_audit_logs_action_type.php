<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE accounting_audit_logs DROP CONSTRAINT IF EXISTS accounting_audit_logs_action_type_check');
            DB::statement("ALTER TABLE accounting_audit_logs ADD CONSTRAINT accounting_audit_logs_action_type_check CHECK (action_type IN ('create', 'update', 'delete', 'post', 'cancel', 'approve', 'lock', 'unlock', 'reverse', 'sync'))");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE accounting_audit_logs DROP CONSTRAINT IF EXISTS accounting_audit_logs_action_type_check');
            DB::statement("ALTER TABLE accounting_audit_logs ADD CONSTRAINT accounting_audit_logs_action_type_check CHECK (action_type IN ('create', 'update', 'delete', 'post', 'cancel', 'approve', 'lock'))");
        }
    }
};
