<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('sales_orders') && ! Schema::hasColumn('sales_orders', 'bank_id')) {
            Schema::table('sales_orders', function (Blueprint $table) {
                $table->foreignId('bank_id')
                    ->nullable()
                    ->after('payment_method')
                    ->constrained('banks')
                    ->nullOnDelete();

                $table->index(['tenant_id', 'bank_id']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('sales_orders') && Schema::hasColumn('sales_orders', 'bank_id')) {
            Schema::table('sales_orders', function (Blueprint $table) {
                $table->dropIndex(['tenant_id', 'bank_id']);
                $table->dropConstrainedForeignId('bank_id');
            });
        }
    }
};
