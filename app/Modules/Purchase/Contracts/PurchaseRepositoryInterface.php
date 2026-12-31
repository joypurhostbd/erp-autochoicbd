<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Contracts;

use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Models\PurchaseOrderItem;
use App\Modules\Purchase\Models\PurchaseOrderPayment;
use App\Modules\Purchase\Models\PurchaseOrderRefund;
use App\Modules\Purchase\Models\PurchaseOrderReturn;
use App\Modules\Purchase\Models\PurchaseOrderReturnItem;
use App\Modules\Purchase\Models\Supplier;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

interface PurchaseRepositoryInterface
{
    public function findById(int|string $id): ?PurchaseOrder;

    public function findByPoNumber(string $poNumber): ?PurchaseOrder;

    /**
     * Load a purchase order for receiving under a pessimistic row lock so that
     * concurrent receives cannot over-consume the same remaining quantity.
     */
    public function lockOrderForReceive(int|string $id): ?PurchaseOrder;

    /**
     * Atomically increment an order item's received_quantity.
     */
    public function incrementItemReceivedQuantity(PurchaseOrderItem $item, float $quantity): void;

    public function searchOrders(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function generatePONumber(): string;

    public function createOrder(array $data): PurchaseOrder;

    public function createOrderWithItems(array $orderData, array $itemsData): PurchaseOrder;

    public function updateOrder(PurchaseOrder $order, array $data): PurchaseOrder;

    public function updateOrderWithItems(PurchaseOrder $order, array $orderData, ?array $itemsData = null): PurchaseOrder;

    public function updateOrderItem(Model $item, array $data): bool;

    public function deleteOrder(PurchaseOrder $order): bool;

    /**
     * Create a PurchaseOrderPayment record.
     */
    public function createPayment(array $data): PurchaseOrderPayment;

    public function findSupplierById(int|string $id): ?Supplier;

    public function listSuppliers(bool $activeOnly = true): Collection;

    public function searchSuppliers(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function getSupplierBalances(array $supplierIds): \Illuminate\Support\Collection;

    public function getSupplierSummaryStats(): array;

    public function createSupplier(array $data): Supplier;

    public function updateSupplier(Supplier $supplier, array $data): Supplier;

    public function deleteSupplier(Supplier $supplier): bool;

    public function createReturn(array $data): PurchaseOrderReturn;

    public function createReturnItem(array $data): PurchaseOrderReturnItem;

    public function updateReturn(PurchaseOrderReturn $return, array $data): PurchaseOrderReturn;

    public function findReturnById(int|string $id): ?PurchaseOrderReturn;

    public function sumReturnedQuantityForItem(int|string $purchaseOrderItemId): float;

    public function totalReturnsForOrder(int|string $purchaseOrderId): float;

    public function createRefund(array $data): PurchaseOrderRefund;

    public function findRefundById(int|string $id): ?PurchaseOrderRefund;

    public function hasRefundForReturn(int|string $returnId): bool;

    public function countReturnsInYear(string $year): int;

    public function findReturnByToken(string $token): ?PurchaseOrderReturn;

    /**
     * Get the total due amount for a supplier across all received orders.
     */
    public function getSupplierTotalDue(int|string $supplierId): float;
}
