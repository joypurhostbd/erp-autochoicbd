<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_sync_config', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('provider', 50); // quickbooks, xero
            $table->string('realm_id')->nullable(); // QB company ID / Xero tenant ID
            $table->text('access_token')->nullable();
            $table->text('refresh_token')->nullable();
            $table->timestamp('token_expires_at')->nullable();
            $table->json('account_mappings')->nullable(); // local ledger_account_id => external account id
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_sync_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'provider']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_sync_config');
    }
};
