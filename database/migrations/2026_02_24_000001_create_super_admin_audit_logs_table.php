<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('central')->create('super_admin_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('super_admin_user_id')->nullable()->index();
            $table->string('action', 255)->index();
            $table->string('route_name', 255)->nullable()->index();
            $table->string('method', 10)->index();
            $table->text('url');
            $table->ipAddress('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->json('request_payload')->nullable();
            $table->unsignedSmallInteger('status_code')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::connection('central')->dropIfExists('super_admin_audit_logs');
    }
};
