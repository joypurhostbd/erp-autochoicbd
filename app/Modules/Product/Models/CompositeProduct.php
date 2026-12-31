<?php

namespace App\Modules\Product\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CompositeProduct extends Model
{
    use HasFactory, HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'product_id',
        'name',
        'description',
        'price',
        'use_component_prices',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'use_component_prices' => 'boolean',
        'is_active' => 'boolean',
    ];

    /**
     * Get the product that owns this composite.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the items/components of this composite product.
     */
    public function items(): HasMany
    {
        return $this->hasMany(CompositeProductItem::class, 'composite_product_id');
    }

    /**
     * Calculate total price from components.
     */
    public function calculatePriceFromComponents(): float
    {
        $this->loadMissing(['items.product', 'items.variant']);

        return (float) $this->items->sum(function (CompositeProductItem $item) {
            return (float) $item->item_price * (int) $item->quantity;
        });
    }

    /**
     * Get final price (bundle price or calculated from components).
     */
    public function getFinalPriceAttribute(): float
    {
        if (! $this->use_component_prices && $this->price > 0) {
            return $this->price;
        }

        return $this->calculatePriceFromComponents();
    }
}
