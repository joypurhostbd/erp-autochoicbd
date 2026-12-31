<?php

use Illuminate\Database\Migrations\Migration;

/**
 * Foreign keys are applied idempotently in 2026_04_02_000001_ensure_banking_foreign_keys
 * so tenants that already have these constraints (legacy paths) do not fail here.
 */
return new class extends Migration
{
    public function up(): void
    {
        //
    }

    public function down(): void
    {
        //
    }
};
