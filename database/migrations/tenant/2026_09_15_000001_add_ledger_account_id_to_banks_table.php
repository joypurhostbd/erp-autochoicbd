<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('banks') && ! Schema::hasColumn('banks', 'ledger_account_id')) {
            Schema::table('banks', function (Blueprint $table) {
                $table->foreignId('ledger_account_id')
                    ->nullable()
                    ->after('code')
                    ->constrained('ledger_accounts')
                    ->nullOnDelete();

                $table->index(['tenant_id', 'ledger_account_id']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('banks') && Schema::hasColumn('banks', 'ledger_account_id')) {
            Schema::table('banks', function (Blueprint $table) {
                $table->dropForeign(['ledger_account_id']);
                $table->dropIndex(['tenant_id', 'ledger_account_id']);
                $table->dropColumn('ledger_account_id');
            });
        }
    }
};
