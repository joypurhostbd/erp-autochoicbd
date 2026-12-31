<?php

namespace App\Modules\Product\Models;

use App\Modules\Crm\Models\Customer;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Settings\Models\Setting;
use App\Traits\Auditable;
use App\Traits\HasTenantScope;
use App\Traits\OptimisticLock;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use Auditable, HasFactory, HasTenantScope, OptimisticLock, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'category_id',
        'brand_id',
        'name',
        'sku',
        'barcode',
        'serial_number',
        'custom_field',
        'description',
        'warranty',
        'cost_price',
        'selling_price',
        'profit_margin',
        'wholesale_selling_price',
        'unit',
        'stock_quantity',
        'min_stock_level',
        'warehouse_id',
        'image',
        'is_active',
        'track_inventory',
        'inventory_method',
        'attributes',
        'product_type',
        'is_variable',
        'is_composite',
        'is_service',
        'manage_stock',
        'version',
    ];

    protected $casts = [
        'category_id' => 'integer',
        'brand_id' => 'integer',
        'cost_price' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'profit_margin' => 'decimal:2',
        'wholesale_selling_price' => 'decimal:2',
        'stock_quantity' => 'decimal:2',
        'min_stock_level' => 'decimal:2',
        'is_active' => 'boolean',
        'track_inventory' => 'boolean',
        'attributes' => 'array',
        'is_variable' => 'boolean',
        'is_composite' => 'boolean',
        'is_service' => 'boolean',
        'manage_stock' => 'boolean',
    ];

    /**
     * Product type constants.
     */
    const TYPE_SIMPLE = 'simple';

    const TYPE_VARIABLE = 'variable';

    const TYPE_COMPOSITE = 'composite';

    const TYPE_SERVICE = 'service';

    /**
     * Get the category that owns the product.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Get the brand that owns the product.
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * Get the stock ledgers for the product.
     */
    public function stockLedgers()
    {
        return $this->hasMany(StockLedger::class);
    }

    /**
     * Check if opening stock has already been configured for this product.
     */
    public function hasOpeningStockBeenSet(): bool
    {
        return $this->stockLedgers()
            ->where(function ($q) {
                $q->where('reference_type', 'opening_stock')
                    ->orWhere('transaction_type', StockLedger::TYPE_OPENING_STOCK)
                    ->orWhere('notes', 'like', '%Opening Stock%');
            })
            ->exists();
    }

    /**
     * Get per-unit serial numbers / emails for this product (for returns identification).
     */
    public function productSerials(): HasMany
    {
        return $this->hasMany(ProductSerial::class);
    }

    /**
     * Get the first available serial number for this product without loading all serials into memory.
     */
    public function firstAvailableSerial(): HasOne
    {
        return $this->hasOne(ProductSerial::class)
            ->where('status', ProductSerial::STATUS_AVAILABLE)
            ->oldest('id');
    }

    /**
     * Get the batches for the product.
     */
    public function batches()
    {
        return $this->hasMany(Batch::class);
    }

    /**
     * Check if batch tracking is enabled for this product.
     */
    public function hasBatchTracking(): bool
    {
        $attrs = $this->getAttribute('attributes');
        if (is_array($attrs) && ! empty($attrs['batch_tracking']['enabled'])) {
            return true;
        }

        return in_array($this->inventory_method, ['fifo', 'lifo'], true);
    }

    /**
     * Check if serial / IMEI tracking is enabled for this product.
     */
    public function hasSerialTracking(): bool
    {
        $attrs = $this->getAttribute('attributes');
        if (is_array($attrs) && ! empty($attrs['serial_tracking']['enabled'])) {
            return true;
        }

        if ($this->relationLoaded('productSerials')) {
            return $this->productSerials->isNotEmpty();
        }

        return $this->productSerials()->exists();
    }

    /**
     * Accessor for has_serial_tracking attribute.
     */
    public function getHasSerialTrackingAttribute(): bool
    {
        return $this->hasSerialTracking();
    }

    /**
     * Check if batch is required on purchase receive.
     */
    public function requireBatchOnPurchase(): bool
    {
        $attrs = $this->getAttribute('attributes');

        return $this->hasBatchTracking() && ! empty($attrs['batch_tracking']['require_batch_on_purchase']);
    }

    /**
     * Check if batch is required on sales checkout.
     */
    public function requireBatchOnSale(): bool
    {
        $attrs = $this->getAttribute('attributes');

        return $this->hasBatchTracking() && ! empty($attrs['batch_tracking']['require_batch_on_sale']);
    }

    /**
     * Get batch tracking configuration array.
     *
     * @return array<string, mixed>
     */
    public function getBatchConfig(): array
    {
        $attrs = $this->getAttribute('attributes');
        if (! is_array($attrs) || empty($attrs['batch_tracking'])) {
            return [];
        }

        return (array) $attrs['batch_tracking'];
    }

    /**
     * Check if expiry date tracking is enabled for this product.
     */
    public function trackExpiryDate(): bool
    {
        $attrs = $this->getAttribute('attributes');

        return $this->hasBatchTracking() && ! empty($attrs['batch_tracking']['track_expiry_date']);
    }

    /**
     * Check if manufacturing date tracking is enabled for this product.
     */
    public function trackManufacturingDate(): bool
    {
        $attrs = $this->getAttribute('attributes');

        return $this->hasBatchTracking() && ! empty($attrs['batch_tracking']['track_manufacturing_date']);
    }

    /**
     * Check if auto calculate expiry date from manufacturing date is enabled.
     */
    public function autoCalculateExpiry(): bool
    {
        $attrs = $this->getAttribute('attributes');

        return $this->hasBatchTracking() && ! empty($attrs['batch_tracking']['auto_calculate_expiry']);
    }

    /**
     * Check if product is low in stock.
     */
    public function isLowStock(): bool
    {
        $attrs = $this->getAttributes();
        $trackInv = array_key_exists('track_inventory', $attrs) ? (bool) ($attrs['track_inventory'] ?? false) : false;

        return $trackInv && $this->stock_quantity <= $this->min_stock_level;
    }

    /**
     * Get stock quantity for a specific warehouse.
     */
    public function getStockForWarehouse($warehouseId): float
    {
        return $this->stockLedgers()
            ->where('warehouse_id', $warehouseId)
            ->sum('quantity');
    }

    /**
     * Get variants for variable products.
     */
    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    /**
     * Get composite product details.
     */
    public function compositeProduct()
    {
        return $this->hasOne(CompositeProduct::class);
    }

    /**
     * Get products that are part of this composite product.
     */
    public function compositeItems()
    {
        return $this->hasMany(CompositeProductItem::class, 'composite_product_id', 'id')
            ->whereHas('compositeProduct', function ($query) {
                $query->where('product_id', $this->id);
            });
    }

    /**
     * Check if product is variable.
     */
    public function isVariable(): bool
    {
        return $this->product_type === self::TYPE_VARIABLE || $this->is_variable;
    }

    /**
     * Check if product is composite.
     */
    public function isComposite(): bool
    {
        return $this->product_type === self::TYPE_COMPOSITE || $this->is_composite;
    }

    /**
     * Check if product is service.
     */
    public function isService(): bool
    {
        return $this->product_type === self::TYPE_SERVICE || $this->is_service;
    }

    /**
     * Get minimum variant price.
     */
    public function getMinVariantPrice(): ?float
    {
        if (! $this->isVariable()) {
            return null;
        }

        return $this->variants()->min('price');
    }

    /**
     * Get maximum variant price.
     */
    public function getMaxVariantPrice(): ?float
    {
        if (! $this->isVariable()) {
            return null;
        }

        return $this->variants()->max('price');
    }

    /**
     * Get price tiers for this product.
     */
    public function priceTiers()
    {
        return $this->hasMany(ProductPriceTier::class);
    }

    /**
     * Selling price for POS/sales, using live composite bundle price when applicable.
     */
    public function getEffectiveSellingPrice(): float
    {
        if ($this->isComposite()) {
            $this->loadMissing(['compositeProduct.items.product', 'compositeProduct.items.variant']);

            if ($this->compositeProduct) {
                return $this->compositeProduct->final_price;
            }
        }

        return (float) $this->selling_price;
    }

    /**
     * Wholesale selling price for POS/sales, with fallback to effective selling price.
     */
    public function getEffectiveWholesalePrice(): float
    {
        $wholesale = (float) ($this->wholesale_selling_price ?? 0);
        if ($wholesale > 0) {
            return $wholesale;
        }

        return $this->getEffectiveSellingPrice();
    }

    /**
     * Resolve target price by sales order channel.
     */
    public function getPriceForOrderChannel(?string $channel = 'retail'): float
    {
        $wholesaleEnabled = (bool) Setting::getValue('enable_wholesale_pricing', false);
        if ($wholesaleEnabled && strtolower((string) $channel) === 'wholesale') {
            return $this->getEffectiveWholesalePrice();
        }

        return $this->getEffectiveSellingPrice();
    }

    /**
     * Get the appropriate price for a customer and quantity.
     *
     * @param  string|null  $customerGroup  Customer group (retail, wholesale, vip)
     * @param  float  $quantity  Order quantity
     * @return float The price to use
     */
    public function getPriceForCustomer(?string $customerGroup = null, float $quantity = 1): float
    {
        // First, try to get customer group-based price
        if ($customerGroup) {
            $groupTier = ProductPriceTier::getPriceForCustomerGroup($this->id, $customerGroup);
            if ($groupTier) {
                return (float) $groupTier->price;
            }

            // If wholesale customer and wholesale pricing enabled, use effective wholesale price
            if (strtolower($customerGroup) === 'wholesale') {
                $wholesaleEnabled = (bool) Setting::getValue('enable_wholesale_pricing', false);
                if ($wholesaleEnabled && (float) ($this->wholesale_selling_price ?? 0) > 0) {
                    return (float) $this->wholesale_selling_price;
                }
            }
        }

        // Then, try to get quantity-based price
        $quantityTier = ProductPriceTier::getPriceForQuantity($this->id, $quantity);
        if ($quantityTier) {
            return (float) $quantityTier->price;
        }

        // Fall back to default selling price (live composite price when applicable)
        return $this->getEffectiveSellingPrice();
    }

    /**
     * Active variants for sales/PO line pickers (variable products only).
     *
     * @return list<array<string, mixed>>
     */
    public function variantsForOrderForms(?Warehouse $warehouse = null): array
    {
        if (! $this->isVariable()) {
            return [];
        }

        $warehouseId = $warehouse?->id;

        return $this->variants()
            ->where('is_active', true)
            ->with(['attributeValues.attribute'])
            ->orderBy('sort_order')
            ->get()
            ->map(function (ProductVariant $variant) use ($warehouseId) {
                $variantStock = (int) $variant->stock_quantity;
                if ($warehouseId) {
                    if ((int) $variant->warehouse_id === (int) $warehouseId || $variant->warehouse_id === null) {
                        $variantStock = (int) $variant->stock_quantity;
                    } else {
                        $variantStock = 0;
                    }
                }

                $label = $variant->name ?: $variant->display_name;

                return [
                    'id' => $variant->id,
                    'label' => $label,
                    'name' => $variant->name ?: $variant->display_name,
                    'sku' => $variant->sku ?: ($this->sku.'-'.$variant->id),
                    'barcode' => $variant->barcode,
                    'price' => $variant->price !== null ? (float) $variant->price : null,
                    'profit_margin' => $variant->profit_margin !== null ? (float) $variant->profit_margin : null,
                    'wholesale_price' => $variant->wholesale_price !== null ? (float) $variant->wholesale_price : ($variant->price !== null ? (float) $variant->price : null),
                    'cost' => $variant->cost !== null ? (float) $variant->cost : (float) ($this->cost_price ?? 0),
                    'stock_quantity' => $variantStock,
                    'attributes' => $variant->attributeValues->map(function ($value) {
                        return [
                            'attribute_name' => $value->attribute->name ?? '',
                            'display_value' => $value->display_value ?: $value->value,
                        ];
                    })->values()->all(),
                ];
            })
            ->values()
            ->all();
    }
}
