<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected function getConnectionName(): string
    {
        return config('tenancy.database.central_connection') ?? 'central';
    }

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $conn = $this->getConnectionName();
        $schema = Schema::connection($conn);

        if (! $schema->hasTable('tenant_git_repositories')) {
            $schema->create('tenant_git_repositories', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable()->index();
                $table->string('name')->nullable();
                $table->string('repository_url', 500)->unique();
                $table->string('branch', 100)->default('main');
                $table->text('deploy_key_public')->nullable();
                $table->text('deploy_key_private')->nullable();
                $table->string('status', 30)->default('available');
                $table->timestamp('last_sync_at')->nullable();
                $table->string('last_deployed_commit', 50)->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->foreign('tenant_id')
                    ->references('id')
                    ->on('tenants')
                    ->onDelete('set null');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $conn = $this->getConnectionName();
        Schema::connection($conn)->dropIfExists('tenant_git_repositories');
    }
};
