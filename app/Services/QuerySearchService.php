<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\FlexibleSearch;

class QuerySearchService
{
    /**
     * Apply generic column search across given fields.
     */
    public function apply($query, ?string $search, array $columns = [], ?callable $extraMatcher = null)
    {
        if (empty($search)) {
            return $query;
        }

        $terms = FlexibleSearch::terms($search);
        if (empty($terms)) {
            return $query;
        }

        foreach ($terms as $term) {
            FlexibleSearch::whereTermMatchesColumns($query, $term, $columns, $extraMatcher);
        }

        return $query;
    }

    /**
     * Apply customer search (name, email, phone).
     */
    public function applyCustomerSearch($query, ?string $search)
    {
        if (empty($search)) {
            return $query;
        }

        $terms = FlexibleSearch::terms($search);
        if (empty($terms)) {
            return $query;
        }

        foreach ($terms as $term) {
            FlexibleSearch::whereTermMatchesColumns($query, $term, ['name', 'email', 'phone'], function ($group, $term) {
                $digits = preg_replace('/\D/', '', $term) ?? '';
                if ($digits !== '') {
                    $phonePattern = '%'.FlexibleSearch::escapeLike($digits).'%';
                    $group->orWhereRaw(
                        FlexibleSearch::normalizedPhoneColumnSql('phone').' LIKE ?',
                        [$phonePattern]
                    );
                }
            });
        }

        return $query;
    }

    /**
     * Apply supplier search (name, company_name, email, phone).
     */
    public function applySupplierSearch($query, ?string $search)
    {
        if (empty($search)) {
            return $query;
        }

        $terms = FlexibleSearch::terms($search);
        if (empty($terms)) {
            return $query;
        }

        foreach ($terms as $term) {
            FlexibleSearch::whereTermMatchesColumns($query, $term, ['name', 'company_name', 'email', 'phone'], function ($group, $term) {
                $digits = preg_replace('/\D/', '', $term) ?? '';
                if ($digits !== '') {
                    $phonePattern = '%'.FlexibleSearch::escapeLike($digits).'%';
                    $group->orWhereRaw(
                        FlexibleSearch::normalizedPhoneColumnSql('phone').' LIKE ?',
                        [$phonePattern]
                    );
                }
            });
        }

        return $query;
    }

    /**
     * Apply employee search (first_name, last_name, employee_id, email, phone, department, position).
     */
    public function applyEmployeeSearch($query, ?string $search)
    {
        if (empty($search)) {
            return $query;
        }

        $terms = FlexibleSearch::terms($search);
        if (empty($terms)) {
            return $query;
        }

        foreach ($terms as $term) {
            FlexibleSearch::whereTermMatchesColumns(
                $query,
                $term,
                ['first_name', 'last_name', 'employee_id', 'email', 'phone', 'department', 'position'],
                function ($group, $term) {
                    $digits = preg_replace('/\D/', '', $term) ?? '';
                    if ($digits !== '') {
                        $phonePattern = '%'.FlexibleSearch::escapeLike($digits).'%';
                        $group->orWhereRaw(
                            FlexibleSearch::normalizedPhoneColumnSql('phone').' LIKE ?',
                            [$phonePattern]
                        );
                    }
                }
            );
        }

        return $query;
    }

    /**
     * Apply name search with optional additional columns.
     */
    public function applyNameSearch($query, ?string $search, array $additionalColumns = [])
    {
        $columns = array_merge(['name'], $additionalColumns);

        return $this->apply($query, $search, $columns);
    }

    /**
     * Apply product search.
     */
    public function applyProductSearch($query, ?string $search, bool $includeDesc = false, bool $includeBarcode = true)
    {
        $columns = ['name', 'sku'];
        if ($includeBarcode) {
            $columns[] = 'barcode';
        }
        if ($includeDesc) {
            $columns[] = 'description';
        }

        return $this->apply($query, $search, $columns);
    }

    /**
     * Apply user search (name, email, username).
     */
    public function applyUserSearch($query, ?string $search)
    {
        return $this->apply($query, $search, ['name', 'email', 'phone', 'username']);
    }
}
