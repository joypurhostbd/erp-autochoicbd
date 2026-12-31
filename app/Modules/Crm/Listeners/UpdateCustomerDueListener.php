<?php

declare(strict_types=1);

namespace App\Modules\Crm\Listeners;

use App\Modules\Crm\Contracts\CrmRepositoryInterface;
use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Services\CustomerService;
use App\Modules\Sales\Events\SaleCompletedEvent;
use App\Ship\Services\IdempotencyService;
use Illuminate\Contracts\Queue\ShouldQueue;

class UpdateCustomerDueListener implements ShouldQueue
{
    public function __construct(
        protected CrmRepositoryInterface $crmRepository,
        protected IdempotencyService $idempotencyService,
    ) {}

    public function handle(SaleCompletedEvent $event): void
    {
        $order = $event->salesOrder;

        // Idempotency guard — prevent duplicate processing on queue retry
        $idempotencyKey = 'customer-due-'.$order->id;
        if (! $this->idempotencyService->tryProcess($idempotencyKey, 'CustomerDueAdjusted', 'SalesOrder', (string) $order->id)) {
            return;
        }

        // Sales order dues are already tracked accurately on sales_orders table (due_amount).
        // customer.due_balance is dedicated strictly to opening/manual direct balances.
        // Sync customer financial totals without duplicate incrementing.
        if ($order->customer_id) {
            $customer = Customer::find($order->customer_id);
            if ($customer) {
                app(CustomerService::class)->syncCustomerTotals($customer);
            }
        }
    }
}
