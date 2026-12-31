<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::connection('central')->hasColumn('modules', 'actions')) {
            Schema::connection('central')->table('modules', function (Blueprint $table) {
                $table->json('actions')->nullable()->after('description');
            });
        }
    }

    public function down(): void
    {
        if (Schema::connection('central')->hasColumn('modules', 'actions')) {
            Schema::connection('central')->table('modules', function (Blueprint $table) {
                $table->dropColumn('actions');
            });
        }
    }
};
