<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            if (! Schema::hasColumn('expenses', 'payment_method')) {
                $table->string('payment_method', 50)->default('cash')->after('amount');
                $table->index(['tenant_id', 'payment_method']);
            }
            if (! Schema::hasColumn('expenses', 'bank_id')) {
                $table->unsignedBigInteger('bank_id')->nullable()->after('payment_method');
                $table->index(['tenant_id', 'bank_id']);
            }
            if (! Schema::hasColumn('expenses', 'payment_account_id')) {
                $table->unsignedBigInteger('payment_account_id')->nullable()->after('bank_id');
                $table->index(['tenant_id', 'payment_account_id']);
            }
            if (! Schema::hasColumn('expenses', 'payment_reference')) {
                $table->string('payment_reference', 100)->nullable()->after('payment_account_id');
            }
            if (! Schema::hasColumn('expenses', 'payment_status')) {
                $table->string('payment_status', 20)->default('paid')->after('payment_reference');
                $table->index(['tenant_id', 'payment_status']);
            }
            if (! Schema::hasColumn('expenses', 'paid_amount')) {
                $table->decimal('paid_amount', 15, 2)->default(0.00)->after('payment_status');
            }
            if (! Schema::hasColumn('expenses', 'due_amount')) {
                $table->decimal('due_amount', 15, 2)->default(0.00)->after('paid_amount');
            }
            if (! Schema::hasColumn('expenses', 'attachment')) {
                $table->string('attachment', 255)->nullable()->after('details');
            }
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            if (Schema::hasColumn('expenses', 'attachment')) {
                $table->dropColumn('attachment');
            }
            if (Schema::hasColumn('expenses', 'due_amount')) {
                $table->dropColumn('due_amount');
            }
            if (Schema::hasColumn('expenses', 'paid_amount')) {
                $table->dropColumn('paid_amount');
            }
            if (Schema::hasColumn('expenses', 'payment_status')) {
                $table->dropIndex(['tenant_id', 'payment_status']);
                $table->dropColumn('payment_status');
            }
            if (Schema::hasColumn('expenses', 'payment_reference')) {
                $table->dropColumn('payment_reference');
            }
            if (Schema::hasColumn('expenses', 'payment_account_id')) {
                $table->dropIndex(['tenant_id', 'payment_account_id']);
                $table->dropColumn('payment_account_id');
            }
            if (Schema::hasColumn('expenses', 'bank_id')) {
                $table->dropIndex(['tenant_id', 'bank_id']);
                $table->dropColumn('bank_id');
            }
            if (Schema::hasColumn('expenses', 'payment_method')) {
                $table->dropIndex(['tenant_id', 'payment_method']);
                $table->dropColumn('payment_method');
            }
        });
    }
};
