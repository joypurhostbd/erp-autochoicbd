<?php

declare(strict_types=1);

namespace App\Modules\Sales\Actions;

use App\Modules\Sales\Contracts\SalesRepositoryInterface;
use App\Modules\Sales\Dtos\ProcessSalesRefundDto;
use App\Modules\Sales\Events\PaymentRefundedEvent;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderRefund;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use RuntimeException;

class ProcessSalesRefundAction extends Action
{
    public function __construct(
        protected SalesRepositoryInterface $salesRepository,
    ) {}

    public function run(SalesOrder $order, ProcessSalesRefundDto $dto): SalesOrderRefund
    {
        return $this->transaction(function () use ($order, $dto) {
            $order->load(['payments', 'customer', 'warehouse']);

            if ($order->status !== SalesOrder::STATUS_COMPLETED && $order->status !== SalesOrder::STATUS_REFUNDED) {
                throw new RuntimeException('Only completed or already refunded orders can be refunded.');
            }

            $completedPayments = $order->payments->where('status', Payment::STATUS_COMPLETED);
            if ($completedPayments->isEmpty()) {
                throw new RuntimeException('No completed payments found for this order.');
            }

            $totalPaid = (float) $completedPayments->sum('amount');
            $effectivePaid = min($totalPaid, (float) ($order->paid_amount ?? $order->total_amount), (float) $order->total_amount);
            $totalRefunded = (float) $order->refunds->where('status', 'completed')->sum('amount');
            $maxRefundable = max(0, round($effectivePaid - $totalRefunded, 2));

            if ($maxRefundable <= 0) {
                throw new RuntimeException('No refundable amount remaining for this order.');
            }

            $refundAmount = $dto->amount ?? $maxRefundable;
            if ($refundAmount > $maxRefundable + 0.01) {
                throw new RuntimeException(
                    "Refund amount ({$refundAmount}) exceeds maximum refundable amount ({$maxRefundable})."
                );
            }

            $refund = $this->salesRepository->createOrderRefund([
                'tenant_id' => tenant('id'),
                'sales_order_id' => $order->id,
                'amount' => $refundAmount,
                'payment_method' => 'cash',
                'reason' => $dto->reason ?? 'Payment refund',
                'status' => 'completed',
                'processed_by' => auth()->id(),
                'processed_at' => now(),
            ]);

            $newPaidAmount = max(0, round((float) $order->paid_amount - $refundAmount, 2));
            $updateData = ['paid_amount' => $newPaidAmount];

            $order->refresh();
            $order->calculateTotals();
            $order->refresh();

            if ((float) $order->due_amount <= 0 && $newPaidAmount > 0) {
                $updateData['payment_status'] = 'paid';
            } elseif ($newPaidAmount > 0) {
                $updateData['payment_status'] = 'partial';
            } else {
                $updateData['payment_status'] = 'refunded';
                $updateData['status'] = SalesOrder::STATUS_REFUNDED;
            }

            $this->salesRepository->updateOrder($order, $updateData);

            foreach ($completedPayments as $payment) {
                if ($refundAmount <= 0) {
                    break;
                }
                $paymentRefundAmount = min((float) $payment->amount, $refundAmount);
                $this->salesRepository->updatePayment($payment, ['status' => Payment::STATUS_REFUNDED]);
                $refundAmount -= $paymentRefundAmount;
            }

            event(new PaymentRefundedEvent($refund));

            return $refund;
        });
    }

    public function rules(): array
    {
        return [
            'amount' => ['nullable', 'numeric', 'min:0.01'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function htmlResponse($refund = null): RedirectResponse
    {
        /** @var SalesOrderRefund $refund */
        return redirect()
            ->route('sales.show', $refund->sales_order_id)
            ->with('success', 'Payment refunded successfully.');
    }

    public function jsonResponse($refund = null, $status = 200): JsonResponse
    {
        /** @var SalesOrderRefund $refund */
        return response()->json([
            'success' => true,
            'message' => 'Payment refunded successfully.',
            'data' => $refund->load('salesOrder'),
        ], $status);
    }
}
