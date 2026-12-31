<?php

declare(strict_types=1);

namespace App\Modules\Sales\Actions;

use App\Modules\Crm\Contracts\CrmRepositoryInterface;
use App\Modules\Crm\Services\CustomerService;
use App\Modules\Sales\Contracts\SalesRepositoryInterface;
use App\Modules\Sales\Dtos\ProcessSalesPaymentDto;
use App\Modules\Sales\Events\PaymentReceivedEvent;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\StoreCreditTransaction;
use App\Modules\Sales\Services\SalesAccountingService;
use App\Modules\Sales\Services\SettlementService;
use App\Modules\Settings\Models\Setting;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;
use RuntimeException;

class ProcessSalesPaymentAction extends Action
{
    protected ?array $allocationSummary = null;

    public function __construct(
        protected SalesRepositoryInterface $salesRepository,
        protected CrmRepositoryInterface $crmRepository,
    ) {}

    public function run(SalesOrder $order, ProcessSalesPaymentDto $dto): Payment
    {
        return $this->transaction(function () use ($order, $dto) {
            $order = $this->salesRepository->lockOrderForPayment($order->id);

            $payableStatuses = [
                SalesOrder::STATUS_PENDING,
                SalesOrder::STATUS_CONFIRMED,
                SalesOrder::STATUS_PROCESSING,
                SalesOrder::STATUS_COMPLETED,
            ];

            if (! in_array($order->status, $payableStatuses, true)) {
                throw new RuntimeException("Cannot make payment for an order with status: {$order->status}.");
            }

            $order->calculateTotals();
            $order->refresh();

            if ($order->due_amount <= 0) {
                throw new RuntimeException('Order is already fully paid.');
            }

            // Determine maximum payable receivable for this customer (or order if guest)
            $customer = $order->customer_id ? $this->crmRepository->findById($order->customer_id) : null;
            $customerTotalReceivable = (float) $order->due_amount;
            if ($customer) {
                $wallet = app(CustomerService::class)->getCustomerWalletSummary($customer);
                $customerTotalReceivable = max((float) $order->due_amount, (float) ($wallet['total_due'] ?? $order->due_amount));
            }

            if ($dto->amount > ($customerTotalReceivable + 0.005)) {
                $currency = Setting::getValue('currency', 'BDT');
                throw new RuntimeException(
                    'Payment amount cannot exceed total receivable: '.number_format($customerTotalReceivable, 2)." {$currency}"
                );
            }

            $settlementAdjustment = max(0.0, (float) $dto->settlement_adjustment);

            // The settlement adjustment (write-off) plus cash cannot exceed total customer receivable.
            if ($settlementAdjustment > 0 && ($dto->amount + $settlementAdjustment) > $customerTotalReceivable + 0.005) {
                $currency = Setting::getValue('currency', 'BDT');
                throw new RuntimeException(
                    'Payment amount + settlement adjustment cannot exceed customer total receivable: '.number_format($customerTotalReceivable, 2)." {$currency}"
                );
            }

            $paymentMethod = $dto->payment_method;
            $paymentBankId = $dto->payment_bank_id;

            if ($paymentMethod === Payment::METHOD_STORE_CREDIT) {
                $this->processStoreCreditPayment($order, $dto->amount);
            }

            if (preg_match('/^bank_(\d+)$/', $paymentMethod, $m)) {
                $paymentMethod = Payment::METHOD_BANK;
                $paymentBankId = (int) $m[1];
            }

            $allowedMethods = [
                Payment::METHOD_CASH,
                Payment::METHOD_CARD,
                Payment::METHOD_BKASH,
                Payment::METHOD_NAGAD,
                Payment::METHOD_ROCKET,
                Payment::METHOD_SSLCOMMERZ,
                Payment::METHOD_CREDIT,
                Payment::METHOD_STORE_CREDIT,
                Payment::METHOD_BANK,
                'mixed',
            ];

            if (! in_array($paymentMethod, $allowedMethods, true)) {
                throw new RuntimeException("Invalid payment method: {$dto->payment_method}");
            }

            $normalizedTenders = [];
            if ($paymentMethod === 'mixed') {
                $normalizedTenders = $this->normalizeTenders($dto->payments, (float) $dto->amount, $order);
            }

            // Step 1: 1st Priority — Settle Current Order (#{$order->id})
            $orderDue = (float) $order->due_amount;
            $thisOrderPaymentAmount = min($dto->amount, $orderDue);
            $remainingExcess = max(0.0, round($dto->amount - $thisOrderPaymentAmount, 2));

            // Determine waterfall settlement: prioritize this order if cash was insufficient to clear it
            $thisOrderSettlement = 0.0;
            $remainingSettlement = $settlementAdjustment;
            if ($remainingSettlement > 0.005 && $thisOrderPaymentAmount < $orderDue - 0.005) {
                $thisOrderSettlement = min($remainingSettlement, round($orderDue - $thisOrderPaymentAmount, 2));
                $remainingSettlement = max(0.0, round($remainingSettlement - $thisOrderSettlement, 2));
            }

            $payment = null;
            $orderPayments = [];

            if ($paymentMethod === 'mixed') {
                $allocatedToThisOrder = 0.0;
                $settlementRemainingForOrder = $thisOrderSettlement;

                foreach ($normalizedTenders as &$tender) {
                    if ($allocatedToThisOrder >= $thisOrderPaymentAmount - 0.005) {
                        break;
                    }
                    $needed = round($thisOrderPaymentAmount - $allocatedToThisOrder, 2);
                    $slice = min($tender['remaining'], $needed);
                    if ($slice <= 0.005) {
                        continue;
                    }

                    $tender['remaining'] = max(0.0, round($tender['remaining'] - $slice, 2));
                    $allocatedToThisOrder = round($allocatedToThisOrder + $slice, 2);

                    $settlementForThis = 0.0;
                    if ($settlementRemainingForOrder > 0.005) {
                        $settlementForThis = $settlementRemainingForOrder;
                        $settlementRemainingForOrder = 0.0;
                    }

                    $createdP = $this->salesRepository->createPayment([
                        'tenant_id' => tenant('id'),
                        'sales_order_id' => $order->id,
                        'bank_id' => $tender['bank_id'],
                        'payment_method' => $tender['method'],
                        'amount' => $slice,
                        'settlement_adjustment' => $settlementForThis,
                        'settlement_type' => $settlementForThis > 0
                            ? Payment::SETTLEMENT_TYPE_UNDER_PAID
                            : null,
                        'status' => Payment::STATUS_COMPLETED,
                        'reference_number' => $tender['reference'] ?: $dto->reference_number,
                        'notes' => $dto->notes,
                        'paid_at' => now(),
                        'processed_by' => auth()->id(),
                    ]);

                    if ($settlementForThis > 0 && $order->customer_id) {
                        app(SettlementService::class)
                            ->recordUnderPayment($order->customer_id, $createdP, $settlementForThis);
                    }

                    $orderPayments[] = $createdP;
                    event(new PaymentReceivedEvent($createdP));
                }
                unset($tender);

                $payment = $orderPayments[0] ?? null;
            } else {
                $payment = $this->salesRepository->createPayment([
                    'tenant_id' => tenant('id'),
                    'sales_order_id' => $order->id,
                    'bank_id' => $paymentBankId,
                    'payment_method' => $paymentMethod,
                    'amount' => $thisOrderPaymentAmount,
                    'settlement_adjustment' => $thisOrderSettlement,
                    'settlement_type' => $thisOrderSettlement > 0
                        ? Payment::SETTLEMENT_TYPE_UNDER_PAID
                        : null,
                    'status' => Payment::STATUS_COMPLETED,
                    'reference_number' => $dto->reference_number,
                    'notes' => $dto->notes,
                    'paid_at' => now(),
                    'processed_by' => auth()->id(),
                ]);

                // Record settlement adjustment in the customer adjustment pool + audit trail.
                if ($thisOrderSettlement > 0 && $order->customer_id) {
                    app(SettlementService::class)
                        ->recordUnderPayment($order->customer_id, $payment, $thisOrderSettlement);
                }

                event(new PaymentReceivedEvent($payment));
            }

            $newPaidAmount = (float) $order->paid_amount + $thisOrderPaymentAmount;
            $this->salesRepository->updateOrder($order, [
                'paid_amount' => $newPaidAmount,
            ]);

            $order->refresh();
            $order->calculateTotals();
            $order->refresh();

            if (! $order->payment_method || $order->payment_method === 'credit') {
                if ($order->due_amount <= 0) {
                    $this->salesRepository->updateOrder($order, ['payment_method' => $paymentMethod]);
                } else {
                    $this->salesRepository->updateOrder($order, ['payment_method' => 'mixed']);
                }
            } elseif ($order->due_amount > 0) {
                $this->salesRepository->updateOrder($order, ['payment_method' => 'mixed']);
            }

            if ($order->due_amount <= 0) {
                if ($order->payment_status !== 'paid') {
                    $this->salesRepository->updateOrder($order, ['payment_status' => 'paid']);
                }
            } elseif ($order->paid_amount > 0) {
                if ($order->payment_status !== 'partial') {
                    $this->salesRepository->updateOrder($order, ['payment_status' => 'partial']);
                }
            } else {
                if ($order->payment_status !== 'pending') {
                    $this->salesRepository->updateOrder($order, ['payment_status' => 'pending']);
                }
            }

            if (! $order->ledger_posted_at && (float) $order->paid_amount > 0) {
                try {
                    $order->postToLedger();
                } catch (\Exception $e) {
                    \Log::error('Failed to post sales order to ledger after payment', [
                        'sales_order_id' => $order->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            // Step 2: FIFO Auto-allocation of excess funds to other unpaid sales orders
            $allocatedOtherOrders = [];
            $totalOtherAllocated = 0.0;

            if ($remainingExcess > 0.005 && $order->customer_id) {
                $otherOrders = SalesOrder::where('customer_id', $order->customer_id)
                    ->where('id', '!=', $order->id)
                    ->whereIn('status', [SalesOrder::STATUS_COMPLETED, SalesOrder::STATUS_PROCESSING, SalesOrder::STATUS_CONFIRMED])
                    ->where('payment_status', '!=', 'paid')
                    ->where('due_amount', '>', 0)
                    ->orderBy('order_date', 'asc')
                    ->orderBy('id', 'asc')
                    ->lockForUpdate()
                    ->get();

                foreach ($otherOrders as $otherOrder) {
                    if ($remainingExcess <= 0.005) {
                        break;
                    }

                    $otherDue = (float) $otherOrder->due_amount;
                    if ($otherDue <= 0.005) {
                        continue;
                    }

                    $allocAmount = min($remainingExcess, $otherDue);
                    $otherPaymentRef = $dto->reference_number ?: ('FIFO-'.($order->order_number ?: $order->id).'-'.$otherOrder->id);

                    if ($paymentMethod === 'mixed') {
                        $allocatedToThisOther = 0.0;
                        foreach ($normalizedTenders as &$tender) {
                            if ($allocatedToThisOther >= $allocAmount - 0.005) {
                                break;
                            }
                            $neededSlice = round($allocAmount - $allocatedToThisOther, 2);
                            $slice = min($tender['remaining'], $neededSlice);
                            if ($slice <= 0.005) {
                                continue;
                            }

                            $tender['remaining'] = max(0.0, round($tender['remaining'] - $slice, 2));
                            $allocatedToThisOther = round($allocatedToThisOther + $slice, 2);

                            $otherPayment = $this->salesRepository->createPayment([
                                'tenant_id' => tenant('id'),
                                'sales_order_id' => $otherOrder->id,
                                'bank_id' => $tender['bank_id'],
                                'payment_method' => $tender['method'],
                                'amount' => $slice,
                                'settlement_adjustment' => 0.00,
                                'settlement_type' => null,
                                'status' => Payment::STATUS_COMPLETED,
                                'reference_number' => $tender['reference'] ?: $otherPaymentRef,
                                'notes' => 'Excess payment from Order #'.($order->order_number ?: $order->id).' (FIFO Auto-allocated)'.($dto->notes ? ' - '.$dto->notes : ''),
                                'paid_at' => now(),
                                'processed_by' => auth()->id(),
                            ]);
                            event(new PaymentReceivedEvent($otherPayment));
                        }
                        unset($tender);
                    } else {
                        $otherPayment = $this->salesRepository->createPayment([
                            'tenant_id' => tenant('id'),
                            'sales_order_id' => $otherOrder->id,
                            'bank_id' => $paymentBankId,
                            'payment_method' => $paymentMethod,
                            'amount' => $allocAmount,
                            'settlement_adjustment' => 0.00,
                            'settlement_type' => null,
                            'status' => Payment::STATUS_COMPLETED,
                            'reference_number' => $otherPaymentRef,
                            'notes' => 'Excess payment from Order #'.($order->order_number ?: $order->id).' (FIFO Auto-allocated)'.($dto->notes ? ' - '.$dto->notes : ''),
                            'paid_at' => now(),
                            'processed_by' => auth()->id(),
                        ]);
                        event(new PaymentReceivedEvent($otherPayment));
                    }

                    $newOtherPaid = round((float) $otherOrder->paid_amount + $allocAmount, 2);
                    $newOtherDue = max(0.0, round((float) $otherOrder->due_amount - $allocAmount, 2));

                    // If other order has remaining due and there is remaining settlement, allocate to this other order
                    $otherOrderSettlement = 0.0;
                    if ($remainingSettlement > 0.005 && $newOtherDue > 0.005) {
                        $otherOrderSettlement = min($remainingSettlement, $newOtherDue);
                        $remainingSettlement = max(0.0, round($remainingSettlement - $otherOrderSettlement, 2));
                    }

                    if ($otherOrderSettlement > 0.005) {
                        $settlePaymentRecord = $this->salesRepository->createPayment([
                            'tenant_id' => tenant('id'),
                            'sales_order_id' => $otherOrder->id,
                            'payment_method' => Payment::METHOD_CREDIT,
                            'amount' => 0.00,
                            'settlement_adjustment' => $otherOrderSettlement,
                            'settlement_type' => Payment::SETTLEMENT_TYPE_UNDER_PAID,
                            'status' => Payment::STATUS_COMPLETED,
                            'notes' => 'Settlement adjustment for Order #'.($otherOrder->order_number ?: $otherOrder->id),
                            'paid_at' => now(),
                            'processed_by' => auth()->id(),
                        ]);
                        if ($order->customer_id) {
                            app(SettlementService::class)
                                ->recordUnderPayment($order->customer_id, $settlePaymentRecord, $otherOrderSettlement);
                        }
                    }

                    $otherOrder->update([
                        'paid_amount' => $newOtherPaid,
                    ]);
                    $otherOrder->recalculateDueAndPaymentStatus();
                    $otherOrder->refresh();
                    $newOtherDue = (float) $otherOrder->due_amount;
                    $newOtherStatus = $otherOrder->payment_status;

                    if (! $otherOrder->payment_method || $otherOrder->payment_method === 'credit') {
                        $otherOrder->update(['payment_method' => $newOtherDue <= 0 ? $paymentMethod : 'mixed']);
                    }

                    $allocatedOtherOrders[] = [
                        'order_id' => $otherOrder->id,
                        'order_number' => $otherOrder->order_number ?? ('#'.$otherOrder->id),
                        'amount' => $allocAmount,
                        'settlement_adjustment' => $otherOrderSettlement,
                        'status' => $newOtherStatus,
                    ];

                    $totalOtherAllocated = round($totalOtherAllocated + $allocAmount, 2);
                    $remainingExcess = max(0.0, round($remainingExcess - $allocAmount, 2));

                    if (! $otherOrder->ledger_posted_at && (float) $otherOrder->paid_amount > 0) {
                        try {
                            $otherOrder->postToLedger();
                        } catch (\Exception $e) {
                            \Log::error('Failed to post other order to ledger after payment', [
                                'sales_order_id' => $otherOrder->id,
                                'error' => $e->getMessage(),
                            ]);
                        }
                    }
                }
            }

            // Step 3: Settle customer opening due if excess funds or settlement still remain
            $allocOpeningDue = 0.0;
            $openingSettlement = 0.0;
            if (($remainingExcess > 0.005 || $remainingSettlement > 0.005) && $customer) {
                $currentOpeningDue = (float) ($customer->due_balance ?? 0.0);
                if ($currentOpeningDue > 0.005) {
                    $allocOpeningDue = min($remainingExcess, $currentOpeningDue);
                    $remainingOpeningAfterCash = max(0.0, round($currentOpeningDue - $allocOpeningDue, 2));

                    if ($remainingSettlement > 0.005 && $remainingOpeningAfterCash > 0.005) {
                        $openingSettlement = min($remainingSettlement, $remainingOpeningAfterCash);
                        $remainingSettlement = max(0.0, round($remainingSettlement - $openingSettlement, 2));
                    }

                    $newDueBalance = max(0.0, round($currentOpeningDue - $allocOpeningDue - $openingSettlement, 2));

                    $this->crmRepository->update($customer, [
                        'due_balance' => $newDueBalance,
                    ]);

                    if ($allocOpeningDue > 0.005) {
                        if ($paymentMethod === 'mixed') {
                            $allocatedToOpening = 0.0;
                            foreach ($normalizedTenders as &$tender) {
                                if ($allocatedToOpening >= $allocOpeningDue - 0.005) {
                                    break;
                                }
                                $neededSlice = round($allocOpeningDue - $allocatedToOpening, 2);
                                $slice = min($tender['remaining'], $neededSlice);
                                if ($slice <= 0.005) {
                                    continue;
                                }

                                $tender['remaining'] = max(0.0, round($tender['remaining'] - $slice, 2));
                                $allocatedToOpening = round($allocatedToOpening + $slice, 2);

                                $this->crmRepository->createDueTransaction([
                                    'tenant_id' => tenant('id'),
                                    'customer_id' => $customer->id,
                                    'amount' => $slice,
                                    'type' => 'payment',
                                    'payment_method' => $tender['method'],
                                    'payment_bank_id' => $tender['bank_id'],
                                    'note' => 'Excess payment from Order #'.($order->order_number ?: $order->id).' applied to Opening Due'.($dto->notes ? ' - '.$dto->notes : ''),
                                    'created_by' => auth()->id(),
                                ]);
                            }
                            unset($tender);
                        } else {
                            $this->crmRepository->createDueTransaction([
                                'tenant_id' => tenant('id'),
                                'customer_id' => $customer->id,
                                'amount' => $allocOpeningDue,
                                'type' => 'payment',
                                'payment_method' => $paymentMethod,
                                'payment_bank_id' => $paymentBankId,
                                'note' => 'Excess payment from Order #'.($order->order_number ?: $order->id).' applied to Opening Due'.($dto->notes ? ' - '.$dto->notes : ''),
                                'created_by' => auth()->id(),
                            ]);
                        }
                    }

                    if ($openingSettlement > 0.005) {
                        $this->crmRepository->createDueTransaction([
                            'tenant_id' => tenant('id'),
                            'customer_id' => $customer->id,
                            'amount' => $openingSettlement,
                            'type' => 'payment',
                            'payment_method' => 'credit',
                            'note' => 'Opening Due Settlement Adjustment (Write-off) via Order #'.($order->order_number ?: $order->id),
                            'created_by' => auth()->id(),
                        ]);
                    }

                    $remainingExcess = max(0.0, round($remainingExcess - $allocOpeningDue, 2));
                }
            }

            // Post payment to General Ledger so Cash/Bank and Accounts Receivable stay balanced
            if ($customer && class_exists(SalesAccountingService::class)) {
                try {
                    $amountToPost = $order->ledger_posted_at
                        ? (float) $dto->amount
                        : round($totalOtherAllocated + $allocOpeningDue, 2);

                    if ($amountToPost > 0.005 || $settlementAdjustment > 0.005) {
                        $note = "Payment collected via Order #{$order->order_number}";
                        if (! empty($allocatedOtherOrders)) {
                            $orderNumbers = array_column($allocatedOtherOrders, 'order_number');
                            $note .= ' & FIFO settled '.implode(', ', $orderNumbers);
                        }
                        if ($allocOpeningDue > 0) {
                            $note .= ' (৳ '.number_format($allocOpeningDue, 2).' applied to Opening Due)';
                        }
                        if ($settlementAdjustment > 0) {
                            $note .= ' [৳ '.number_format($settlementAdjustment, 2).' Payment Difference Settle]';
                        }
                        app(SalesAccountingService::class)->postCustomerDuePayment(
                            $customer,
                            $amountToPost,
                            $paymentMethod,
                            $paymentBankId ? (int) $paymentBankId : null,
                            $note,
                            $settlementAdjustment,
                            $paymentMethod === 'mixed' ? $normalizedTenders : []
                        );
                    }
                } catch (\Throwable $e) {
                    \Log::warning('ProcessSalesPaymentAction ledger posting failed: '.$e->getMessage());
                }
            }

            $this->allocationSummary = [
                'total_paid' => (float) $dto->amount,
                'this_order_paid' => $thisOrderPaymentAmount,
                'other_orders_paid' => $totalOtherAllocated,
                'settled_orders' => $allocatedOtherOrders,
                'opening_due_paid' => $allocOpeningDue,
            ];

            if ($totalOtherAllocated > 0.005 || $allocOpeningDue > 0.005) {
                $noteParts = [];
                if ($dto->notes) {
                    $noteParts[] = $dto->notes;
                }
                $noteParts[] = 'Total Collected at Invoice: ৳ '.number_format((float) $dto->amount, 2).' (This Order: ৳ '.number_format($thisOrderPaymentAmount, 2).', Excess Allocated: ৳ '.number_format($totalOtherAllocated + $allocOpeningDue, 2).')';
                $payment->update([
                    'notes' => implode(' | ', $noteParts),
                ]);
            }

            return $payment;
        });
    }

    protected function processStoreCreditPayment(SalesOrder $order, float $amount): void
    {
        if (! $order->customer_id) {
            throw new RuntimeException('Store credit payment requires a customer. This order has no customer assigned.');
        }

        $customer = $this->crmRepository->findById($order->customer_id);
        if (! $customer) {
            throw new RuntimeException('Customer not found.');
        }

        if ($customer->store_credit_balance < $amount) {
            $currency = Setting::getValue('currency', 'BDT');
            throw new RuntimeException(
                'Insufficient store credit. Available: '.number_format($customer->store_credit_balance, 2)." {$currency}"
            );
        }

        $customer->deductStoreCredit(
            $amount,
            StoreCreditTransaction::TYPE_DEBIT,
            SalesOrder::class,
            $order->id,
            "Payment for Order: {$order->order_number} (Store Credit Payment)"
        );
    }

    /**
     * Normalize and validate split payment tenders for mixed payments.
     */
    protected function normalizeTenders(array $payments, float $totalAmount, SalesOrder $order): array
    {
        $normalized = [];
        $accumulated = 0.0;

        foreach ($payments as $p) {
            $amt = round((float) ($p['amount'] ?? 0), 2);
            if ($amt <= 0.005) {
                continue;
            }

            $rawMethod = (string) ($p['method'] ?? 'cash');
            $bankId = isset($p['bank_id']) ? (int) $p['bank_id'] : null;

            if (preg_match('/^bank_(\d+)$/', $rawMethod, $m)) {
                $rawMethod = Payment::METHOD_BANK;
                $bankId = (int) $m[1];
            }

            if ($rawMethod === 'mixed') {
                throw new RuntimeException('A split payment tender cannot be mixed.');
            }

            $validMethods = [
                Payment::METHOD_CASH,
                Payment::METHOD_CARD,
                Payment::METHOD_BKASH,
                Payment::METHOD_NAGAD,
                Payment::METHOD_ROCKET,
                Payment::METHOD_SSLCOMMERZ,
                Payment::METHOD_CREDIT,
                Payment::METHOD_STORE_CREDIT,
                Payment::METHOD_BANK,
            ];

            if (! in_array($rawMethod, $validMethods, true)) {
                throw new RuntimeException("Invalid payment method in split payment: {$rawMethod}");
            }

            if ($rawMethod === Payment::METHOD_STORE_CREDIT) {
                $this->processStoreCreditPayment($order, $amt);
            }

            $normalized[] = [
                'method' => $rawMethod,
                'bank_id' => $bankId,
                'amount' => $amt,
                'remaining' => $amt,
                'reference' => isset($p['reference']) ? trim((string) $p['reference']) : null,
            ];
            $accumulated = round($accumulated + $amt, 2);
        }

        if (empty($normalized)) {
            throw new RuntimeException('Please enter at least one payment method amount greater than 0.');
        }

        if (abs($accumulated - $totalAmount) > 0.01) {
            throw new RuntimeException('The sum of split payments ('.number_format($accumulated, 2).') does not match the total payment amount ('.number_format($totalAmount, 2).').');
        }

        return $normalized;
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'string', 'max:50'],
            'payment_bank_id' => ['nullable', 'exists:banks,id'],
            'reference_number' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'settlement_adjustment' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'payments' => ['nullable', 'array'],
            'payments.*.method' => ['required_with:payments', 'string'],
            'payments.*.amount' => ['required_with:payments', 'numeric', 'min:0.01'],
            'payments.*.bank_id' => ['nullable', 'integer'],
            'payments.*.reference' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function htmlResponse($payment = null): RedirectResponse
    {
        /** @var Payment $payment */
        return redirect()
            ->route('sales.show', $payment->sales_order_id)
            ->with('success', 'Payment recorded successfully.');
    }

    public function jsonResponse($payment = null, $status = 201): JsonResponse
    {
        /** @var Payment $payment */
        $alloc = $this->allocationSummary;
        $currency = Setting::getValue('currency', 'BDT');
        $msg = 'Payment recorded successfully.';

        if ($alloc) {
            $parts = [];
            $parts[] = '৳ '.number_format((float) $alloc['this_order_paid'], 2).' applied to this order';
            if (! empty($alloc['other_orders_paid']) && $alloc['other_orders_paid'] > 0) {
                $count = count($alloc['settled_orders'] ?? []);
                $parts[] = '৳ '.number_format((float) $alloc['other_orders_paid'], 2)." auto-allocated to {$count} past order(s) via FIFO";
            }
            if (! empty($alloc['opening_due_paid']) && $alloc['opening_due_paid'] > 0) {
                $parts[] = '৳ '.number_format((float) $alloc['opening_due_paid'], 2).' applied to customer opening due';
            }
            $msg = 'Payment recorded: '.implode(', ', $parts).'.';
        }

        return response()->json([
            'success' => true,
            'message' => $msg,
            'data' => [
                'payment' => $payment->load(['salesOrder.customer', 'salesOrder.warehouse']),
                'payment_status' => $payment->salesOrder->payment_status,
                'due_amount' => $payment->salesOrder->due_amount,
                'paid_amount' => $payment->salesOrder->paid_amount,
                'receipt_url' => Route::has('payments.receipt') ? route('payments.receipt', $payment->id) : null,
                'order_receipt_url' => Route::has('sales-orders.receipt') ? route('sales-orders.receipt', $payment->sales_order_id) : null,
                'allocation' => $alloc,
            ],
        ], $status);
    }
}
