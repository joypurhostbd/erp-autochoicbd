<?php

declare(strict_types=1);

namespace App\Modules\Sales\Services;

use App\Modules\Crm\Models\Customer;
use Illuminate\Validation\ValidationException;

class SalesOrderPaymentValidationService
{
    /**
     * Error messages for walk-in payment violations.
     */
    public const MSG_WALKIN_PARTIAL_NOT_ALLOWED = 'Due/partial selling is not allowed for Walk-in Customer. Full payment is required, or please select a registered customer.';

    public const MSG_WALKIN_EMI_NOT_ALLOWED = 'EMI / installment plan is not allowed for Walk-in Customer. Please select or register a customer.';

    public const MSG_WALKIN_CREDIT_NOT_ALLOWED = 'Credit payment is not allowed for Walk-in Customer. Full payment is required, or please select a registered customer.';

    /**
     * Validate that Walk-in customers cannot have due sales, credit payments, or installment plans.
     *
     * @param  string|null  $paymentType  ('full', 'partial', 'emi')
     * @param  string|null  $paymentMethod  ('cash', 'bank', 'credit', etc.)
     *
     * @throws ValidationException
     */
    public function validateWalkInPayment(
        int|string|null $customerId,
        float $dueAmount,
        ?string $paymentType = null,
        ?string $paymentMethod = null
    ): void {
        $isWalkIn = Customer::isWalkInCustomerId($customerId ? (int) $customerId : null);

        if (! $isWalkIn) {
            return;
        }

        $type = strtolower(trim((string) $paymentType));
        if ($type === 'partial') {
            throw ValidationException::withMessages([
                'payment_type' => [self::MSG_WALKIN_PARTIAL_NOT_ALLOWED],
            ]);
        }

        if ($type === 'emi') {
            throw ValidationException::withMessages([
                'payment_type' => [self::MSG_WALKIN_EMI_NOT_ALLOWED],
            ]);
        }

        $method = strtolower(trim((string) $paymentMethod));
        if ($method === 'credit' || $method === 'due') {
            throw ValidationException::withMessages([
                'payment_method' => [self::MSG_WALKIN_CREDIT_NOT_ALLOWED],
            ]);
        }

        if (round($dueAmount, 2) > 0.005) {
            $formattedDue = number_format(round($dueAmount, 2), 2);
            throw ValidationException::withMessages([
                'paid_amount' => ["Walk-in Customer cannot have an unpaid or due balance (Due: {$formattedDue}). Full payment is required, or please select a registered customer."],
            ]);
        }
    }
}
