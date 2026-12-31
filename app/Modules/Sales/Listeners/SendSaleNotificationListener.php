<?php

declare(strict_types=1);

namespace App\Modules\Sales\Listeners;

use App\Modules\Integrations\Services\CustomerNotificationService;
use App\Modules\Sales\Events\SaleCompletedEvent;
use Illuminate\Support\Facades\Log;

class SendSaleNotificationListener
{
    public function __construct(
        protected CustomerNotificationService $notificationService,
    ) {}

    public function handle(SaleCompletedEvent $event): void
    {
        try {
            $this->notificationService->sendSaleCompletedNotification($event->salesOrder);
        } catch (\Throwable $e) {
            Log::warning('SendSaleNotificationListener failed', [
                'order_id' => $event->salesOrder->id ?? null,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
