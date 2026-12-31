<?php

namespace App\Modules\Inventory\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Product\Models\Product;
use App\Traits\HasTenantScope;
use App\Traits\OptimisticLock;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockLedger extends Model
{
    use HasFactory, HasTenantScope, OptimisticLock;

    protected $fillable = [
        'tenant_id',
        'product_id',
        'batch_id',
        'warehouse_id',
        'transaction_type',
        'reference_type',
        'reference_id',
        'quantity',
        'unit_cost',
        'total_cost',
        'balance_quantity',
        'balance_cost',
        'inventory_method',
        'transaction_date',
        'notes',
        'created_by',
        'version',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_cost' => 'decimal:2',
        'total_cost' => 'decimal:2',
        'balance_quantity' => 'decimal:2',
        'balance_cost' => 'decimal:2',
        'transaction_date' => 'date',
    ];

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($ledger) {
            if (isset($ledger->total_cost)) {
                $ledger->total_cost = abs((float) $ledger->total_cost);
            }
            if (isset($ledger->unit_cost)) {
                $ledger->unit_cost = max(0.0, (float) $ledger->unit_cost);
            }
            if (isset($ledger->inventory_method)) {
                $ledger->inventory_method = strtolower((string) $ledger->inventory_method);
                if (! in_array($ledger->inventory_method, ['fifo', 'lifo', 'average'], true)) {
                    $ledger->inventory_method = 'fifo';
                }
            } else {
                $ledger->inventory_method = 'fifo';
            }
        });
    }

    /**
     * Transaction types.
     */
    const TYPE_IN = 'in';

    const TYPE_OUT = 'out';

    const TYPE_ADJUSTMENT = 'adjustment';

    const TYPE_TRANSFER = 'transfer';

    const TYPE_OPENING_STOCK = 'opening_stock';

    /**
     * Check if transaction is opening stock.
     */
    public function isOpeningStock(): bool
    {
        return $this->transaction_type === self::TYPE_OPENING_STOCK;
    }

    /**
     * Get the product that owns the stock ledger entry.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the warehouse that owns the stock ledger entry.
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /**
     * Get the batch that owns the stock ledger entry.
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    /**
     * Get the reference model (morphTo).
     */
    public function reference()
    {
        if ($this->reference_type === 'opening_stock' || $this->reference_type === self::TYPE_OPENING_STOCK) {
            return $this->belongsTo(Product::class, 'reference_id');
        }

        return $this->morphTo();
    }

    /**
     * Get the user who created this transaction.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }
}
