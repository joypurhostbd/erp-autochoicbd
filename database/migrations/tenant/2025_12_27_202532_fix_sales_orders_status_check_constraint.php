<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('sales_orders')) {
            return;
        }

        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            // PostgreSQL: Drop existing check constraint if it exists
            DB::statement("
                DO $$ 
                BEGIN
                    -- Drop the check constraint if it exists
                    IF EXISTS (
                        SELECT 1 
                        FROM pg_constraint 
                        WHERE conname = 'sales_orders_status_check'
                    ) THEN
                        ALTER TABLE sales_orders DROP CONSTRAINT sales_orders_status_check;
                    END IF;
                END $$;
            ");

            // Create new check constraint with all allowed statuses including 'voided' and 'suspended'
            DB::statement("
                ALTER TABLE sales_orders 
                ADD CONSTRAINT sales_orders_status_check 
                CHECK (status IN ('draft', 'pending', 'confirmed', 'processing', 'completed', 'cancelled', 'refunded', 'voided', 'suspended'))
            ");

            // Also ensure the enum type includes voided and suspended (if using enum)
            $columnInfo = DB::select("
                SELECT udt_name 
                FROM information_schema.columns 
                WHERE table_name = 'sales_orders' 
                AND column_name = 'status'
            ");

            if (! empty($columnInfo)) {
                $currentType = $columnInfo[0]->udt_name;

                // Check if it's an enum type
                $isEnum = DB::select('
                    SELECT 1 
                    FROM pg_type 
                    WHERE typname = ?
                ', [$currentType]);

                if (! empty($isEnum)) {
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
                        // Create new enum type with all values
                        DB::statement("
                            DO $$ 
                            BEGIN
                                CREATE TYPE sales_order_status_fixed AS ENUM('draft', 'pending', 'confirmed', 'processing', 'completed', 'cancelled', 'refunded', 'voided', 'suspended');
                            EXCEPTION
                                WHEN duplicate_object THEN null;
                            END $$;
                        ");

                        // Update column to use new enum type
                        DB::statement('ALTER TABLE sales_orders ALTER COLUMN status DROP DEFAULT');
                        DB::statement('ALTER TABLE sales_orders ALTER COLUMN status TYPE sales_order_status_fixed USING status::text::sales_order_status_fixed');
                        DB::statement("ALTER TABLE sales_orders ALTER COLUMN status SET DEFAULT 'draft'::sales_order_status_fixed");
                    }
                }
            }
        } elseif ($driver === 'mysql') {
            // MySQL: Update enum to include voided and suspended
            $result = DB::select("SHOW COLUMNS FROM sales_orders WHERE Field = 'status'");
            if (! empty($result)) {
                $currentType = $result[0]->Type;
                // Only update if 'voided' and 'suspended' are not already in the enum
                if (strpos($currentType, 'voided') === false || strpos($currentType, 'suspended') === false) {
                    DB::statement("ALTER TABLE sales_orders MODIFY COLUMN status ENUM('draft', 'pending', 'confirmed', 'processing', 'completed', 'cancelled', 'refunded', 'voided', 'suspended') DEFAULT 'draft'");
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // This migration fixes a constraint issue, so we don't need to reverse it
        // The constraint should remain with all status values
    }
};
