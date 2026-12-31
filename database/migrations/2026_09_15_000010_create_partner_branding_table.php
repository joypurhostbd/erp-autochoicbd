<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Get the database connection for this migration.
     */
    protected function getConnectionName(): string
    {
        return config('tenancy.database.central_connection') ?? 'central';
    }

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $schema = Schema::connection($this->getConnectionName());

        if (! $schema->hasTable('partner_branding')) {
            $schema->create('partner_branding', function (Blueprint $table) {
                $table->id();
                $table->foreignId('partner_id')->unique()->constrained('partners')->onDelete('cascade');
                $table->string('brand_name')->nullable();
                $table->string('tagline')->nullable();
                $table->string('logo_path')->nullable();
                $table->string('favicon_path')->nullable();
                $table->string('primary_color', 20)->default('#ec4899');
                $table->string('secondary_color', 20)->default('#8b5cf6');
                $table->string('support_email')->nullable();
                $table->string('support_phone', 50)->nullable();
                $table->string('copyright_text')->nullable();
                $table->text('custom_css')->nullable();
                $table->string('login_banner_path')->nullable();
                $table->string('email_header_logo_path')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $schema = Schema::connection($this->getConnectionName());
        $schema->dropIfExists('partner_branding');
    }
};
