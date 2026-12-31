<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

class FlexibleSearch
{
    /**
     * @return list<string>
     */
    public static function terms(string $search): array
    {
        $normalized = preg_replace('/\s+/u', ' ', trim($search)) ?? '';

        if ($normalized === '') {
            return [];
        }

        return array_values(array_filter(
            preg_split('/\s+/u', $normalized),
            fn ($word) => $word !== ''
        ));
    }

    public static function likeOperator(): string
    {
        return DB::connection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
    }

    public static function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $value);
    }

    public static function likePattern(string $term, bool $formatIndependent = false): string
    {
        $term = self::escapeLike($term);

        if ($formatIndependent) {
            $term = self::normalizeAlphanumeric($term);
        }

        return '%'.$term.'%';
    }

    public static function normalizeAlphanumeric(string $value): string
    {
        return mb_strtolower(preg_replace('/[\s\-#\/\.,:()]/u', '', $value) ?? '', 'UTF-8');
    }

    public static function normalizedColumnSql(string $column): string
    {
        return "LOWER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE({$column}, '-', ''), ' ', ''), '#', ''), '/', ''), '.', ''), ',', ''), '(', ''))";
    }

    public static function normalizedPhoneColumnSql(string $column): string
    {
        return "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE({$column}, '-', ''), ' ', ''), '(', ''), ')', ''), '+', '')";
    }

    /**
     * @param  EloquentBuilder|QueryBuilder  $query
     */
    public static function whereColumnMatches($query, string $column, string $term, bool $formatIndependent = false): void
    {
        $op = self::likeOperator();
        $pattern = self::likePattern($term, $formatIndependent);

        if ($formatIndependent) {
            $query->whereRaw(self::normalizedColumnSql($column)." {$op} ?", [$pattern]);

            return;
        }

        if ($op === 'ILIKE') {
            $query->whereRaw("{$column} {$op} ?", [$pattern]);

            return;
        }

        $query->whereRaw('LOWER('.$column.') LIKE ?', [mb_strtolower($pattern, 'UTF-8')]);
    }

    /**
     * @param  EloquentBuilder|QueryBuilder  $query
     * @param  list<string>  $columns
     */
    public static function whereTermMatchesColumns($query, string $term, array $columns, ?callable $extraMatcher = null): void
    {
        $query->where(function ($group) use ($term, $columns, $extraMatcher) {
            foreach ($columns as $column) {
                $formatIndependent = str_contains($column, 'order_number')
                    || str_contains($column, 'sku')
                    || str_contains($column, 'barcode');

                $group->orWhere(function ($sub) use ($column, $term, $formatIndependent) {
                    self::whereColumnMatches($sub, $column, $term, $formatIndependent);
                });
            }

            if ($extraMatcher) {
                $extraMatcher($group, $term);
            }
        });
    }

    public static function applySalesInvoiceSearch(EloquentBuilder $query, string $search): void
    {
        $terms = self::terms($search);

        if ($terms === []) {
            return;
        }

        foreach ($terms as $term) {
            $query->where(function ($group) use ($term) {
                self::whereTermMatchesColumns($group, $term, [
                    'order_number',
                ], function ($inner, $term) {
                    $inner->orWhereHas('customer', function ($customerQuery) use ($term) {
                        self::whereTermMatchesColumns($customerQuery, $term, [
                            'name',
                            'email',
                        ], function ($customerGroup, $term) {
                            $digits = preg_replace('/\D/', '', $term) ?? '';
                            if ($digits !== '') {
                                $phonePattern = '%'.self::escapeLike($digits).'%';
                                $customerGroup->orWhereRaw(
                                    self::normalizedPhoneColumnSql('phone').' LIKE ?',
                                    [$phonePattern]
                                );
                            }

                            self::whereColumnMatches($customerGroup, 'phone', $term);
                        });
                    });

                    self::applyPaymentStatusTerm($inner, $term);
                    self::applyAmountTerm($inner, $term, [
                        'total_amount',
                        'paid_amount',
                        'due_amount',
                    ]);

                    if (self::termMatchesWalkIn($term)) {
                        $inner->orWhereNull('customer_id');
                    }

                    $inner->orWhereHas('items', function ($itemsQuery) use ($term) {
                        self::whereTermMatchesColumns($itemsQuery, $term, [
                            'product_name',
                        ]);
                        $itemsQuery->orWhereHas('product', function ($productQuery) use ($term) {
                            self::whereTermMatchesColumns($productQuery, $term, [
                                'name',
                                'sku',
                                'barcode',
                            ]);
                        });
                    });
                });
            });
        }
    }

    public static function applyProductProfitSearch(QueryBuilder $query, string $search): void
    {
        $terms = self::terms($search);

        if ($terms === []) {
            return;
        }

        $query->leftJoin('customers', 'sales_orders.customer_id', '=', 'customers.id');

        foreach ($terms as $term) {
            $query->where(function ($group) use ($term) {
                self::whereTermMatchesColumns($group, $term, [
                    'products.name',
                    'products.sku',
                    'products.barcode',
                    'sales_order_items.product_name',
                ], function ($inner, $term) {
                    $lowerTerm = mb_strtolower($term, 'UTF-8');
                    $inner->orWhereRaw('LOWER(sales_order_items.batch_numbers::text) LIKE ?', ['%'.$lowerTerm.'%'])
                        ->orWhereRaw('LOWER(sales_order_items.serial_imei::text) LIKE ?', ['%'.$lowerTerm.'%']);
                    $inner->orWhere(function ($sub) use ($term) {
                        self::whereColumnMatches($sub, 'customers.name', $term);
                    });
                    $inner->orWhere(function ($sub) use ($term) {
                        self::whereColumnMatches($sub, 'sales_orders.order_number', $term, true);
                    });
                });
            });
        }
    }

    /**
     * @param  EloquentBuilder|QueryBuilder  $query
     * @param  list<string>  $columns
     */
    protected static function applyAmountTerm($query, string $term, array $columns): void
    {
        $normalized = str_replace([',', ' '], '', trim($term));

        if ($normalized === '' || ! preg_match('/^\d*\.?\d+$/', $normalized)) {
            return;
        }

        $driver = DB::connection()->getDriverName();
        $cast = match ($driver) {
            'pgsql', 'sqlite' => 'CAST(%s AS TEXT)',
            default => 'CAST(%s AS CHAR)',
        };

        foreach ($columns as $column) {
            $query->orWhereRaw(sprintf($cast, $column).' LIKE ?', ['%'.self::escapeLike($normalized).'%']);
        }
    }

    /**
     * @param  EloquentBuilder|QueryBuilder  $query
     */
    protected static function applyPaymentStatusTerm($query, string $term): void
    {
        $normalized = self::normalizeAlphanumeric($term);

        if ($normalized === '') {
            return;
        }

        $statusMap = [
            'paid' => 'paid',
            'pay' => 'paid',
            'partial' => 'partial',
            'partially' => 'partial',
            'partiallypaid' => 'partial',
            'part' => 'partial',
            'due' => 'pending',
            'unpaid' => 'pending',
            'pending' => 'pending',
            'credit' => 'pending',
        ];

        if (isset($statusMap[$normalized])) {
            $query->orWhere('payment_status', $statusMap[$normalized]);

            return;
        }

        if (strlen($normalized) >= 3) {
            foreach ($statusMap as $keyword => $status) {
                if (str_starts_with($keyword, $normalized)) {
                    $query->orWhere('payment_status', $status);
                }
            }
        }
    }

    public static function termMatchesWalkIn(string $term): bool
    {
        $normalized = self::normalizeAlphanumeric($term);

        if ($normalized === '') {
            return false;
        }

        return str_contains('walkin', $normalized)
            || str_contains($normalized, 'walk')
            || str_contains($normalized, 'guest');
    }
}
