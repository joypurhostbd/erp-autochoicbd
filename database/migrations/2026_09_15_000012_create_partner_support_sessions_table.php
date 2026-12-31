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

        if (! $schema->hasTable('partner_support_sessions')) {
            $schema->create('partner_support_sessions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('partner_id')->constrained('partners')->onDelete('cascade');
                $table->foreignId('partner_user_id')->constrained('partner_users')->onDelete('cascade');
                $table->string('tenant_id')->index();
                $table->string('session_token_id', 64)->unique()->index();
                $table->string('role_scope', 50)->default('support_restricted')->index();
                $table->string('purpose')->nullable();
                $table->string('support_ticket_id', 64)->nullable()->index();
                $table->json('permissions_snapshot')->nullable();
                $table->string('status', 30)->default('active')->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->timestamp('started_at');
                $table->timestamp('expires_at')->index();
                $table->timestamp('revoked_at')->nullable();
                $table->unsignedBigInteger('revoked_by_user_id')->nullable();
                $table->text('revocation_reason')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->index(['partner_id', 'tenant_id']);
                $table->index(['partner_id', 'status']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $schema = Schema::connection($this->getConnectionName());
        $schema->dropIfExists('partner_support_sessions');
    }
};
