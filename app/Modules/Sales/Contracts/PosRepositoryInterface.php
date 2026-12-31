<?php

declare(strict_types=1);

namespace App\Modules\Sales\Contracts;

use App\Modules\Crm\Models\Customer;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductVariant;
use App\Modules\Product\Models\ProductWarranty;
use App\Modules\Sales\Dtos\QuickCreateCustomerDto;
use App\Modules\Sales\Models\Coupon;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderItem;

interface PosRepositoryInterface
{
    /**
     * Process a POS checkout: create the sales order with items, record payment,
     * deduct inventory, and emit events. All within a single transaction boundary.
     */
    public function processCheckout(array $data): array;

    /**
     * Get the current cart contents for a given POS session.
     * Returns the items in the cart along with totals.
     */
    public function getCart(int $sessionId): array;

    /**
     * Clear the cart for a given POS session.
     */
    public function clearCart(int $sessionId): void;

    public function quickCreateCustomer(QuickCreateCustomerDto $dto): Customer;

    public function getInitialDataLookups(?int $warehouseId = null, ?int $customerId = null): array;

    public function getPosProductsForWarehouse(?int $warehouseId = null): array;

    public function findWarehouse(int $id): ?Warehouse;

    public function findCustomer(?int $id): ?Customer;

    public function findProduct(int $id): ?Product;

    public function findVariant(?int $id): ?ProductVariant;

    public function findCouponByCode(string $code): ?Coupon;

    public function createSalesOrder(array $data): SalesOrder;

    public function createOrderItem(array $data): SalesOrderItem;

    public function markSerialSold(int $productId, string $serialNumber, int $orderItemId, int $warehouseId): void;

    public function createPaymentRecord(array $data): Payment;

    public function createWarrantyRecord(array $data): ProductWarranty;

    public function updateOrderItem(SalesOrderItem $item, array $data): void;

    public function updateCustomerLoyalty(Customer $customer, float $pointsEarned, float $pointsUsed, float $totalAmount): void;

    public function updateSalesOrder(SalesOrder $order, array $data): void;
}
