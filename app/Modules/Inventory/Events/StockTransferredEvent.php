<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Events;

use App\Modules\Inventory\Models\StockLedger;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class StockTransferredEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * @param  list<StockLedger>  $outLedgers
     * @param  list<StockLedger>  $inLedgers
     */
    public function __construct(
        public readonly array $outLedgers,
        public readonly array $inLedgers,
        public readonly int $fromWarehouseId,
        public readonly int $toWarehouseId,
        public readonly string $reference,
    ) {}
}
