<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations on central database.
     */
    public function up(): void
    {
        $schema = Schema::connection('central');

        if ($schema->hasTable('plans')) {
            $schema->table('plans', function (Blueprint $table) use ($schema) {
                if (! $schema->hasColumn('plans', 'default_sms_credits')) {
                    $table->integer('default_sms_credits')->default(0)->nullable()->after('storage_limit_mb');
                }
                if (! $schema->hasColumn('plans', 'sms_package_id')) {
                    $table->foreignId('sms_package_id')
                        ->nullable()
                        ->after('default_sms_credits')
                        ->constrained('sms_packages')
                        ->nullOnDelete();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $schema = Schema::connection('central');

        if ($schema->hasTable('plans')) {
            $schema->table('plans', function (Blueprint $table) use ($schema) {
                if ($schema->hasColumn('plans', 'sms_package_id')) {
                    $table->dropForeign(['sms_package_id']);
                    $table->dropColumn('sms_package_id');
                }
                if ($schema->hasColumn('plans', 'default_sms_credits')) {
                    $table->dropColumn('default_sms_credits');
                }
            });
        }
    }
};
