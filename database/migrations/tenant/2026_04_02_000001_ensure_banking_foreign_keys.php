<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotent FK creation for tenants where constraints already exist
 * (e.g. legacy create_bank_transfers_table defined FKs before banks table order was fixed).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('bank_transfers') && Schema::hasTable('banks')) {
            if (! $this->foreignKeyConstraintExists('bank_transfers', 'bank_transfers_from_bank_id_foreign')) {
                Schema::table('bank_transfers', function (Blueprint $table) {
                    $table->foreign('from_bank_id')
                        ->references('id')
                        ->on('banks')
                        ->onDelete('restrict');
                });
            }
            if (! $this->foreignKeyConstraintExists('bank_transfers', 'bank_transfers_to_bank_id_foreign')) {
                Schema::table('bank_transfers', function (Blueprint $table) {
                    $table->foreign('to_bank_id')
                        ->references('id')
                        ->on('banks')
                        ->onDelete('restrict');
                });
            }
        }

        if (Schema::hasTable('cash_bank_movements') && Schema::hasTable('banks')) {
            if (! $this->foreignKeyConstraintExists('cash_bank_movements', 'cash_bank_movements_bank_id_foreign')) {
                Schema::table('cash_bank_movements', function (Blueprint $table) {
                    $table->foreign('bank_id')
                        ->references('id')
                        ->on('banks')
                        ->onDelete('restrict');
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('bank_transfers')) {
            $dropFrom = $this->foreignKeyConstraintExists('bank_transfers', 'bank_transfers_from_bank_id_foreign');
            $dropTo = $this->foreignKeyConstraintExists('bank_transfers', 'bank_transfers_to_bank_id_foreign');
            Schema::table('bank_transfers', function (Blueprint $table) use ($dropFrom, $dropTo) {
                if ($dropFrom) {
                    $table->dropForeign(['from_bank_id']);
                }
                if ($dropTo) {
                    $table->dropForeign(['to_bank_id']);
                }
            });
        }
        if (Schema::hasTable('cash_bank_movements')) {
            $dropBank = $this->foreignKeyConstraintExists('cash_bank_movements', 'cash_bank_movements_bank_id_foreign');
            Schema::table('cash_bank_movements', function (Blueprint $table) use ($dropBank) {
                if ($dropBank) {
                    $table->dropForeign(['bank_id']);
                }
            });
        }
    }

    private function foreignKeyConstraintExists(string $table, string $constraintName): bool
    {
        $connection = Schema::getConnection();
        $driver = $connection->getDriverName();

        if ($driver === 'pgsql') {
            $row = $connection->selectOne(
                'SELECT 1 AS v FROM pg_catalog.pg_constraint WHERE conname = ? LIMIT 1',
                [$constraintName]
            );

            return $row !== null;
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $database = $connection->getDatabaseName();
            $row = $connection->selectOne(
                'SELECT COUNT(*) AS c FROM information_schema.TABLE_CONSTRAINTS
                 WHERE CONSTRAINT_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = ?',
                [$database, $table, $constraintName, 'FOREIGN KEY']
            );

            return isset($row->c) && (int) $row->c > 0;
        }

        // Unknown driver: assume missing so migration attempts add (may fail if duplicate)
        return false;
    }
};
