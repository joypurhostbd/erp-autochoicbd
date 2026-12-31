<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Check if table exists before altering
        if (! Schema::hasTable('sales_orders')) {
            return;
        }

        // Check if columns already exist
        if (Schema::hasColumn('sales_orders', 'void_reason')) {
            return;
        }

        Schema::table('sales_orders', function (Blueprint $table) {
            $table->text('void_reason')->nullable()->after('notes');
            $table->timestamp('voided_at')->nullable()->after('completed_at');
            $table->string('voided_by')->nullable()->after('voided_at');
            $table->timestamp('suspended_at')->nullable()->after('voided_by');
            $table->string('suspended_by')->nullable()->after('suspended_at');
        });

        // Update enum to include 'voided' and 'suspended'
        // Handle both MySQL and PostgreSQL
        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            // Check current enum values
            $result = DB::select("SHOW COLUMNS FROM sales_orders WHERE Field = 'status'");
            if (! empty($result)) {
                $currentType = $result[0]->Type;
                // Only update if 'voided' and 'suspended' are not already in the enum
                if (strpos($currentType, 'voided') === false || strpos($currentType, 'suspended') === false) {
                    DB::statement("ALTER TABLE sales_orders MODIFY COLUMN status ENUM('draft', 'pending', 'confirmed', 'processing', 'completed', 'cancelled', 'refunded', 'voided', 'suspended') DEFAULT 'draft'");
                }
            }
        } elseif ($driver === 'pgsql') {
            // Check current enum type of the status column
            $columnInfo = DB::select("
                SELECT udt_name 
                FROM information_schema.columns 
                WHERE table_name = 'sales_orders' 
                AND column_name = 'status'
            ");

            if (! empty($columnInfo)) {
                $currentType = $columnInfo[0]->udt_name;

                // Check if enum already includes voided and suspended
                $enumValues = DB::select('
                    SELECT enumlabel 
                    FROM pg_enum 
                    WHERE enumtypid = (
                        SELECT oid FROM pg_type WHERE typname = ?
                    )
                ', [$currentType]);

                $hasVoided = false;
                $hasSuspended = false;
                foreach ($enumValues as $value) {
                    if ($value->enumlabel === 'voided') {
                        $hasVoided = true;
                    }
                    if ($value->enumlabel === 'suspended') {
                        $hasSuspended = true;
                    }
                }

                // Only update if voided or suspended are missing
                if (! $hasVoided || ! $hasSuspended) {
                    // PostgreSQL: Create new enum type and alter column
                    DB::statement("DO $$ BEGIN
                        CREATE TYPE sales_order_status_new AS ENUM('draft', 'pending', 'confirmed', 'processing', 'completed', 'cancelled', 'refunded', 'voided', 'suspended');
                    EXCEPTION
                        WHEN duplicate_object THEN null;
                    END $$;");
                    // Drop default, change type, restore default
                    DB::statement('ALTER TABLE sales_orders ALTER COLUMN status DROP DEFAULT');
                    DB::statement('ALTER TABLE sales_orders ALTER COLUMN status TYPE sales_order_status_new USING status::text::sales_order_status_new');
                    DB::statement("ALTER TABLE sales_orders ALTER COLUMN status SET DEFAULT 'draft'::sales_order_status_new");
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->dropColumn(['void_reason', 'voided_at', 'voided_by', 'suspended_at', 'suspended_by']);
        });

        // Revert enum
        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE sales_orders MODIFY COLUMN status ENUM('draft', 'pending', 'confirmed', 'processing', 'completed', 'cancelled', 'refunded') DEFAULT 'draft'");
        } elseif ($driver === 'pgsql') {
            // PostgreSQL: Revert to original enum type
            DB::statement("DO $$ BEGIN
                CREATE TYPE sales_order_status_old AS ENUM('draft', 'pending', 'confirmed', 'processing', 'completed', 'cancelled', 'refunded');
            EXCEPTION
                WHEN duplicate_object THEN null;
            END $$;");
            DB::statement('ALTER TABLE sales_orders ALTER COLUMN status TYPE sales_order_status_old USING status::text::sales_order_status_old');
            DB::statement("ALTER TABLE sales_orders ALTER COLUMN status SET DEFAULT 'draft'");
        }
    }
};
