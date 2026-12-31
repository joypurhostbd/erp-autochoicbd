<?php

namespace App\Modules\Sales\Models;

use App\Modules\Inventory\Models\Batch;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductVariant;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesOrderItem extends Model
{
    use HasFactory, HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'sales_order_id',
        'product_id',
        'variant_id',
        'product_name',
        'product_sku',
        'quantity',
        'delivered_quantity',
        'backorder_quantity',
        'unit_price',
        'unit_cost',
        'discount_rate',
        'discount_amount',
        'tax_rate',
        'tax_amount',
        'subtotal',
        'total_amount',
        'notes',
        'serial_imei',
        'batch_numbers',
    ];

    protected $casts = [
        'batch_numbers' => 'array',
        'quantity' => 'decimal:2',
        'delivered_quantity' => 'decimal:2',
        'backorder_quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'unit_cost' => 'decimal:2',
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
            // Store product details at time of sale
            if ($item->product_id && ! $item->product_name) {
                $product = Product::find($item->product_id);
                if ($product) {
                    $item->product_name = $product->name;
                    $item->product_sku = $product->sku;
                    $item->unit_cost = $product->cost_price ?? 0;
                }
            }

            $item->calculateTotals();
        });
    }

    /**
     * Calculate line item totals (subtotal, discount amount, tax amount, total amount).
     */
    public function calculateTotals(): void
    {
        $qty = (float) ($this->quantity ?? 0);
        $price = (float) ($this->unit_price ?? 0);
        $discountRate = (float) ($this->discount_rate ?? 0);
        $taxRate = (float) ($this->tax_rate ?? 0);

        // Calculate subtotal (before discount and tax)
        $this->subtotal = $qty * $price;

        // Calculate discount amount
        $this->discount_amount = ($this->subtotal * $discountRate) / 100;

        // Calculate tax amount on discounted amount
        $taxableAmount = max(0, $this->subtotal - $this->discount_amount);
        $this->tax_amount = ($taxableAmount * $taxRate) / 100;

        // Calculate total amount
        $this->total_amount = $taxableAmount + $this->tax_amount;
    }

    /**
     * Get the sales order that owns the item.
     */
    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    /**
     * Get the product that owns the item.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the variant for this item (if applicable).
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    /**
     * Alias for variant relationship.
     */
    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    /**
     * Get display value for Serial/IMEI or Batch (for receipts and show page).
     * Returns serial_imei if set, otherwise comma-separated batch numbers, otherwise —.
     */
    public function getSerialOrBatchDisplayAttribute(): string
    {
        $serial = trim((string) ($this->attributes['serial_imei'] ?? ''));
        if ($serial !== '') {
            return $serial;
        }
        $batchNumbers = $this->getBatchNumbersArray();
        if ($batchNumbers !== []) {
            return implode(', ', $batchNumbers);
        }

        return '—';
    }

    /**
     * Get batch_numbers as a normalized array (handles JSON string from DB, cast, and raw).
     */
    public function getBatchNumbersArray(): array
    {
        // Casted attribute (batch_numbers cast to array)
        $batchNumbers = $this->getAttribute('batch_numbers');
        if (is_array($batchNumbers) && $batchNumbers !== []) {
            $normalized = array_filter(array_map('trim', $batchNumbers));
            if ($normalized !== []) {
                return array_values($normalized);
            }
        }
        // Raw from attributes (PostgreSQL may store/return as string)
        $raw = $this->attributes['batch_numbers'] ?? null;
        if ($raw === null) {
            $raw = $this->getRawOriginal('batch_numbers');
        }
        if ($raw === null) {
            return [];
        }
        if (is_array($raw)) {
            $normalized = array_filter(array_map('trim', $raw));

            return $normalized ? array_values($normalized) : [];
        }
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $arr = is_array($decoded) ? $decoded : [];
            $normalized = array_filter(array_map('trim', $arr));

            return $normalized ? array_values($normalized) : [];
        }

        return [];
    }

    /**
     * Get calculated returned quantity for this line item.
     */
    public function getReturnedQuantityAttribute(): float
    {
        $returnedQty = 0.0;

        // 1. From SalesReturnItem (vouchers via /returns)
        if ($this->relationLoaded('salesOrder') && $this->salesOrder && $this->salesOrder->relationLoaded('returns')) {
            foreach ($this->salesOrder->returns as $sReturn) {
                if (in_array($sReturn->status, ['cancelled', 'rejected'], true)) {
                    continue;
                }
                if ($sReturn->relationLoaded('items')) {
                    foreach ($sReturn->items as $rItem) {
                        if ($rItem->sales_order_item_id == $this->id || ($rItem->product_id == $this->product_id && $rItem->product_variant_id == $this->variant_id)) {
                            $returnedQty += (float) ($rItem->return_quantity ?? 0);
                        }
                    }
                }
            }
        } else {
            $returnItemsSum = SalesReturnItem::whereHas('salesReturn', function ($q) {
                $q->whereNotIn('status', ['cancelled', 'rejected']);
            })
                ->where(function ($q) {
                    $q->where('sales_order_item_id', $this->id)
                        ->orWhere(function ($sub) {
                            $sub->where('product_id', $this->product_id);
                        });
                })
                ->where('sales_order_item_id', $this->id)
                ->sum('return_quantity');

            $returnedQty += (float) $returnItemsSum;
        }

        // 2. From direct SalesOrderRefund details
        if ($this->relationLoaded('salesOrder') && $this->salesOrder && $this->salesOrder->relationLoaded('refunds')) {
            foreach ($this->salesOrder->refunds as $refund) {
                $details = $refund->details;
                if (is_array($details)) {
                    foreach ($details as $detail) {
                        if (! empty($detail['item_id']) && $detail['item_id'] == $this->id) {
                            $returnedQty += (float) ($detail['quantity'] ?? 0);
                        } elseif (empty($detail['item_id']) && ! empty($detail['product_id']) && $detail['product_id'] == $this->product_id) {
                            $returnedQty += (float) ($detail['quantity'] ?? 0);
                        }
                    }
                }
            }
        } else {
            $refunds = SalesOrderRefund::where('sales_order_id', $this->sales_order_id)->get();
            foreach ($refunds as $refund) {
                $details = $refund->details;
                if (is_array($details)) {
                    foreach ($details as $detail) {
                        if (! empty($detail['item_id']) && $detail['item_id'] == $this->id) {
                            $returnedQty += (float) ($detail['quantity'] ?? 0);
                        } elseif (empty($detail['item_id']) && ! empty($detail['product_id']) && $detail['product_id'] == $this->product_id) {
                            $returnedQty += (float) ($detail['quantity'] ?? 0);
                        }
                    }
                }
            }
        }

        return min((float) $this->quantity, round($returnedQty, 2));
    }

    /**
     * Get net remaining quantity after returns (original quantity minus returned quantity).
     */
    public function getNetQuantityAttribute(): float
    {
        return max(0.0, round((float) $this->quantity - $this->returned_quantity, 2));
    }

    /**
     * Check if this item has any backordered quantity pending fulfillment.
     */
    public function isBackordered(): bool
    {
        return (float) ($this->backorder_quantity ?? 0) > 0;
    }
}
