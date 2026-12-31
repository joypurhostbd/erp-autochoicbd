<?php

declare(strict_types=1);

namespace App\Modules\Sales\Actions;

use App\Modules\Crm\Contracts\CrmRepositoryInterface;
use App\Modules\Crm\Services\CustomerService;
use App\Modules\Sales\Contracts\SalesRepositoryInterface;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesReturn;
use App\Modules\Sales\Models\SalesReturnRefund;
use App\Modules\Sales\Models\StoreCreditTransaction;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Contracts\Auth\Authenticatable;

class CascadeReturnExcessCreditAction extends Action
{
    protected ?CustomerService $customerService;

    public function __construct(
        protected SalesRepositoryInterface $salesRepository,
        protected CrmRepositoryInterface $crmRepository,
        ?CustomerService $customerService = null
    ) {
        $this->customerService = $customerService ?? (class_exists(CustomerService::class) ? app(CustomerService::class) : null);
    }

    /**
     * Cascade unconsumed return credit across customer dues (other unpaid sales orders,
     * direct due balance, and store credit wallet).
     *
     * @param  SalesReturn  $salesReturn  The sales return voucher providing credit
     * @param  float  $excessAmount  Remaining unconsumed return credit amount
     * @param  SalesOrder|null  $excludeOrder  Order to exclude from due settlement (e.g. replacement order or original order)
     * @param  Authenticatable|null  $user  User performing the operation
     * @param  bool  $createRefundRecords  Whether to create SalesReturnRefund records for adjust_due and store_credit
     * @return array{
     *     due_reduction: float,
     *     excess_store_credit: float,
     *     orders_settled: array<int, float>,
     *     direct_due_settled: float,
     *     refund_records: array<int, SalesReturnRefund>
     * }
     */
    public function execute(
        SalesReturn $salesReturn,
        float $excessAmount,
        ?SalesOrder $excludeOrder = null,
        ?Authenticatable $user = null,
        bool $createRefundRecords = true
    ): array {
        $excessAmount = round($excessAmount, 2);
        if ($excessAmount <= 0.005 || ! $salesReturn->customer_id) {
            return [
                'due_reduction' => 0.0,
                'excess_store_credit' => 0.0,
                'orders_settled' => [],
                'direct_due_settled' => 0.0,
                'refund_records' => [],
            ];
        }

        $tenantId = tenant('id') ?: $salesReturn->tenant_id;
        $remainingAdjustment = $excessAmount;
        $dueReduction = 0.0;
        $excessCredit = 0.0;
        $ordersSettled = [];
        $directDueSettled = 0.0;
        $refundRecords = [];

        // Tier 1: Cascade against customer's other outstanding unpaid sales orders (FIFO)
        $otherDueOrders = SalesOrder::where('tenant_id', $tenantId)
            ->where('customer_id', $salesReturn->customer_id)
            ->when($excludeOrder, fn ($q) => $q->where('id', '!=', $excludeOrder->id))
            ->when($salesReturn->sales_order_id, fn ($q) => $q->where('id', '!=', $salesReturn->sales_order_id))
            ->whereIn('status', [SalesOrder::STATUS_COMPLETED, SalesOrder::STATUS_PROCESSING, SalesOrder::STATUS_CONFIRMED])
            ->where('payment_status', '!=', 'paid')
            ->where('due_amount', '>', 0)
            ->orderBy('order_date', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        foreach ($otherDueOrders as $otherOrder) {
            if ($remainingAdjustment <= 0.005) {
                break;
            }
            $otherDue = (float) $otherOrder->due_amount;
            if ($otherDue <= 0.005) {
                continue;
            }

            $applyToOther = min($otherDue, $remainingAdjustment);

            $this->salesRepository->createPayment([
                'tenant_id' => $tenantId,
                'sales_order_id' => $otherOrder->id,
                'payment_method' => Payment::METHOD_CREDIT,
                'amount' => $applyToOther,
                'transaction_type' => 'income',
                'status' => Payment::STATUS_COMPLETED,
                'reference_number' => "RET-ADJ-{$salesReturn->return_number}",
                'notes' => "Due adjusted BDT {$applyToOther} from Return #{$salesReturn->return_number} (Order #{$otherOrder->order_number})",
                'paid_at' => now(),
                'created_by' => $user?->id,
            ]);

            $newPaid = round((float) $otherOrder->paid_amount + $applyToOther, 2);
            $otherOrder->paid_amount = $newPaid;
            $otherOrder->recalculateDueAndPaymentStatus();

            if (! $otherOrder->payment_method || $otherOrder->payment_method === 'credit') {
                $otherOrder->update(['payment_method' => $otherOrder->due_amount <= 0 ? Payment::METHOD_CREDIT : 'mixed']);
            }

            $remainingAdjustment = round($remainingAdjustment - $applyToOther, 2);
            $dueReduction += $applyToOther;
            $ordersSettled[$otherOrder->id] = $applyToOther;
        }

        // Tier 2: Cascade against customer direct opening/standing due balance (due_balance)
        if ($remainingAdjustment > 0.005) {
            $customer = $this->crmRepository->findById($salesReturn->customer_id);
            if ($customer && (float) $customer->due_balance > 0) {
                $custDueAdjustment = min((float) $customer->due_balance, $remainingAdjustment);
                $this->crmRepository->adjustCustomerDueWithTransaction(
                    $customer->id,
                    -$custDueAdjustment,
                    "Due adjusted from Return #{$salesReturn->return_number}",
                    $user?->id
                );
                $dueReduction += $custDueAdjustment;
                $directDueSettled = $custDueAdjustment;
                $remainingAdjustment = round($remainingAdjustment - $custDueAdjustment, 2);
            }
        }

        // Tier 3: If remaining return adjustment still exceeds all dues, allocate remainder to customer store credit wallet
        if ($remainingAdjustment > 0.005) {
            $customer = $this->crmRepository->findById($salesReturn->customer_id);
            if ($customer) {
                $customer->increment('store_credit_balance', $remainingAdjustment);
                $this->crmRepository->recordStoreCredit([
                    'tenant_id' => $tenantId,
                    'customer_id' => $customer->id,
                    'type' => StoreCreditTransaction::TYPE_CREDIT,
                    'amount' => $remainingAdjustment,
                    'balance_after' => $customer->store_credit_balance,
                    'reference_type' => SalesReturn::class,
                    'reference_id' => $salesReturn->id,
                    'notes' => "Excess return credit over outstanding invoice due for Return #{$salesReturn->return_number}",
                    'created_by' => $user?->id,
                ]);
                $excessCredit = $remainingAdjustment;
                $remainingAdjustment = 0.0;
            }
        }

        // Sync customer financial aggregates
        $customer = $this->crmRepository->findById($salesReturn->customer_id);
        if ($customer && $this->customerService) {
            $this->customerService->syncCustomerTotals($customer);
        }

        // Optionally create SalesReturnRefund records for the cascaded portions
        if ($createRefundRecords) {
            if ($dueReduction > 0) {
                $refAdj = $this->salesRepository->createReturnRefund([
                    'tenant_id' => (string) $tenantId,
                    'sales_return_id' => $salesReturn->id,
                    'payment_method' => SalesReturnRefund::METHOD_ADJUST_DUE,
                    'amount' => $dueReduction,
                    'reference_no' => $salesReturn->return_number,
                    'status' => SalesReturnRefund::STATUS_COMPLETED,
                    'processed_by' => $user?->id,
                    'processed_at' => now(),
                ]);
                $refundRecords[] = $refAdj;
            }

            if ($excessCredit > 0) {
                $refCredit = $this->salesRepository->createReturnRefund([
                    'tenant_id' => (string) $tenantId,
                    'sales_return_id' => $salesReturn->id,
                    'payment_method' => SalesReturnRefund::METHOD_STORE_CREDIT,
                    'amount' => $excessCredit,
                    'reference_no' => $salesReturn->return_number,
                    'status' => SalesReturnRefund::STATUS_COMPLETED,
                    'processed_by' => $user?->id,
                    'processed_at' => now(),
                ]);
                $refundRecords[] = $refCredit;
            }
        }

        return [
            'due_reduction' => $dueReduction,
            'excess_store_credit' => $excessCredit,
            'orders_settled' => $ordersSettled,
            'direct_due_settled' => $directDueSettled,
            'refund_records' => $refundRecords,
        ];
    }
}
