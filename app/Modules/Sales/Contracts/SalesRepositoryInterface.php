<?php

declare(strict_types=1);

namespace App\Modules\Sales\Contracts;

use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderRefund;
use App\Modules\Sales\Models\SalesReturn;
use App\Modules\Sales\Models\SalesReturnItem;
use App\Modules\Sales\Models\SalesReturnRefund;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface SalesRepositoryInterface
{
    public function findById(int|string $id): ?SalesOrder;

    public function findByOrderNumber(string $orderNumber): ?SalesOrder;

    public function findReturnById(int|string $id): ?SalesReturn;

    public function findReturnByNumber(string $returnNumber): ?SalesReturn;

    public function searchOrders(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function searchReturns(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function generateOrderNumber(string $type = 'pos'): string;

    public function createOrder(array $data): SalesOrder;

    public function createOrderWithItems(array $orderData, array $itemsData): SalesOrder;

    public function updateOrder(SalesOrder $order, array $data): SalesOrder;

    public function updateOrderWithItems(SalesOrder $order, array $orderData, ?array $itemsData = null): SalesOrder;

    public function createReturn(array $data): SalesReturn;

    public function updateReturn(SalesReturn $salesReturn, array $data): SalesReturn;

    public function deleteOrder(SalesOrder $order): bool;

    // ---------------------------------------------------------------
    // Payment — persistence only (no business rules)
    // ---------------------------------------------------------------

    /**
     * Lock a sales order row (FOR UPDATE) for a payment workflow.
     */
    public function lockOrderForPayment(int|string $id): ?SalesOrder;

    /**
     * Create a Payment record.
     */
    public function createPayment(array $data): Payment;

    /**
     * Update a Payment record.
     */
    public function updatePayment(Payment $payment, array $data): Payment;

    /**
     * Create a SalesOrderRefund record.
     */
    public function createOrderRefund(array $data): SalesOrderRefund;

    // ---------------------------------------------------------------
    // Sales Return — persistence only (no business rules)
    // ---------------------------------------------------------------

    /**
     * Lock a sales order row (FOR UPDATE) for a return workflow.
     */
    public function lockOrderForReturn(int|string $id): ?SalesOrder;

    /**
     * Find a completed/refunded order by invoice number, IMEI/serial or customer phone (with lock).
     */
    public function searchCompletedOrderForReturn(string $searchQuery): ?SalesOrder;

    /**
     * Lock a sales return row (FOR UPDATE) with its items.
     */
    public function findReturnForUpdate(int|string $id): ?SalesReturn;

    public function findReturnByToken(string $token): ?SalesReturn;

    public function createReturnItem(array $data): SalesReturnItem;

    public function updateReturnItem(SalesReturnItem $item, array $data): SalesReturnItem;

    public function findReturnItemById(int|string $id): ?SalesReturnItem;

    public function createReturnRefund(array $data): SalesReturnRefund;

    public function countReturnsInYear(string $year): int;

    public function countOrdersInYear(string $year): int;

    public function sumReturnedQuantityForItem(int|string $salesOrderItemId): float;

    public function sumCompletedRefundAmount(int|string $salesReturnId): float;

    public function sumCashBankRefundsForOrder(int|string $salesOrderId): float;

    public function sumOrderRefunds(int|string $salesOrderId): float;

    // ---------------------------------------------------------------
    // Sales Return — read models (query layer only)
    // ---------------------------------------------------------------

    /**
     * @return array{returns: LengthAwarePaginator, stats: array<string, float|int>}
     */
    public function getReturnIndexData(array $filters = []): array;

    /**
     * @return array{warehouses: Collection, banks: Collection}
     */
    public function getReturnCreationOptions(): array;

    public function getReturnDetail(int|string $id): ?SalesReturn;

    /**
     * Build the return-creation order lookup payload (order + items with returnable quantities).
     *
     * @return array<string, mixed>|null
     */
    public function getOrderForReturnForm(string $search): ?array;
}
