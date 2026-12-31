<?php

declare(strict_types=1);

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
        if (Schema::hasTable('deployment_runs')) {
            return;
        }

        Schema::create('deployment_runs', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id')->nullable()->index();
            $table->string('trigger', 32)->default('manual')->index();
            $table->unsignedBigInteger('triggered_by_user_id')->nullable()->index();
            $table->string('triggered_by_name')->nullable();
            $table->string('remote', 64)->default('origin');
            $table->string('branch', 120)->nullable();
            $table->string('from_commit', 64)->nullable();
            $table->string('to_commit', 64)->nullable();
            $table->string('status', 32)->default('pending')->index();
            $table->string('hosting_profile', 32)->default('shared_hosting');
            $table->json('pipeline_options')->nullable();
            $table->json('step_logs')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deployment_runs');
    }
};
