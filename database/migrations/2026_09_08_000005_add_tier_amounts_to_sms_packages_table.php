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

        if ($schema->hasTable('sms_packages')) {
            $schema->table('sms_packages', function (Blueprint $table) use ($schema) {
                if (! $schema->hasColumn('sms_packages', 'min_amount')) {
                    $table->decimal('min_amount', 15, 2)->default(0)->after('price');
                }
                if (! $schema->hasColumn('sms_packages', 'max_amount')) {
                    $table->decimal('max_amount', 15, 2)->nullable()->after('min_amount');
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

        if ($schema->hasTable('sms_packages')) {
            $schema->table('sms_packages', function (Blueprint $table) use ($schema) {
                if ($schema->hasColumn('sms_packages', 'max_amount')) {
                    $table->dropColumn('max_amount');
                }
                if ($schema->hasColumn('sms_packages', 'min_amount')) {
                    $table->dropColumn('min_amount');
                }
            });
        }
    }
};
