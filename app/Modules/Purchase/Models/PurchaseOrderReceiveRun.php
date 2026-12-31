<?php

namespace App\Modules\Purchase\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class PurchaseOrderReceiveRun extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'tenant_id',
        'purchase_order_id',
        'status',
        'payload',
        'total_serial_units',
        'processed_serial_units',
        'pending_chunks',
        'completed_chunks',
        'error_message',
        'created_by',
    ];

    protected $casts = [
        'payload' => 'array',
        'total_serial_units' => 'integer',
        'processed_serial_units' => 'integer',
        'pending_chunks' => 'integer',
        'completed_chunks' => 'integer',
    ];

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function markFailed(string $message): void
    {
        $this->update([
            'status' => self::STATUS_FAILED,
            'error_message' => mb_substr($message, 0, 65000),
        ]);
    }

    public function incrementCompletedChunks(int $processedUnits): void
    {
        static::where('id', $this->id)->update([
            'processed_serial_units' => DB::raw('processed_serial_units + '.max(0, (int) $processedUnits)),
            'completed_chunks' => DB::raw('completed_chunks + 1'),
        ]);

        $this->refresh();

        if ($this->completed_chunks >= $this->pending_chunks && $this->pending_chunks > 0) {
            $this->update(['status' => self::STATUS_COMPLETED]);
        }
    }
}
