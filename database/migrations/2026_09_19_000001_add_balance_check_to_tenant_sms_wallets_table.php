<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations on central database.
     */
    public function up(): void
    {
        $schema = Schema::connection('central');

        if ($schema->hasTable('tenant_sms_wallets')) {
            $driver = DB::connection('central')->getDriverName();

            if ($driver === 'pgsql') {
                DB::connection('central')->statement("
                    DO $$
                    BEGIN
                        IF NOT EXISTS (
                            SELECT 1 FROM pg_constraint WHERE conname = 'check_balance_credits_non_negative'
                        ) THEN
                            ALTER TABLE tenant_sms_wallets ADD CONSTRAINT check_balance_credits_non_negative CHECK (balance_credits >= 0);
                        END IF;
                    END $$;
                ");
            } elseif ($driver === 'mysql' || $driver === 'mariadb') {
                try {
                    DB::connection('central')->statement('
                        ALTER TABLE tenant_sms_wallets ADD CONSTRAINT check_balance_credits_non_negative CHECK (balance_credits >= 0);
                    ');
                } catch (Throwable $e) {
                    // Ignore if constraint already exists
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $schema = Schema::connection('central');

        if ($schema->hasTable('tenant_sms_wallets')) {
            $driver = DB::connection('central')->getDriverName();

            if ($driver === 'pgsql') {
                DB::connection('central')->statement('
                    ALTER TABLE tenant_sms_wallets DROP CONSTRAINT IF EXISTS check_balance_credits_non_negative;
                ');
            } elseif ($driver === 'mysql' || $driver === 'mariadb') {
                try {
                    DB::connection('central')->statement('
                        ALTER TABLE tenant_sms_wallets DROP CHECK check_balance_credits_non_negative;
                    ');
                } catch (Throwable $e) {
                    // Ignore if does not exist
                }
            }
        }
    }
};
