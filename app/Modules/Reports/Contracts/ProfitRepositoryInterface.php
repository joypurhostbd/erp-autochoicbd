<?php

namespace App\Modules\Reports\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface ProfitRepositoryInterface
{
    /**
     * Get completed sales orders matching filter parameters.
     */
    public function getCompletedOrders(array $filters): Collection;

    /**
     * Get sales order items matching filter parameters with eager loaded relations.
     */
    public function getSalesOrderItemsQuery(array $filters);

    /**
     * Get paginated sales order items for detailed profit table.
     */
    public function getPaginatedProfitItems(array $filters, int $perPage = 15): LengthAwarePaginator;

    /**
     * Get sales returns/refunds matching date/filter range.
     */
    public function getSalesReturns(array $filters): Collection;

    /**
     * Get detailed sales returns with relations matching filters.
     */
    public function getDetailedSalesReturns(array $filters): Collection;
}
