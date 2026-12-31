<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expense_categories', function (Blueprint $table) {
            if (! Schema::hasColumn('expense_categories', 'ledger_account_id')) {
                $table->unsignedBigInteger('ledger_account_id')->nullable()->after('description');
                $table->index(['tenant_id', 'ledger_account_id']);
            }
            if (! Schema::hasColumn('expense_categories', 'account_group_id')) {
                $table->unsignedBigInteger('account_group_id')->nullable()->after('ledger_account_id');
                $table->index(['tenant_id', 'account_group_id']);
            }
        });
    }

    public function down(): void
    {
        Schema::table('expense_categories', function (Blueprint $table) {
            if (Schema::hasColumn('expense_categories', 'account_group_id')) {
                $table->dropIndex(['tenant_id', 'account_group_id']);
                $table->dropColumn('account_group_id');
            }
            if (Schema::hasColumn('expense_categories', 'ledger_account_id')) {
                $table->dropIndex(['tenant_id', 'ledger_account_id']);
                $table->dropColumn('ledger_account_id');
            }
        });
    }
};
