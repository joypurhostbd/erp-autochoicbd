<?php

namespace App\Modules\Purchase\Models;

use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductVariant;
use App\Modules\Purchase\Services\PurchasePricingCalculator;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderItem extends Model
{
    use HasFactory, HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'purchase_order_id',
        'product_id',
        'variant_id',
        'quantity',
        'received_quantity',
        'unit_cost',
        'profit_margin',
        'selling_price',
        'wholesale_selling_price',
        'discount_rate',
        'discount_amount',
        'tax_rate',
        'tax_amount',
        'subtotal',
        'total_amount',
        'notes',
        'serial_imei',
    ];

    protected $casts = [
        'quantity' => 'decimal:4',
        'received_quantity' => 'decimal:4',
        'unit_cost' => 'decimal:2',
        'profit_margin' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'wholesale_selling_price' => 'decimal:2',
        'discount_rate' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($item) {
            // Calculate subtotal (before discount and tax)
            $item->subtotal = $item->quantity * $item->unit_cost;

            // Calculate discount amount
            $item->discount_amount = ($item->subtotal * $item->discount_rate) / 100;

            // Calculate tax amount on discounted amount
            $taxableAmount = $item->subtotal - $item->discount_amount;
            $item->tax_amount = ($taxableAmount * $item->tax_rate) / 100;

            // Calculate total amount
            $item->total_amount = $taxableAmount + $item->tax_amount;

            // Reconcile selling_price and profit_margin only on creation or when pricing columns change,
            // so unrelated saves (e.g. serial_imei updates) never mutate historical pricing.
            $pricingDirty = ! $item->exists || $item->isDirty(['unit_cost', 'selling_price', 'profit_margin']);
            if ($pricingDirty) {
                $attributes = $item->getAttributes();
                $rawSelling = PurchasePricingCalculator::parseNullableFloat($attributes['selling_price'] ?? null);
                $rawMargin = PurchasePricingCalculator::parseNullableFloat($attributes['profit_margin'] ?? null);
                $unitCost = (float) ($attributes['unit_cost'] ?? 0);
                $sellingDirty = $item->exists && $item->isDirty('selling_price');
                $marginDirty = $item->exists && $item->isDirty('profit_margin');
                $hasMarginCol = PurchasePricingCalculator::tableHasProfitMarginColumn($item->getTable(), $item->getConnectionName());

                if ($sellingDirty && ! $marginDirty && $rawSelling === null) {
                    if ($hasMarginCol) {
                        $item->profit_margin = null;
                    }
                } elseif ($marginDirty && ! $sellingDirty && $rawMargin !== null) {
                    $resolved = app(PurchasePricingCalculator::class)->resolveLinePricing($unitCost, null, $rawMargin);
                    $item->selling_price = $resolved['selling_price'];
                    if ($hasMarginCol) {
                        $item->profit_margin = $resolved['profit_margin'];
                    }
                } elseif ($rawSelling !== null || $rawMargin !== null) {
                    $resolved = app(PurchasePricingCalculator::class)->resolveLinePricing($unitCost, $rawSelling, $rawMargin);
                    if ($rawSelling === null && $resolved['selling_price'] !== null) {
                        $item->selling_price = $resolved['selling_price'];
                    } elseif ($rawSelling !== null && $resolved['selling_price'] !== null && abs($rawSelling - $resolved['selling_price']) > 0.0001) {
                        $item->selling_price = $resolved['selling_price'];
                    }

                    if ($hasMarginCol && (array_key_exists('profit_margin', $attributes) || $resolved['profit_margin'] !== null)) {
                        $item->profit_margin = $resolved['profit_margin'];
                    }
                }
            }
        });
    }

    /**
     * Get the purchase order that owns the item.
     */
    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    /**
     * Get the product that owns the item.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }

    /**
     * Calculate this item's proportional share of the global order discount.
     */
    public function getAllocatedOrderDiscountAttribute(): float
    {
        $order = $this->purchaseOrder;
        if (! $order || (float) ($order->discount_amount ?? 0) <= 0) {
            return 0.0;
        }

        // Flat discount: distributed equally per unit across all order items (e.g. 10 BDT / 5 qty = 2 BDT/unit)
        if (($order->discount_type ?? 'flat') === 'flat') {
            $totalOrderQty = (float) $order->items->sum('quantity');
            if ($totalOrderQty > 0) {
                return round(((float) $order->discount_amount / $totalOrderQty) * (float) $this->quantity, 4);
            }
        }

        // Percentage discount: distributed proportionally based on net subtotal
        $lineNet = max(0, (float) $this->subtotal - (float) $this->discount_amount);
        $totalItemsNet = (float) $order->items->sum(fn ($i) => max(0, (float) $i->subtotal - (float) $i->discount_amount));

        if ($totalItemsNet <= 0) {
            return 0.0;
        }

        return round(($lineNet / $totalItemsNet) * (float) $order->discount_amount, 4);
    }

    /**
     * Calculate effective unit cost accounting for line discount and allocated order discount.
     */
    public function getEffectiveUnitCostAttribute(): float
    {
        $qty = (float) $this->quantity;
        if ($qty <= 0) {
            return (float) $this->unit_cost;
        }

        $lineNet = max(0, (float) $this->subtotal - (float) $this->discount_amount);
        $allocatedOrderDisc = $this->allocated_order_discount;
        $effectiveLineTotal = max(0, $lineNet - $allocatedOrderDisc);

        return round($effectiveLineTotal / $qty, 4);
    }
}
