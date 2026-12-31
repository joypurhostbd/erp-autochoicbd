<?php

declare(strict_types=1);

namespace App\Modules\Sales\Listeners;

use App\Modules\Integrations\Services\CustomerNotificationService;
use App\Modules\Sales\Events\PaymentReceivedEvent;
use Illuminate\Support\Facades\Log;

class SendPaymentNotificationListener
{
    public function __construct(
        protected CustomerNotificationService $notificationService,
    ) {}

    public function handle(PaymentReceivedEvent $event): void
    {
        try {
            $this->notificationService->sendPaymentReceivedNotification($event->payment);
        } catch (\Throwable $e) {
            Log::warning('SendPaymentNotificationListener failed', [
                'payment_id' => $event->payment->id ?? null,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
