<?php

namespace App\Modules\Product\Models;

use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Sales\Models\SalesOrderItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductSerial extends Model
{
    protected $table = 'product_serials';

    protected $fillable = [
        'tenant_id',
        'product_id',
        'variant_id',
        'serial_number',
        'status',
        'warehouse_id',
        'batch_id',
        'sales_order_item_id',
    ];

    const STATUS_AVAILABLE = 'available';

    const STATUS_SOLD = 'sold';

    const STATUS_RETURNED = 'returned';

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * The variant this unit is, when the product is variable.
     *
     * A serial identifies one physical unit, so for a variable product it has to name the
     * variant too — otherwise the unit cannot be priced, costed, or checked against the
     * variant the cashier selected.
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function salesOrderItem(): BelongsTo
    {
        return $this->belongsTo(SalesOrderItem::class, 'sales_order_item_id');
    }
}
