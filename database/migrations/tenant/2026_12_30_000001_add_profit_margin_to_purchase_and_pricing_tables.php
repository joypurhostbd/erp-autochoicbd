<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const int PRECISION = 10;

    private const int SCALE = 2;

    private const float MIN_PROFIT_MARGIN = -100.0;

    private const float MAX_PROFIT_MARGIN = 999999.99;

    private const string COLUMN_NAME = 'profit_margin';

    /**
     * Table definitions: table => [after_column, cost_column, selling_column, check_constraint].
     *
     * @var array<string, array{after: string, cost: string, selling: string, check: string}>
     */
    private const array TABLE_DEFINITIONS = [
        'purchase_order_items' => [
            'after' => 'unit_cost',
            'cost' => 'unit_cost',
            'selling' => 'selling_price',
            'check' => 'ck_purchase_order_items_profit_margin_min',
        ],
        'batches' => [
            'after' => 'selling_price',
            'cost' => 'unit_cost',
            'selling' => 'selling_price',
            'check' => 'ck_batches_profit_margin_min',
        ],
        'products' => [
            'after' => 'selling_price',
            'cost' => 'cost_price',
            'selling' => 'selling_price',
            'check' => 'ck_products_profit_margin_min',
        ],
        'product_variants' => [
            'after' => 'price',
            'cost' => 'cost',
            'selling' => 'price',
            'check' => 'ck_product_variants_profit_margin_min',
        ],
    ];

    /**
     * Run the migrations.
     *
     * Adds nullable profit_margin decimal(10, 2) across the purchase-to-catalog pricing chain
     * with PostgreSQL CHECK constraints and overflow-safe clamped backfill for existing rows.
     */
    public function up(): void
    {
        $driver = DB::getDriverName();
        $minMargin = self::MIN_PROFIT_MARGIN;

        foreach (self::TABLE_DEFINITIONS as $table => $config) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            if (! Schema::hasColumn($table, self::COLUMN_NAME)) {
                $afterColumn = $config['after'];
                Schema::table($table, function (Blueprint $blueprint) use ($table, $afterColumn): void {
                    $column = $blueprint->decimal(self::COLUMN_NAME, self::PRECISION, self::SCALE)->nullable();
                    if (Schema::hasColumn($table, $afterColumn)) {
                        $column->after($afterColumn);
                    }
                });
            }

            if ($driver === 'pgsql') {
                $this->addCheck(
                    $table,
                    $config['check'],
                    sprintf(
                        '%s IS NULL OR (%s >= %.2f AND %s <= %.2f)',
                        self::COLUMN_NAME,
                        self::COLUMN_NAME,
                        $minMargin,
                        self::COLUMN_NAME,
                        self::MAX_PROFIT_MARGIN
                    )
                );
            }

            $this->backfillProfitMargin($table, $config['cost'], $config['selling'], $driver);
        }
    }

    /**
     * Reverse the migrations.
     *
     * Note: Explicitly saved profit_margin values on rows where cost = 0 cannot be
     * reconstructed after dropping this column; rows with cost > 0 and selling_price
     * remain derivable from cost and selling price.
     */
    public function down(): void
    {
        $driver = DB::getDriverName();

        foreach (array_reverse(self::TABLE_DEFINITIONS, true) as $table => $config) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            if ($driver === 'pgsql') {
                $this->dropCheck($table, $config['check']);
            }

            if (Schema::hasColumn($table, self::COLUMN_NAME)) {
                Schema::table($table, function (Blueprint $blueprint): void {
                    $blueprint->dropColumn(self::COLUMN_NAME);
                });
            }
        }
    }

    /**
     * Backfill profit_margin safely without risking numeric(10,2) overflow.
     */
    private function backfillProfitMargin(string $table, string $costColumn, string $sellingColumn, string $driver): void
    {
        if (! Schema::hasColumns($table, [self::COLUMN_NAME, $costColumn, $sellingColumn])) {
            return;
        }

        $marginCol = self::COLUMN_NAME;
        $percentScale = 100.0;
        $rawMarginExpr = sprintf(
            'ROUND(((%s - %s) / %s) * %.1f, %d)',
            $sellingColumn,
            $costColumn,
            $costColumn,
            $percentScale,
            self::SCALE
        );

        $clampExpr = $driver === 'sqlite'
            ? "MAX(?, MIN(?, {$rawMarginExpr}))"
            : "GREATEST(?, LEAST(?, {$rawMarginExpr}))";

        DB::statement(
            "UPDATE {$table}
             SET {$marginCol} = {$clampExpr}
             WHERE {$marginCol} IS NULL
               AND {$sellingColumn} IS NOT NULL
               AND {$costColumn} > 0",
            [self::MIN_PROFIT_MARGIN, self::MAX_PROFIT_MARGIN]
        );
    }

    /**
     * Add a CHECK constraint on PostgreSQL scoped to the current schema/table (idempotent).
     */
    private function addCheck(string $table, string $constraintName, string $expression): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        DB::statement("
            DO \$\$
            BEGIN
                IF NOT EXISTS (
                    SELECT 1 FROM pg_constraint
                    WHERE conname = '{$constraintName}'
                      AND conrelid = to_regclass(format('%I.%I', current_schema(), '{$table}'))
                ) THEN
                    ALTER TABLE {$table}
                    ADD CONSTRAINT {$constraintName}
                    CHECK ({$expression});
                END IF;
            END \$\$;
        ");
    }

    /**
     * Drop a CHECK constraint on PostgreSQL scoped to the current schema/table (idempotent).
     */
    private function dropCheck(string $table, string $constraintName): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        DB::statement("
            DO \$\$
            BEGIN
                IF EXISTS (
                    SELECT 1 FROM pg_constraint
                    WHERE conname = '{$constraintName}'
                      AND conrelid = to_regclass(format('%I.%I', current_schema(), '{$table}'))
                ) THEN
                    ALTER TABLE {$table}
                    DROP CONSTRAINT {$constraintName};
                END IF;
            END \$\$;
        ");
    }
};
