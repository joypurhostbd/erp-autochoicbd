<?php

declare(strict_types=1);

namespace App\Modules\Sales\Actions;

use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesReturn;
use App\Modules\Sales\Models\SalesReturnRefund;
use App\Modules\Sales\Services\SalesReturnService;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Auth;

class SettleSalesReturnExchangeAction extends Action
{
    public function __construct(
        protected SalesReturnService $salesReturnService,
        protected CascadeReturnExcessCreditAction $cascadeAction,
    ) {}

    /**
     * Settle return voucher credit for an exchange sales order.
     *
     * @return float Return credit applied towards the sales order
     */
    public function execute(
        SalesOrder $salesOrder,
        int|SalesReturn $returnVoucher,
        float $additionalPaid = 0.0,
        ?string $additionalPaymentMethod = null
    ): float {
        $salesReturn = $returnVoucher instanceof SalesReturn
            ? $returnVoucher
            : SalesReturn::where('id', (int) $returnVoucher)
                ->whereNull('replacement_sales_order_id')
                ->whereNotIn('status', [SalesReturn::STATUS_CANCELLED, SalesReturn::STATUS_REJECTED])
                ->first();

        if (! $salesReturn) {
            return 0.0;
        }

        $netReturn = (float) $salesReturn->net_return_amount;
        $orderTotal = (float) $salesOrder->total_amount;
        $creditToApply = min($orderTotal, $netReturn);
        $excessCredit = round($netReturn - $creditToApply, 2);

        // 1. Create store credit payment record for applied exchange credit
        if ($creditToApply > 0) {
            Payment::create([
                'tenant_id' => tenant('id'),
                'sales_order_id' => $salesOrder->id,
                'payment_method' => Payment::METHOD_STORE_CREDIT,
                'amount' => $creditToApply,
                'status' => Payment::STATUS_COMPLETED,
                'paid_at' => now(),
                'reference_number' => $salesReturn->return_number,
                'notes' => "Exchange Credit from Return Voucher #{$salesReturn->return_number}",
                'processed_by' => Auth::id(),
            ]);
        }

        // 2. If additional cash / bank payment was made now, create payment record
        if ($additionalPaid > 0) {
            $method = $additionalPaymentMethod && ! in_array($additionalPaymentMethod, ['store_credit', 'mixed'], true)
                ? $additionalPaymentMethod
                : Payment::METHOD_CASH;

            Payment::create([
                'tenant_id' => tenant('id'),
                'sales_order_id' => $salesOrder->id,
                'payment_method' => $method,
                'amount' => $additionalPaid,
                'status' => Payment::STATUS_COMPLETED,
                'paid_at' => now(),
                'notes' => "Additional payment for Exchange Order #{$salesOrder->order_number}",
                'processed_by' => Auth::id(),
            ]);
        }

        // 3. Create SalesReturnRefund record indicating applied exchange portion
        $exchangeRefund = SalesReturnRefund::create([
            'tenant_id' => (string) tenant('id'),
            'sales_return_id' => $salesReturn->id,
            'payment_method' => SalesReturnRefund::METHOD_EXCHANGE,
            'amount' => $creditToApply,
            'reference_no' => $salesOrder->order_number,
            'status' => SalesReturnRefund::STATUS_COMPLETED,
            'processed_by' => Auth::id(),
            'processed_at' => now(),
        ]);

        // Post accounting journal entries for the applied exchange portion
        $this->salesReturnService->postReturnJournalEntries(
            $salesReturn,
            $exchangeRefund,
            Auth::user()
        );

        // 4. Cascade any excess unconsumed return credit across customer dues & store credit
        if ($excessCredit > 0) {
            $cascadeResult = $this->cascadeAction->execute(
                $salesReturn,
                $excessCredit,
                $salesOrder,
                Auth::user(),
                true
            );

            foreach ($cascadeResult['refund_records'] as $cascadeRefund) {
                $this->salesReturnService->postReturnJournalEntries(
                    $salesReturn,
                    $cascadeRefund,
                    Auth::user(),
                    0.0,
                    $cascadeResult['due_reduction'],
                    $cascadeResult['excess_store_credit']
                );
            }
        }

        // 5. Link return voucher to this new replacement sales order and mark completed
        $salesReturn->update([
            'replacement_sales_order_id' => $salesOrder->id,
            'return_mode' => SalesReturn::MODE_EXCHANGE,
            'status' => SalesReturn::STATUS_COMPLETED,
        ]);

        // 6. Append exchange reference note to sales order
        $existingNotes = (string) ($salesOrder->notes ?? '');
        $exchangeNote = "Exchange Replacement for Return Voucher #{$salesReturn->return_number}";
        $salesOrder->update([
            'notes' => $existingNotes !== '' ? "{$existingNotes} | {$exchangeNote}" : $exchangeNote,
        ]);

        return $creditToApply;
    }
}
