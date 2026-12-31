<?php

namespace App\Modules\Sales\Models;

use App\Modules\Crm\Models\Customer;
use App\Modules\Settings\Models\Setting;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Coupon extends Model
{
    use HasFactory, HasTenantScope, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'code',
        'name',
        'description',
        'type',
        'discount_value',
        'minimum_purchase',
        'minimum_quantity',
        'maximum_discount',
        'usage_limit',
        'usage_count',
        'usage_limit_per_customer',
        'valid_from',
        'valid_until',
        'is_active',
        'applicable_categories',
        'applicable_products',
        'excluded_categories',
        'excluded_products',
        'first_order_only',
        'loyalty_only',
        'loyalty_level',
        'applicable_customer_groups',
    ];

    protected $casts = [
        'discount_value' => 'decimal:2',
        'minimum_purchase' => 'decimal:2',
        'maximum_discount' => 'decimal:2',
        'usage_limit' => 'integer',
        'usage_count' => 'integer',
        'minimum_quantity' => 'integer',
        'usage_limit_per_customer' => 'integer',
        'valid_from' => 'date',
        'valid_until' => 'date',
        'is_active' => 'boolean',
        'applicable_categories' => 'array',
        'applicable_products' => 'array',
        'excluded_categories' => 'array',
        'excluded_products' => 'array',
        'first_order_only' => 'boolean',
        'loyalty_only' => 'boolean',
        'applicable_customer_groups' => 'array',
    ];

    /**
     * Type constants.
     */
    const TYPE_PERCENTAGE = 'percentage';

    const TYPE_FIXED = 'fixed';

    /**
     * Validate coupon for an order.
     *
     * @param  int|null  $excludeOrderId  Order to exclude from per-customer usage (e.g. current checkout draft)
     * @return array ['valid' => bool, 'message' => string]
     */
    public function validateForOrder(SalesOrder $order, ?Customer $customer = null, ?int $excludeOrderId = null): array
    {
        // Check if active
        if (! $this->is_active) {
            return ['valid' => false, 'message' => 'Coupon is not active'];
        }

        // Check date validity (use store timezone; compare date strings to avoid Carbon vs string comparison bug)
        $storeTimezone = Setting::getValue('timezone', config('app.timezone'));
        $today = now($storeTimezone)->format('Y-m-d');
        $validFrom = $this->valid_from ? $this->valid_from->format('Y-m-d') : null;
        $validUntil = $this->valid_until ? $this->valid_until->format('Y-m-d') : null;
        if ($validFrom && $today < $validFrom) {
            return ['valid' => false, 'message' => 'Coupon is not yet valid'];
        }
        if ($validUntil && $today > $validUntil) {
            return ['valid' => false, 'message' => 'Coupon has expired'];
        }

        // Check usage limit
        if ($this->usage_limit && $this->usage_count >= $this->usage_limit) {
            return ['valid' => false, 'message' => 'Coupon usage limit reached'];
        }

        // Check minimum purchase
        if ($order->subtotal < $this->minimum_purchase) {
            return [
                'valid' => false,
                'message' => "Minimum purchase of {$this->minimum_purchase} BDT required",
            ];
        }

        if ($this->first_order_only && ! $customer) {
            return ['valid' => false, 'message' => 'This coupon requires a registered customer'];
        }

        // Check customer-specific validations
        if ($customer) {
            // Per-customer limit: only completed orders count (draft/in-flight checkout must not block)
            $customerUsageQuery = SalesOrder::where('customer_id', $customer->id)
                ->where('coupon_code', $this->code)
                ->where('status', SalesOrder::STATUS_COMPLETED);

            if ($excludeOrderId) {
                $customerUsageQuery->where('id', '!=', $excludeOrderId);
            } elseif ($order->exists && $order->id) {
                $customerUsageQuery->where('id', '!=', $order->id);
            }

            $customerUsage = $customerUsageQuery->count();

            if ($customerUsage >= $this->usage_limit_per_customer) {
                return ['valid' => false, 'message' => 'You have already used this coupon'];
            }

            // Check first order only
            if ($this->first_order_only && $customer->total_orders > 0) {
                return ['valid' => false, 'message' => 'This coupon is only for first-time customers'];
            }

            // Check loyalty requirements
            if ($this->loyalty_only) {
                if (! $customer || $customer->loyalty_points <= 0) {
                    return ['valid' => false, 'message' => 'This coupon is only for loyalty members'];
                }
                if ($this->loyalty_level && $customer->loyalty_level !== $this->loyalty_level) {
                    return [
                        'valid' => false,
                        'message' => "This coupon requires {$this->loyalty_level} loyalty level",
                    ];
                }
            }

            // Check customer group restriction
            if (! empty($this->applicable_customer_groups) && is_array($this->applicable_customer_groups)) {
                $customerGroup = $customer->customer_group ?? 'retail';
                if (! in_array($customerGroup, $this->applicable_customer_groups)) {
                    return [
                        'valid' => false,
                        'message' => 'This coupon is not available for your customer group',
                    ];
                }
            }
        } elseif (! empty($this->applicable_customer_groups) && is_array($this->applicable_customer_groups)) {
            return ['valid' => false, 'message' => 'This coupon requires a registered customer'];
        }

        // Check minimum quantity and category restrictions.
        // Do not reload items when already set (POS validate API uses an unsaved order with in-memory items).
        if (! $order->relationLoaded('items')) {
            $order->load('items');
        }
        if ($order->items->isNotEmpty()) {
            $orderQuantity = $this->getOrderQuantity($order);
            if ($this->minimum_quantity && $orderQuantity < $this->minimum_quantity) {
                return [
                    'valid' => false,
                    'message' => "Minimum {$this->minimum_quantity} item(s) required",
                ];
            }

            $eligibleResult = $this->getEligibleSubtotalAndQuantity($order);
            if ($eligibleResult['quantity'] <= 0) {
                return [
                    'valid' => false,
                    'message' => 'No eligible items in cart for this coupon',
                ];
            }
        }

        return ['valid' => true, 'message' => 'Coupon is valid'];
    }

    /**
     * Get total quantity of items in order (for minimum_quantity check).
     */
    protected function getOrderQuantity(SalesOrder $order): float
    {
        if (! $order->relationLoaded('items')) {
            $order->load('items');
        }

        return (float) $order->items->sum('quantity');
    }

    /**
     * Get eligible subtotal and quantity based on category/product restrictions.
     * Returns ['subtotal' => float, 'quantity' => float].
     */
    public function getEligibleSubtotalAndQuantity(SalesOrder $order): array
    {
        if (! $order->relationLoaded('items')) {
            $order->load('items.product');
        }
        $items = $order->items;
        if ($items->isEmpty()) {
            return ['subtotal' => 0, 'quantity' => 0];
        }

        $applicableCategories = $this->applicable_categories ?? [];
        $applicableProducts = $this->applicable_products ?? [];
        $excludedCategories = $this->excluded_categories ?? [];
        $excludedProducts = $this->excluded_products ?? [];

        $hasCategoryRestriction = ! empty($applicableCategories) || ! empty($excludedCategories);
        $hasProductRestriction = ! empty($applicableProducts) || ! empty($excludedProducts);

        if (! $hasCategoryRestriction && ! $hasProductRestriction) {
            return [
                'subtotal' => (float) $order->subtotal,
                'quantity' => (float) $items->sum('quantity'),
            ];
        }

        $eligibleSubtotal = 0;
        $eligibleQuantity = 0;

        foreach ($items as $item) {
            $product = $item->product;
            if (! $product) {
                continue;
            }
            $categoryId = $product->category_id;
            $productId = $product->id;

            if ($hasProductRestriction) {
                if (! empty($excludedProducts) && in_array($productId, $excludedProducts)) {
                    continue;
                }
                if (! empty($applicableProducts) && ! in_array($productId, $applicableProducts)) {
                    continue;
                }
            }

            if ($hasCategoryRestriction) {
                if (! empty($excludedCategories) && $categoryId && in_array($categoryId, $excludedCategories)) {
                    continue;
                }
                if (! empty($applicableCategories) && (! $categoryId || ! in_array($categoryId, $applicableCategories))) {
                    continue;
                }
            }

            $eligibleSubtotal += (float) ($item->subtotal ?? ($item->quantity * $item->unit_price));
            $eligibleQuantity += (float) $item->quantity;
        }

        return ['subtotal' => $eligibleSubtotal, 'quantity' => $eligibleQuantity];
    }

    /**
     * Calculate discount amount for an order.
     * Respects category/product restrictions - discount applies only to eligible items.
     */
    public function calculateDiscount(SalesOrder $order): float
    {
        $eligible = $this->getEligibleSubtotalAndQuantity($order);
        $baseAmount = $eligible['subtotal'];

        if ($baseAmount <= 0) {
            return 0;
        }

        if ($this->type === self::TYPE_FIXED) {
            return min((float) $this->discount_value, $baseAmount);
        }

        $discount = ($baseAmount * (float) $this->discount_value) / 100;

        if ($this->maximum_discount) {
            $discount = min($discount, (float) $this->maximum_discount);
        }

        return min($discount, $baseAmount);
    }

    /**
     * Increment usage count.
     */
    public function incrementUsage(): void
    {
        $this->increment('usage_count');
    }

    /**
     * Get sales orders that used this coupon.
     */
    public function salesOrders()
    {
        return $this->hasMany(SalesOrder::class, 'coupon_id');
    }

    /**
     * Get total discount given by this coupon.
     */
    public function getTotalDiscountGivenAttribute(): float
    {
        return $this->salesOrders()
            ->where('status', '!=', SalesOrder::STATUS_CANCELLED)
            ->sum('coupon_discount') ?? 0;
    }

    /**
     * Get total revenue from orders using this coupon.
     */
    public function getTotalRevenueAttribute(): float
    {
        return $this->salesOrders()
            ->where('status', '!=', SalesOrder::STATUS_CANCELLED)
            ->sum('total_amount') ?? 0;
    }

    /**
     * Get usage percentage.
     */
    public function getUsagePercentageAttribute(): float
    {
        if (! $this->usage_limit) {
            return 0;
        }

        return ($this->usage_count / $this->usage_limit) * 100;
    }
}
