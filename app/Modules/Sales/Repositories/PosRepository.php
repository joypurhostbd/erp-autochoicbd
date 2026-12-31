<?php

declare(strict_types=1);

namespace App\Modules\Sales\Repositories;

use App\Modules\Banking\Models\Bank;
use App\Modules\Crm\Models\Customer;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Product\Models\Category;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductSerial;
use App\Modules\Product\Models\ProductVariant;
use App\Modules\Product\Models\ProductWarranty;
use App\Modules\Sales\Contracts\PosRepositoryInterface;
use App\Modules\Sales\Dtos\QuickCreateCustomerDto;
use App\Modules\Sales\Models\Coupon;
use App\Modules\Sales\Models\EmiPlan;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderItem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class PosRepository implements PosRepositoryInterface
{
    /**
     * Process a POS checkout. The heavy lifting (stock movements, events) is handled
     * by CreateSalesOrderAction. This repository provides the thin data-access layer
     * for POS-specific concerns (session/cart management, quick sale creation).
     */
    public function processCheckout(array $data): array
    {
        $tenantId = function_exists('tenant') ? tenant('id') : null;
        $sessionId = $data['session_id'] ?? null;

        // Build the sales order
        $orderNumber = SalesOrder::generateOrderNumber('pos');
        $paid = (float) ($data['paid_amount'] ?? 0);
        $total = (float) ($data['total_amount'] ?? 0);
        $due = max(0, $total - $paid);

        $paymentStatus = 'pending';
        if ($due <= 0 && $total > 0) {
            $paymentStatus = 'paid';
        } elseif ($paid > 0) {
            $paymentStatus = 'partial';
        }

        $order = SalesOrder::create([
            'tenant_id' => $tenantId,
            'customer_id' => $data['customer_id'],
            'warehouse_id' => $data['warehouse_id'],
            'order_number' => $orderNumber,
            'order_date' => $data['order_date'] ?? now(),
            'order_type' => 'pos',
            'status' => SalesOrder::STATUS_COMPLETED,
            'subtotal' => $data['subtotal'] ?? 0,
            'discount_rate' => $data['discount_rate'] ?? 0,
            'discount_amount' => $data['discount_amount'] ?? 0,
            'tax_rate' => $data['tax_rate'] ?? 0,
            'tax_amount' => $data['tax_amount'] ?? 0,
            'shipping_cost' => 0,
            'total_amount' => $total,
            'paid_amount' => $paid,
            'due_amount' => $due,
            'payment_status' => $paymentStatus,
            'payment_method' => $data['payment_method'] ?? 'cash',
            'notes' => $data['notes'] ?? null,
            'created_by' => Auth::id(),
        ]);

        // Create order items
        foreach (($data['items'] ?? []) as $itemData) {
            SalesOrderItem::create([
                'tenant_id' => $tenantId,
                'sales_order_id' => $order->id,
                'product_id' => $itemData['product_id'],
                'product_name' => $itemData['product_name'] ?? '',
                'quantity' => $itemData['quantity'],
                'unit_price' => $itemData['unit_price'],
                'unit_cost' => $itemData['unit_cost'] ?? 0,
                'discount_amount' => $itemData['discount_amount'] ?? 0,
                'subtotal' => ($itemData['quantity'] * $itemData['unit_price']) - ($itemData['discount_amount'] ?? 0),
                'total' => ($itemData['quantity'] * $itemData['unit_price']) - ($itemData['discount_amount'] ?? 0),
            ]);
        }

        // Clear the cart after successful checkout
        if ($sessionId) {
            $this->clearCart($sessionId);
        }

        return [
            'order' => $order->fresh(['items', 'customer', 'warehouse']),
            'payment_status' => $paymentStatus,
            'due_amount' => $due,
        ];
    }

    /**
     * Get cart contents for a POS session.
     * Uses cache-based cart storage keyed by session ID.
     */
    public function getCart(int $sessionId): array
    {
        $cartKey = "pos_cart_{$sessionId}";
        $cart = Cache::get($cartKey, [
            'session_id' => $sessionId,
            'items' => [],
            'subtotal' => 0,
            'tax' => 0,
            'total' => 0,
        ]);

        return $cart;
    }

    /**
     * Clear the cart for a POS session.
     */
    public function clearCart(int $sessionId): void
    {
        $cartKey = "pos_cart_{$sessionId}";
        Cache::forget($cartKey);
    }

    public function quickCreateCustomer(QuickCreateCustomerDto $dto): Customer
    {
        $tenantId = function_exists('tenant') ? tenant('id') : null;
        $name = $dto->name;
        if (empty($name)) {
            if (! empty($dto->phone)) {
                $name = $dto->phone;
            } else {
                $nextNumber = Customer::where('tenant_id', $tenantId)->count() + 1;
                $name = 'Customer #'.$nextNumber;
            }
        }

        $customer = Customer::create([
            'tenant_id' => $tenantId,
            'name' => $name,
            'email' => $dto->email,
            'phone' => $dto->phone,
            'address' => $dto->address,
            'assigned_employee_id' => $dto->assigned_employee_id,
            'is_active' => true,
            'loyalty_level' => 'bronze',
            'loyalty_points' => 0,
            'total_spent' => 0,
            'total_orders' => 0,
        ]);

        $customer->updateLoyaltyLevel();

        return $customer;
    }

    public function getInitialDataLookups(?int $warehouseId = null, ?int $customerId = null): array
    {
        $customers = Customer::where('is_active', true)->orderBy('name')->get();
        if ($customerId && ! $customers->contains('id', $customerId)) {
            $specificCustomer = Customer::find($customerId);
            if ($specificCustomer) {
                $customers->push($specificCustomer);
            }
        }
        $customerIds = $customers->pluck('id')->toArray();
        if (! empty($customerIds)) {
            $pointsData = SalesOrder::whereIn('customer_id', $customerIds)
                ->where('status', 'completed')
                ->selectRaw('customer_id, 
                    COALESCE(SUM(CASE WHEN is_loyalty_eligible = true THEN loyalty_points_earned ELSE 0 END), 0) as points_earned,
                    COALESCE(SUM(loyalty_points_used), 0) as points_used')
                ->groupBy('customer_id')
                ->get()
                ->mapWithKeys(function ($item) {
                    $actualPoints = max(0, (float) ($item->points_earned ?? 0) - (float) ($item->points_used ?? 0));

                    return [$item->customer_id => $actualPoints];
                });

            $customers = $customers->map(function ($customer) use ($pointsData) {
                $customer->actual_loyalty_points = $pointsData->get($customer->id, (float) $customer->loyalty_points);

                return $customer;
            });
        }

        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();
        $categories = Category::where('is_active', true)->orderBy('name')->get();

        if ($warehouseId && $warehouses->contains('id', $warehouseId)) {
            $defaultWarehouse = $warehouses->firstWhere('id', $warehouseId);
        } else {
            $defaultWarehouse = Warehouse::where('is_active', true)->where('is_default', true)->first()
                ?? $warehouses->first();
        }

        $products = Product::where('is_active', true)
            ->where(function ($q) {
                $q->where('is_composite', false)
                    ->orWhereHas('compositeProduct', fn ($c) => $c->where('is_active', true));
            })
            ->with([
                'category',
                'variants',
                'compositeProduct.items.product',
                'compositeProduct.items.variant',
                'batches' => function ($q) use ($defaultWarehouse) {
                    $q->where('quantity', '>', 0);
                    if ($defaultWarehouse) {
                        $q->where(function ($q2) use ($defaultWarehouse) {
                            $q2->where('warehouse_id', $defaultWarehouse->id)->orWhereNull('warehouse_id');
                        });
                    }
                    $q->orderByDesc('id');
                },
            ])
            ->orderBy('name')
            ->get();

        $allActiveWarehouses = $defaultWarehouse ? collect() : Warehouse::where('is_active', true)->get();
        $users = User::orderBy('name')->get();
        $banks = Bank::where('is_active', true)->orderBy('name')->get();
        $emiPlans = EmiPlan::where('is_active', true)->orderBy('months')->get();

        return [
            'customers' => $customers,
            'warehouses' => $warehouses,
            'categories' => $categories,
            'products' => $products,
            'users' => $users,
            'defaultWarehouse' => $defaultWarehouse,
            'allActiveWarehouses' => $allActiveWarehouses,
            'banks' => $banks,
            'emiPlans' => $emiPlans,
        ];
    }

    public function getPosProductsForWarehouse(?int $warehouseId = null): array
    {
        if (! $warehouseId) {
            $defaultWarehouse = Warehouse::where('is_active', true)->first();
            if (! $defaultWarehouse) {
                return ['warehouse' => null, 'products' => collect()];
            }
            $warehouse = $defaultWarehouse;
        } else {
            $warehouse = Warehouse::find($warehouseId);
        }

        if (! $warehouse) {
            return ['warehouse' => null, 'products' => collect()];
        }

        $products = Product::where('is_active', true)
            ->where(function ($q) {
                $q->where('is_composite', false)
                    ->orWhereHas('compositeProduct', fn ($c) => $c->where('is_active', true));
            })
            ->with([
                'category',
                'variants',
                'compositeProduct.items.product',
                'compositeProduct.items.variant',
                'batches' => function ($q) use ($warehouse) {
                    $q->where('quantity', '>', 0);
                    if ($warehouse) {
                        $q->where(function ($q2) use ($warehouse) {
                            $q2->where('warehouse_id', $warehouse->id)->orWhereNull('warehouse_id');
                        });
                    }
                    $q->orderByDesc('id');
                },
            ])
            ->orderBy('name')
            ->get();

        return ['warehouse' => $warehouse, 'products' => $products];
    }

    public function findWarehouse(int $id): ?Warehouse
    {
        return Warehouse::find($id);
    }

    public function findCustomer(?int $id): ?Customer
    {
        return $id ? Customer::find($id) : null;
    }

    public function findProduct(int $id): ?Product
    {
        return Product::find($id);
    }

    public function findVariant(?int $id): ?ProductVariant
    {
        return $id ? ProductVariant::find($id) : null;
    }

    public function findCouponByCode(string $code): ?Coupon
    {
        return Coupon::where('code', $code)->first();
    }

    public function createSalesOrder(array $data): SalesOrder
    {
        return SalesOrder::create($data);
    }

    public function createOrderItem(array $data): SalesOrderItem
    {
        $item = new SalesOrderItem($data);
        $item->calculateTotals();
        $item->save();

        return $item;
    }

    public function markSerialSold(int $productId, string $serialNumber, int $orderItemId, int $warehouseId): void
    {
        ProductSerial::where('product_id', $productId)
            ->where('serial_number', $serialNumber)
            ->where('status', ProductSerial::STATUS_AVAILABLE)
            ->where(function ($q) use ($warehouseId) {
                $q->where('warehouse_id', $warehouseId)->orWhereNull('warehouse_id');
            })
            ->update([
                'status' => ProductSerial::STATUS_SOLD,
                'sales_order_item_id' => $orderItemId,
            ]);
    }

    public function createPaymentRecord(array $data): Payment
    {
        return Payment::create($data);
    }

    public function createWarrantyRecord(array $data): ProductWarranty
    {
        return ProductWarranty::create($data);
    }

    public function updateOrderItem(SalesOrderItem $item, array $data): void
    {
        $item->update($data);
    }

    public function updateCustomerLoyalty(Customer $customer, float $pointsEarned, float $pointsUsed, float $totalAmount): void
    {
        if ($pointsEarned > 0) {
            $customer->increment('loyalty_points', $pointsEarned);
        }
        if ($pointsUsed > 0) {
            $customer->decrement('loyalty_points', $pointsUsed);
        }
        $customer->increment('total_spent', $totalAmount);
        $customer->increment('total_orders', 1);
        $customer->updateLoyaltyLevel();
    }

    public function updateSalesOrder(SalesOrder $order, array $data): void
    {
        $order->update($data);
    }
}
