<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Add per-batch config fields so each Batch Tracking Configuration section can store and edit the same fields as the previous product-level version.
     */
    public function up(): void
    {
        Schema::table('batches', function (Blueprint $table) {
            $table->string('batch_number_prefix', 100)->nullable()->after('notes');
            $table->string('batch_number_format', 50)->nullable()->after('batch_number_prefix');
            $table->unsignedInteger('default_expiry_days')->nullable()->after('batch_number_format');
            $table->unsignedInteger('expiry_warning_days')->nullable()->after('default_expiry_days');
            $table->date('default_expiry_date')->nullable()->after('expiry_warning_days');
            $table->boolean('require_batch_on_purchase')->nullable()->after('default_expiry_date');
            $table->boolean('require_batch_on_sale')->nullable()->after('require_batch_on_purchase');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('batches', function (Blueprint $table) {
            $table->dropColumn([
                'batch_number_prefix',
                'batch_number_format',
                'default_expiry_days',
                'expiry_warning_days',
                'default_expiry_date',
                'require_batch_on_purchase',
                'require_batch_on_sale',
            ]);
        });
    }
};
