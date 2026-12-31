<?php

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
        Schema::connection('central')->table('plans', function (Blueprint $table) {
            if (! Schema::connection('central')->hasColumn('plans', 'yearly_price')) {
                $table->decimal('yearly_price', 10, 2)->nullable()->after('price');
            }
        });

        Schema::connection('central')->table('invoices', function (Blueprint $table) {
            if (! Schema::connection('central')->hasColumn('invoices', 'billing_period')) {
                $table->string('billing_period')->default('monthly')->after('plan_name');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('central')->table('plans', function (Blueprint $table) {
            if (Schema::connection('central')->hasColumn('plans', 'yearly_price')) {
                $table->dropColumn('yearly_price');
            }
        });

        Schema::connection('central')->table('invoices', function (Blueprint $table) {
            if (Schema::connection('central')->hasColumn('invoices', 'billing_period')) {
                $table->dropColumn('billing_period');
            }
        });
    }
};
