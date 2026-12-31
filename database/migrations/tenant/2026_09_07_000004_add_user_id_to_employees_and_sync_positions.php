<?php

declare(strict_types=1);

use App\Modules\Identity\Services\UserEmployeeSyncService;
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
        if (Schema::hasTable('employees') && ! Schema::hasColumn('employees', 'user_id')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable()->after('tenant_id')->index();
            });
        }

        // Run idempotent sync across existing users, roles, and employees
        if (Schema::hasTable('users') && Schema::hasTable('employees')) {
            try {
                app(UserEmployeeSyncService::class)->syncAll();
            } catch (Throwable $e) {
                // Log or ignore during early test setup migrations
                report($e);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('employees') && Schema::hasColumn('employees', 'user_id')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->dropIndex(['user_id']);
                $table->dropColumn('user_id');
            });
        }
    }
};
