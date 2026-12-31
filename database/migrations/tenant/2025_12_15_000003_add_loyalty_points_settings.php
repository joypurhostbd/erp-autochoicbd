<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // This migration will be run per tenant, so we need to get tenant context
        // Settings will be created via seeder or manually
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Settings can be deleted manually if needed
    }
};
