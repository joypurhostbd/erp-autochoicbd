<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Events;

use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Models\PurchaseOrderPayment;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PurchasePaymentRecordedEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly PurchaseOrderPayment $payment,
        public readonly PurchaseOrder $purchaseOrder,
    ) {}
}
