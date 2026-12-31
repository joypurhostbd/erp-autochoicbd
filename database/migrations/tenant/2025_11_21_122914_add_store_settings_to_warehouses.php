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
        // Check if table exists before altering
        if (! Schema::hasTable('warehouses')) {
            return;
        }

        // Check if columns already exist
        if (Schema::hasColumn('warehouses', 'timezone')) {
            return;
        }

        Schema::table('warehouses', function (Blueprint $table) {
            // Store settings
            $table->string('timezone')->default('UTC')->after('email');
            $table->string('currency', 3)->default('BDT')->after('timezone');
            $table->decimal('tax_rate', 5, 2)->default(0)->after('currency'); // Default tax rate for this store
            $table->string('tax_name')->default('VAT')->after('tax_rate');

            // Receipt settings
            $table->text('receipt_header')->nullable()->after('tax_name');
            $table->text('receipt_footer')->nullable()->after('receipt_header');
            $table->boolean('receipt_show_logo')->default(true)->after('receipt_footer');
            $table->boolean('receipt_show_qr')->default(true)->after('receipt_show_logo');
            $table->string('receipt_template')->default('default')->after('receipt_show_qr');

            // Store branding
            $table->string('logo')->nullable()->after('receipt_template');

            // Additional contact info
            $table->string('website')->nullable()->after('logo');
            $table->string('fax')->nullable()->after('website');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('warehouses', function (Blueprint $table) {
            $table->dropColumn([
                'timezone',
                'currency',
                'tax_rate',
                'tax_name',
                'receipt_header',
                'receipt_footer',
                'receipt_show_logo',
                'receipt_show_qr',
                'receipt_template',
                'logo',
                'website',
                'fax',
            ]);
        });
    }
};
