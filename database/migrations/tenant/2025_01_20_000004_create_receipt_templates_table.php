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
        Schema::create('receipt_templates', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('header_template')->nullable(); // HTML template for header
            $table->text('body_template')->nullable(); // HTML template for body
            $table->text('footer_template')->nullable(); // HTML template for footer
            $table->boolean('show_logo')->default(true);
            $table->boolean('show_qr_code')->default(true);
            $table->string('qr_code_type')->default('order_number'); // order_number, url, custom
            $table->text('qr_code_data')->nullable(); // Custom QR code data or URL template
            $table->integer('width')->default(80); // Receipt width in mm
            $table->string('font_family')->default('Arial');
            $table->integer('font_size')->default(12);
            $table->json('settings')->nullable(); // Additional settings (margins, spacing, etc.)
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index(['tenant_id', 'is_active']);
            $table->index(['tenant_id', 'is_default']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('receipt_templates');
    }
};
