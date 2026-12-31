<?php

namespace App\Modules\Sales\Models;

use App\Modules\Inventory\Models\Batch;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductVariant;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesReturnItem extends Model
{
    use HasFactory, HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'sales_return_id',
        'sales_order_item_id',
        'product_id',
        'product_variant_id',
        'batch_id',
        'unit_price',
        'unit_cost',
        'return_quantity',
        'received_quantity',
        'inspected_quantity',
        'stock_posted_quantity',
        'discount_amount',
        'tax_amount',
        'line_total',
        'settlement_type',
        'condition',
        'disposition',
        'serial_imei',
        'return_reason',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'unit_cost' => 'decimal:2',
        'return_quantity' => 'decimal:2',
        'received_quantity' => 'decimal:2',
        'inspected_quantity' => 'decimal:2',
        'stock_posted_quantity' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'line_total' => 'decimal:2',
    ];

    const SETTLEMENT_REFUND = 'refund';

    const SETTLEMENT_EXCHANGE = 'exchange';

    const SETTLEMENT_STORE_CREDIT = 'store_credit';

    const SETTLEMENT_ADJUST_DUE = 'adjust_due';

    const CONDITION_SELLABLE = 'sellable';

    const CONDITION_OPEN_BOX = 'open_box';

    const CONDITION_REFURBISHABLE = 'refurbishable';

    const CONDITION_DAMAGED = 'damaged';

    const CONDITION_DEFECTIVE = 'defective';

    const CONDITION_SCRAP = 'scrap';

    const DISPOSITION_RESTORE_TO_STOCK = 'restore_to_stock';

    const DISPOSITION_DAMAGED_INVENTORY = 'damaged_inventory';

    const DISPOSITION_QC_QUARANTINE = 'qc_quarantine';

    const DISPOSITION_SCRAP = 'scrap';

    public function salesReturn(): BelongsTo
    {
        return $this->belongsTo(SalesReturn::class, 'sales_return_id');
    }

    public function salesOrderItem(): BelongsTo
    {
        return $this->belongsTo(SalesOrderItem::class, 'sales_order_item_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class, 'batch_id');
    }
}
