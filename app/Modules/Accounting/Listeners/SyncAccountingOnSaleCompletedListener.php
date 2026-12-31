<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Listeners;

use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Modules\Sales\Events\SaleCompletedEvent;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class SyncAccountingOnSaleCompletedListener implements ShouldQueue
{
    public function __construct(
        protected AccountingRepositoryInterface $accountingRepository,
    ) {}

    public function handle(SaleCompletedEvent $event): void
    {
        $order = $event->salesOrder;

        if (! empty($order->tenant_id) && function_exists('tenancy')) {
            $tenant = Tenant::find($order->tenant_id);
            if ($tenant && (! tenancy()->initialized || tenancy()->tenant?->id !== $tenant->id)) {
                tenancy()->initialize($tenant);
            }
        }

        Log::info("Synchronizing accounting ledger for Sale Order #{$order->order_number} (Total: {$order->total_amount})");

        $totalAmount = (float) ($order->total_amount ?? 0);
        if ($totalAmount > 0 && empty($order->ledger_posted_at)) {
            try {
                $order->postToLedger();
            } catch (\Throwable $e) {
                Log::error('Failed to post sales order to ledger in SyncAccountingOnSaleCompletedListener', [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
