<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Actions;

use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\Banking\Contracts\BankingRepositoryInterface;
use App\Modules\Purchase\Contracts\PurchaseRepositoryInterface;
use App\Modules\Purchase\Dtos\RecordPurchasePaymentDto;
use App\Modules\Purchase\Events\PurchasePaymentRecordedEvent;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Models\PurchaseOrderPayment;
use App\Modules\Purchase\Services\PurchaseAccountingService;
use App\Modules\Settings\Models\Setting;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use RuntimeException;

class RecordPurchasePaymentAction extends Action
{
    public function __construct(
        protected PurchaseRepositoryInterface $purchaseRepository,
        protected BankingRepositoryInterface $bankingRepository,
    ) {}

    public function run(PurchaseOrder $order, RecordPurchasePaymentDto $dto): PurchaseOrderPayment
    {
        return $this->transaction(function () use ($order, $dto) {
            if ($dto->amount <= 0) {
                throw new RuntimeException('Payment amount must be positive.');
            }

            if (! in_array($order->status, [PurchaseOrder::STATUS_RECEIVED, PurchaseOrder::STATUS_PARTIALLY_RECEIVED], true)) {
                throw new RuntimeException('Can only make payment for received or partially received purchase orders.');
            }

            $order->calculateTotals();
            $order->refresh();

            $remainingDue = (float) $order->total_amount - (float) $order->paid_amount;
            if ($dto->amount > $remainingDue + 0.01) {
                $currency = Setting::getValue('currency', 'BDT');
                throw new RuntimeException(
                    "Payment amount ({$dto->amount}) exceeds remaining due ({$remainingDue}) {$currency}."
                );
            }

            $method = $dto->payment_method;
            $bankId = $dto->getBankId();

            if ($method !== 'cash' && $bankId === null) {
                throw new RuntimeException('Please select a bank account for this payment method.');
            }

            if ($method === 'cash') {
                $currency = Setting::getValue('currency', 'BDT');
                $cashBalance = 0.0;
                if (interface_exists(AccountingRepositoryInterface::class)) {
                    try {
                        $walletKpi = app(AccountingRepositoryInterface::class)->getWalletKpiData();
                        $cashBalance = (float) ($walletKpi['total_cash_balance'] ?? 0);
                    } catch (\Throwable $e) {
                        $mainCash = LedgerAccount::getPrimaryCashAccount();
                        $cashBalance = $mainCash ? (float) $mainCash->current_balance : 0.0;
                    }
                }

                if ($cashBalance < $dto->amount) {
                    throw new RuntimeException(
                        'Insufficient cash balance in Store Cash on Hand. Available: '.number_format($cashBalance, 2)." {$currency}. Required: ".number_format($dto->amount, 2)." {$currency}."
                    );
                }
            } elseif ($bankId !== null) {
                $bank = $this->bankingRepository->lockBankForUpdate($bankId);
                if (! $bank) {
                    throw new RuntimeException('Selected bank account is not available.');
                }

                $bankBalance = (float) ($bank->opening_balance ?? 0);
                if ($bankBalance < $dto->amount) {
                    $currency = Setting::getValue('currency', 'BDT');
                    throw new RuntimeException(
                        "Insufficient bank balance in {$bank->name}. Available: ".number_format($bankBalance, 2)." {$currency}"
                    );
                }

                $this->bankingRepository->decrementBankBalance($bank, $dto->amount);
            }

            $payment = $this->purchaseRepository->createPayment([
                'tenant_id' => tenant('id'),
                'purchase_order_id' => $order->id,
                'payment_method' => $method,
                'bank_id' => $bankId,
                'amount' => $dto->amount,
                'status' => PurchaseOrderPayment::STATUS_COMPLETED,
                'reference_number' => $dto->getReference(),
                'notes' => $dto->notes ?? null,
                'paid_at' => now(),
                'processed_by' => auth()->id(),
            ]);

            $newPaidAmount = (float) $order->paid_amount + $dto->amount;
            $paymentStatus = 'partial';
            if ($newPaidAmount >= (float) $order->total_amount) {
                $paymentStatus = 'paid';
            }

            $this->purchaseRepository->updateOrder($order, [
                'paid_amount' => $newPaidAmount,
                'due_amount' => max(0, round((float) $order->total_amount - $newPaidAmount, 2)),
                'payment_status' => $paymentStatus,
            ]);

            if ($order->supplier_id) {
                $actualBalanceDue = $this->purchaseRepository->getSupplierTotalDue($order->supplier_id);
                $supplier = $this->purchaseRepository->findSupplierById($order->supplier_id);
                if ($supplier) {
                    $this->purchaseRepository->updateSupplier($supplier, ['balance_due' => $actualBalanceDue]);
                }
            }

            if (class_exists(PurchaseAccountingService::class)) {
                app(PurchaseAccountingService::class)->postPurchasePayment($payment);
            }

            event(new PurchasePaymentRecordedEvent($payment, $order));

            return $payment;
        });
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_method' => ['required', 'string', 'max:50'],
            'payment_bank_id' => ['nullable', 'exists:banks,id'],
            'bank_id' => ['nullable', 'exists:banks,id'],
            'reference' => ['nullable', 'string', 'max:100'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function htmlResponse($payment = null): RedirectResponse
    {
        /** @var PurchaseOrderPayment $payment */
        return redirect()
            ->route('purchase-orders.show', $payment->purchase_order_id)
            ->with('success', 'Payment recorded successfully.');
    }

    public function jsonResponse($payment = null, $status = 201): JsonResponse
    {
        /** @var PurchaseOrderPayment $payment */
        $order = $payment->purchaseOrder;

        return response()->json([
            'success' => true,
            'message' => 'Payment recorded successfully.',
            'data' => [
                'payment' => $payment,
                'paid_amount' => $order->paid_amount,
                'due_amount' => $order->due_amount,
            ],
        ], $status);
    }
}
