<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Services;

use App\Ship\Services\ProfitMarginCalculator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Purchase-module wrapper around the shared ProfitMarginCalculator, adding
 * tenant- and database-aware schema checks for purchase-pricing persistence.
 */
final class PurchasePricingCalculator extends ProfitMarginCalculator
{
    public const string COLUMN_PROFIT_MARGIN = 'profit_margin';

    /** @var array<string, bool> */
    private static array $columnExistsCache = [];

    /**
     * Tenant- and database-aware cached schema check so long-lived multi-tenant
     * workers never poison schema cache across tenants.
     */
    public static function tableHasProfitMarginColumn(string $table, ?string $connection = null): bool
    {
        $conn = DB::connection($connection);
        $tenantKey = function_exists('tenant') && tenant('id') ? (string) tenant('id') : 'default';
        $dbKey = (string) ($conn->getDatabaseName() ?: 'default');
        $cacheKey = ($connection ?? $conn->getName()).':'.$tenantKey.':'.$dbKey.':'.$table;

        if (! array_key_exists($cacheKey, self::$columnExistsCache)) {
            $schema = $connection !== null ? Schema::connection($connection) : Schema::getFacadeRoot();
            self::$columnExistsCache[$cacheKey] = $schema->hasTable($table)
                && $schema->hasColumn($table, self::COLUMN_PROFIT_MARGIN);
        }

        return self::$columnExistsCache[$cacheKey];
    }

    /**
     * Reset cached schema checks (intended for automated tests).
     */
    public static function resetColumnCache(): void
    {
        self::$columnExistsCache = [];
    }
}
