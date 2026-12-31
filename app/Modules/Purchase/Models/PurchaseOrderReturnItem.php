<?php

namespace App\Modules\Purchase\Models;

use App\Modules\Product\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderReturnItem extends Model
{
    protected $fillable = [
        'tenant_id',
        'purchase_order_return_id',
        'purchase_order_item_id',
        'product_id',
        'quantity',
        'unit_cost',
        'serial_imei',
        'batch_number',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_cost' => 'decimal:2',
    ];

    public function purchaseOrderReturn(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderReturn::class);
    }

    public function purchaseOrderItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderItem::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
