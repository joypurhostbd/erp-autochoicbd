<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            // Remove old columns (check if they exist first)
            if (Schema::hasColumn('expenses', 'ledger_account_id')) {
                $table->dropForeign(['ledger_account_id']);
                $table->dropColumn('ledger_account_id');
            }

            $columnsToDrop = ['vendor_name', 'vendor_contact', 'payment_method', 'payment_reference', 'status', 'description', 'notes', 'receipt_file'];
            foreach ($columnsToDrop as $column) {
                if (Schema::hasColumn('expenses', $column)) {
                    $table->dropColumn($column);
                }
            }

            // Change expense_date to datetime
            $table->dateTime('expense_date')->change();

            // Add new columns
            if (! Schema::hasColumn('expenses', 'expense_title')) {
                $table->string('expense_title')->after('expense_number');
            }
            if (! Schema::hasColumn('expenses', 'warehouse_id')) {
                $table->foreignId('warehouse_id')->nullable()->after('expense_date')->constrained('warehouses')->onDelete('set null');
            }
            if (! Schema::hasColumn('expenses', 'user_id')) {
                $table->foreignId('user_id')->nullable()->after('warehouse_id')->constrained('users')->onDelete('set null');
            }
            if (! Schema::hasColumn('expenses', 'details')) {
                $table->text('details')->nullable()->after('amount');
            }

            // Update indexes - drop old ones if they exist (using raw SQL for PostgreSQL)
            $indexesToDrop = ['expenses_tenant_id_status_index', 'expenses_tenant_id_ledger_account_id_index'];
            foreach ($indexesToDrop as $indexName) {
                DB::statement("DROP INDEX IF EXISTS {$indexName}");
            }

            // Add new indexes
            $table->index(['tenant_id', 'warehouse_id']);
            $table->index(['tenant_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            // Remove new columns
            $table->dropForeign(['warehouse_id']);
            $table->dropForeign(['user_id']);
            $table->dropColumn([
                'expense_title',
                'warehouse_id',
                'user_id',
                'details',
            ]);

            // Restore old columns
            $table->date('expense_date')->change();
            $table->foreignId('ledger_account_id')->nullable()->constrained('ledger_accounts')->onDelete('set null');
            $table->string('vendor_name')->nullable();
            $table->string('vendor_contact')->nullable();
            $table->enum('payment_method', ['cash', 'bank_transfer', 'bkash', 'nagad', 'rocket', 'card', 'check', 'other'])->default('cash');
            $table->string('payment_reference')->nullable();
            $table->enum('status', ['pending', 'paid', 'cancelled'])->default('pending');
            $table->text('description')->nullable();
            $table->text('notes')->nullable();
            $table->string('receipt_file')->nullable();

            // Restore indexes
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'ledger_account_id']);
            $table->dropIndex(['tenant_id', 'warehouse_id']);
            $table->dropIndex(['tenant_id', 'user_id']);
        });
    }
};
