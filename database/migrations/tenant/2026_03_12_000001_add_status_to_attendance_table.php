<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('attendance') && ! Schema::hasColumn('attendance', 'status')) {
            Schema::table('attendance', function (Blueprint $table) {
                $table->string('status', 32)->default('present')->after('notes');
                $table->index(['tenant_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('attendance') && Schema::hasColumn('attendance', 'status')) {
            Schema::table('attendance', function (Blueprint $table) {
                $table->dropIndex(['tenant_id', 'status']);
                $table->dropColumn('status');
            });
        }
    }
};
