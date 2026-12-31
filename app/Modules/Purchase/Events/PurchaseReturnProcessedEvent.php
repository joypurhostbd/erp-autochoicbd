<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Events;

use App\Modules\Purchase\Models\PurchaseOrderReturn;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PurchaseReturnProcessedEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly PurchaseOrderReturn $purchaseReturn,
    ) {}
}
