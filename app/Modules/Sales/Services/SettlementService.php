<?php

declare(strict_types=1);

namespace App\Modules\Sales\Services;

use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Models\CustomerAdjustmentPool;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\PaymentDifference;

/**
 * Handles the bookkeeping for "Payment Difference" settlements.
 *
 * When a customer pays LESS than the total due, the shortfall is recorded as a
 * Payment Difference (NOT a discount, NOT a bad-debt write-off). This service
 * maintains the customer-level adjustment pool and the audit trail so a later
 * return can consume the difference before issuing a cash refund.
 */
class SettlementService
{
    /**
     * Record an under-payment on a payment, creating/updating the customer's
     * adjustment pool and the payment-difference audit record.
     */
    public function recordUnderPayment(int|string $customerId, Payment $payment, float $adjustmentAmount): CustomerAdjustmentPool
    {
        $adjustmentAmount = max(0.0, round((float) $adjustmentAmount, 2));

        if ($adjustmentAmount <= 0) {
            throw new \InvalidArgumentException('Settlement adjustment must be greater than zero.');
        }

        $tenantId = function_exists('tenant') && tenant('id') ? tenant('id') : ($payment->tenant_id ?? null);

        $pool = CustomerAdjustmentPool::firstOrCreate(
            ['tenant_id' => $tenantId, 'customer_id' => $customerId],
            [
                'total_amount' => 0.00,
                'consumed_amount' => 0.00,
                'available_amount' => 0.00,
                'status' => CustomerAdjustmentPool::STATUS_ACTIVE,
            ]
        );

        $pool->increment('total_amount', $adjustmentAmount);
        $pool->increment('available_amount', $adjustmentAmount);

        // Reactivate if it was previously fully consumed.
        if ($pool->fresh()->status !== CustomerAdjustmentPool::STATUS_ACTIVE) {
            $pool->update(['status' => CustomerAdjustmentPool::STATUS_ACTIVE]);
        }

        PaymentDifference::create([
            'tenant_id' => $tenantId,
            'payment_id' => $payment->id,
            'customer_id' => $customerId,
            'amount' => $adjustmentAmount,
            'type' => PaymentDifference::TYPE_UNDER_PAID,
            'invoice_id' => $payment->sales_order_id,
            'status' => PaymentDifference::STATUS_PENDING,
        ]);

        $payment->update([
            'settlement_adjustment' => $adjustmentAmount,
            'settlement_type' => Payment::SETTLEMENT_TYPE_UNDER_PAID,
            'customer_adjustment_id' => $pool->id,
        ]);

        return $pool->fresh();
    }

    /**
     * Consume an amount from the customer's active adjustment pool.
     *
     * Used when a customer has returned goods and has previous under-payment differences.
     * The refund payout is reduced by the consumed adjustment amount.
     *
     * @return array{consumed: float, remaining_pool: float, pool: ?CustomerAdjustmentPool}
     */
    public function consumeAdjustment(int|string $customerId, float $amountToConsume, ?int $salesReturnId = null): array
    {
        $amountToConsume = max(0.0, round((float) $amountToConsume, 2));
        if ($amountToConsume <= 0) {
            return ['consumed' => 0.0, 'remaining_pool' => 0.0, 'pool' => null];
        }

        $customer = Customer::find($customerId);
        $tenantId = function_exists('tenant') && tenant('id') ? tenant('id') : ($customer->tenant_id ?? null);

        $poolQuery = CustomerAdjustmentPool::where('customer_id', $customerId)
            ->where('status', CustomerAdjustmentPool::STATUS_ACTIVE)
            ->where('available_amount', '>', 0);

        if ($tenantId) {
            $poolQuery->where('tenant_id', $tenantId);
        }

        $pool = $poolQuery->first();

        if (! $pool || (float) $pool->available_amount <= 0) {
            return ['consumed' => 0.0, 'remaining_pool' => 0.0, 'pool' => null];
        }

        $actualConsumed = min($amountToConsume, (float) $pool->available_amount);
        $newConsumed = round((float) $pool->consumed_amount + $actualConsumed, 2);
        $newAvailable = max(0.0, round((float) $pool->available_amount - $actualConsumed, 2));
        $newStatus = ($newAvailable <= 0) ? CustomerAdjustmentPool::STATUS_CONSUMED : CustomerAdjustmentPool::STATUS_ACTIVE;

        $pool->update([
            'consumed_amount' => $newConsumed,
            'available_amount' => $newAvailable,
            'status' => $newStatus,
        ]);

        // Update pending payment difference audit records FIFO-wise
        $remainingToAllocate = $actualConsumed;
        $diffQuery = PaymentDifference::where('customer_id', $customerId)
            ->where('status', PaymentDifference::STATUS_PENDING)
            ->orderBy('id', 'asc');

        if ($tenantId) {
            $diffQuery->where('tenant_id', $tenantId);
        }

        $differences = $diffQuery->get();

        foreach ($differences as $diff) {
            if ($remainingToAllocate <= 0) {
                break;
            }
            $diffUnconsumed = max(0.0, round((float) $diff->amount - (float) $diff->consumed_amount, 2));
            if ($diffUnconsumed <= 0) {
                continue;
            }
            $allocate = min($remainingToAllocate, $diffUnconsumed);
            $newDiffConsumed = round((float) $diff->consumed_amount + $allocate, 2);
            $isFullyConsumed = ($newDiffConsumed >= (float) $diff->amount);

            $diff->update([
                'consumed_amount' => $newDiffConsumed,
                'status' => $isFullyConsumed ? PaymentDifference::STATUS_CONSUMED : PaymentDifference::STATUS_PENDING,
            ]);

            $remainingToAllocate = max(0.0, round($remainingToAllocate - $allocate, 2));
        }

        return [
            'consumed' => $actualConsumed,
            'remaining_pool' => $newAvailable,
            'pool' => $pool->fresh(),
        ];
    }
}
