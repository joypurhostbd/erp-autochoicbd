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

        if (! $schema->hasTable('partner_package_modules')) {
            $schema->create('partner_package_modules', function (Blueprint $table) {
                $table->id();
                $table->foreignId('partner_package_id')->constrained('partner_packages')->onDelete('cascade');
                $table->foreignId('module_id')->constrained('modules')->onDelete('cascade');
                $table->timestamps();

                $table->unique(['partner_package_id', 'module_id'], 'pkg_module_unique');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $schema = Schema::connection($this->getConnectionName());
        $schema->dropIfExists('partner_package_modules');
    }
};
