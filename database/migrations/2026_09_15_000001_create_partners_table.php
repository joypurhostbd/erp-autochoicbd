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

        if (! $schema->hasTable('partners')) {
            $schema->create('partners', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->string('status', 30)->default('pending')->index();
                $table->string('tier', 30)->default('standard')->index();
                $table->string('contact_name')->nullable();
                $table->string('contact_email')->index();
                $table->string('contact_phone', 50)->nullable();
                $table->unsignedInteger('max_tenants_quota')->default(10);
                $table->text('notes')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $schema = Schema::connection($this->getConnectionName());
        $schema->dropIfExists('partners');
    }
};
