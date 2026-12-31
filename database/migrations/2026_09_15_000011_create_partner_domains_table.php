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

        if (! $schema->hasTable('partner_domains')) {
            $schema->create('partner_domains', function (Blueprint $table) {
                $table->id();
                $table->foreignId('partner_id')->constrained('partners')->onDelete('cascade');
                $table->string('domain', 255)->unique()->index();
                $table->string('type', 30)->default('subdomain')->index();
                $table->boolean('is_primary')->default(false)->index();
                $table->string('dns_verification_token', 64)->nullable();
                $table->timestamp('dns_verified_at')->nullable();
                $table->string('ssl_status', 30)->default('pending');
                $table->string('status', 30)->default('pending_verification')->index();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['partner_id', 'is_primary']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $schema = Schema::connection($this->getConnectionName());
        $schema->dropIfExists('partner_domains');
    }
};
