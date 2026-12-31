<?php

namespace App\Modules\Product\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompositeProductItem extends Model
{
    protected $fillable = [
        'composite_product_id',
        'product_id',
        'variant_id',
        'quantity',
        'price_override',
        'sort_order',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'price_override' => 'decimal:2',
        'sort_order' => 'integer',
    ];

    /**
     * Get the composite product that owns this item.
     */
    public function compositeProduct(): BelongsTo
    {
        return $this->belongsTo(CompositeProduct::class, 'composite_product_id');
    }

    /**
     * Get the product component.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the variant component (if applicable).
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }

    /**
     * Get the item price (override or product/variant price).
     */
    public function getItemPriceAttribute(): float
    {
        if ($this->price_override !== null) {
            return (float) $this->price_override;
        }

        $this->loadMissing(['product', 'variant']);

        if ($this->variant_id && $this->variant) {
            return (float) $this->variant->price;
        }

        return (float) ($this->product?->selling_price ?? 0);
    }
}
