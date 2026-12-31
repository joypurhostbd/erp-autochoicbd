<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actions;

use App\Modules\Crm\Contracts\CrmRepositoryInterface;
use App\Modules\Crm\Dtos\PayCustomerDueDto;
use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Services\CustomerService;
use App\Modules\Integrations\Services\CustomerNotificationService;
use App\Modules\Sales\Events\PaymentReceivedEvent;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\StoreCreditTransaction;
use App\Modules\Sales\Services\SalesAccountingService;
use App\Modules\Sales\Services\SettlementService;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class PayCustomerDueAction extends Action
{
    protected ?array $lastReceipt = null;

    public function __construct(
        protected CrmRepositoryInterface $crmRepository,
    ) {}

    public function run(Customer $customer, PayCustomerDueDto $dto): Customer
    {
        return $this->transaction(function () use ($customer, $dto) {
            $amount = (float) $dto->amount;
            $selectedMethod = $dto->payment_method ?? 'cash';
            $finalNote = $dto->note;
            $bankId = $dto->payment_bank_id;
            $dueType = $dto->due_type ?? 'invoice_due';

            $normalizedTenders = [];
            if ($selectedMethod === 'mixed') {
                $accumulated = 0.0;
                foreach ($dto->payments as $p) {
                    $amt = round((float) ($p['amount'] ?? 0), 2);
                    if ($amt <= 0.005) {
                        continue;
                    }
                    $rawM = (string) ($p['method'] ?? 'cash');
                    $bId = isset($p['bank_id']) ? (int) $p['bank_id'] : null;
                    if (preg_match('/^bank_(\d+)$/', $rawM, $m)) {
                        $rawM = 'bank';
                        $bId = (int) $m[1];
                    }
                    if ($rawM === 'store_credit') {
                        if ((float) $customer->store_credit_balance < $amt) {
                            throw new \Exception('Insufficient store credit balance.');
                        }
                        $customer->deductStoreCredit(
                            $amt,
                            StoreCreditTransaction::TYPE_DEBIT,
                            'customer_due',
                            $customer->id,
                            'Payment for customer due balance'
                        );
                    }
                    $normalizedTenders[] = [
                        'method' => $rawM,
                        'bank_id' => $bId,
                        'amount' => $amt,
                        'remaining' => $amt,
                        'reference' => isset($p['reference']) ? trim((string) $p['reference']) : null,
                    ];
                    $accumulated = round($accumulated + $amt, 2);
                }
            } elseif ($selectedMethod === 'store_credit') {
                if ((float) $customer->store_credit_balance < $amount) {
                    throw new \Exception('Insufficient store credit balance.');
                }
                $customer->deductStoreCredit(
                    $amount,
                    StoreCreditTransaction::TYPE_DEBIT,
                    'customer_due',
                    $customer->id,
                    'Payment for customer due balance'
                );
            }

            $remainingPayment = $amount;
            $allocatedToInvoices = 0.0;
            $allocatedToOpening = 0.0;
            $settledOrders = [];
            $receiptBatchId = date('ymdHis');
            $receiptNumber = 'MR-'.date('Ymd').'-'.strtoupper(substr(uniqid(), -4));
            $settlementAdjustment = (float) $dto->settlement_adjustment;
            $appliedSettlementAdjustment = 0.0;
            $lastPayment = null;
            $lastSalesOrder = null;

            // Compute actual receivable ceiling across both invoices and opening balance
            $calcInvoiceDue = Schema::hasTable('sales_orders')
                ? (float) SalesOrder::where('customer_id', $customer->id)
                    ->whereIn('status', [SalesOrder::STATUS_COMPLETED, SalesOrder::STATUS_PROCESSING, SalesOrder::STATUS_CONFIRMED])
                    ->where('payment_status', '!=', 'paid')
                    ->sum('due_amount')
                : 0.0;
            $calcOpeningDue = (float) ($customer->due_balance ?? 0.0);
            $customerTotalReceivable = round($calcInvoiceDue + $calcOpeningDue, 2);

            if ($amount > ($customerTotalReceivable + 0.005)) {
                throw new \RuntimeException(
                    'Payment amount ('.number_format($amount, 2).') cannot exceed total receivable ('.number_format($customerTotalReceivable, 2).').'
                );
            }

            if ($dueType === 'opening_due') {
                // =========================================================================
                // PATH A: OPENING DUE FIRST, THEN CASCADE EXCESS TO INVOICES (FIFO)
                // =========================================================================
                $currentOpeningDue = (float) ($customer->due_balance ?? 0.0);
                if ($currentOpeningDue > 0.005) {
                    $allocOpening = min($remainingPayment, $currentOpeningDue);
                    $remainingOpeningAfterCash = max(0.0, round($currentOpeningDue - $allocOpening, 2));

                    $openingSettlement = 0.0;
                    if ($settlementAdjustment > 0.005 && $remainingOpeningAfterCash > 0.005) {
                        $openingSettlement = min($settlementAdjustment, $remainingOpeningAfterCash);
                        $appliedSettlementAdjustment = $openingSettlement;
                    }

                    $newDueBalance = max(0.0, round($currentOpeningDue - $allocOpening - $openingSettlement, 2));

                    $this->crmRepository->update($customer, [
                        'due_balance' => $newDueBalance,
                    ]);

                    if ($allocOpening > 0.005) {
                        if ($selectedMethod === 'mixed') {
                            $allocatedToOpeningSlice = 0.0;
                            foreach ($normalizedTenders as &$tender) {
                                if ($allocatedToOpeningSlice >= $allocOpening - 0.005) {
                                    break;
                                }
                                $neededSlice = round($allocOpening - $allocatedToOpeningSlice, 2);
                                $slice = min($tender['remaining'], $neededSlice);
                                if ($slice <= 0.005) {
                                    continue;
                                }

                                $tender['remaining'] = max(0.0, round($tender['remaining'] - $slice, 2));
                                $this->crmRepository->createDueTransaction([
                                    'tenant_id' => function_exists('tenant') ? tenant('id') : null,
                                    'customer_id' => $customer->id,
                                    'amount' => $slice,
                                    'type' => 'payment',
                                    'payment_method' => $tender['method'],
                                    'payment_bank_id' => $tender['bank_id'],
                                    'note' => 'Opening / Direct Due Payment'.($finalNote ? ' ('.$finalNote.')' : ''),
                                    'created_by' => Auth::id(),
                                ]);
                                $allocatedToOpeningSlice = round($allocatedToOpeningSlice + $slice, 2);
                            }
                            unset($tender);
                        } else {
                            $this->crmRepository->createDueTransaction([
                                'tenant_id' => function_exists('tenant') ? tenant('id') : null,
                                'customer_id' => $customer->id,
                                'amount' => $allocOpening,
                                'type' => 'payment',
                                'payment_method' => $selectedMethod,
                                'payment_bank_id' => $bankId,
                                'note' => 'Opening / Direct Due Payment'.($finalNote ? ' ('.$finalNote.')' : ''),
                                'created_by' => Auth::id(),
                            ]);
                        }
                    }

                    if ($openingSettlement > 0.005) {
                        $this->crmRepository->createDueTransaction([
                            'tenant_id' => function_exists('tenant') ? tenant('id') : null,
                            'customer_id' => $customer->id,
                            'amount' => $openingSettlement,
                            'type' => 'payment',
                            'payment_method' => 'credit',
                            'note' => 'Opening Due Settlement Adjustment (Write-off)'.($finalNote ? ' ('.$finalNote.')' : ''),
                            'created_by' => Auth::id(),
                        ]);
                    }

                    $allocatedToOpening += $allocOpening;
                    $remainingPayment = max(0.0, round($remainingPayment - $allocOpening, 2));
                }

                // Cascade excess to unpaid sales orders FIFO
                if ($remainingPayment > 0.005 && Schema::hasTable('sales_orders')) {
                    $dueOrders = SalesOrder::where('customer_id', $customer->id)
                        ->whereIn('status', [SalesOrder::STATUS_COMPLETED, SalesOrder::STATUS_PROCESSING, SalesOrder::STATUS_CONFIRMED])
                        ->where('payment_status', '!=', 'paid')
                        ->where('due_amount', '>', 0)
                        ->orderBy('order_date', 'asc')
                        ->orderBy('id', 'asc')
                        ->get();

                    foreach ($dueOrders as $salesOrder) {
                        if ($remainingPayment <= 0.005) {
                            break;
                        }
                        $orderDue = (float) $salesOrder->due_amount;
                        if ($orderDue <= 0.005) {
                            continue;
                        }

                        $allocAmount = min($remainingPayment, $orderDue);
                        $payMethod = ($selectedMethod === 'credit') ? Payment::METHOD_CASH : $selectedMethod;
                        $paymentRef = 'DUE-PAY-'.$salesOrder->id.'-'.$receiptBatchId;

                        if ($selectedMethod === 'mixed') {
                            $allocatedToOrder = 0.0;
                            foreach ($normalizedTenders as &$tender) {
                                if ($allocatedToOrder >= $allocAmount - 0.005) {
                                    break;
                                }
                                $neededSlice = round($allocAmount - $allocatedToOrder, 2);
                                $slice = min($tender['remaining'], $neededSlice);
                                if ($slice <= 0.005) {
                                    continue;
                                }

                                $tender['remaining'] = max(0.0, round($tender['remaining'] - $slice, 2));
                                $payment = Payment::create([
                                    'tenant_id' => function_exists('tenant') ? tenant('id') : null,
                                    'sales_order_id' => $salesOrder->id,
                                    'bank_id' => $tender['bank_id'],
                                    'payment_method' => $tender['method'],
                                    'amount' => $slice,
                                    'status' => Payment::STATUS_COMPLETED,
                                    'transaction_id' => $receiptNumber,
                                    'reference_number' => $tender['reference'] ?: $paymentRef,
                                    'notes' => 'Invoice Due Payment via Opening Balance Excess (FIFO)'.($finalNote ? ' ('.$finalNote.')' : ''),
                                    'paid_at' => now(),
                                    'processed_by' => Auth::id(),
                                ]);
                                $allocatedToOrder = round($allocatedToOrder + $slice, 2);
                                $lastPayment = $payment;
                                event(new PaymentReceivedEvent($payment));
                            }
                            unset($tender);
                            $lastSalesOrder = $salesOrder;
                        } else {
                            $payment = Payment::create([
                                'tenant_id' => function_exists('tenant') ? tenant('id') : null,
                                'sales_order_id' => $salesOrder->id,
                                'bank_id' => $bankId,
                                'payment_method' => $payMethod,
                                'amount' => $allocAmount,
                                'status' => Payment::STATUS_COMPLETED,
                                'transaction_id' => $receiptNumber,
                                'reference_number' => $paymentRef,
                                'notes' => 'Invoice Due Payment via Opening Balance Excess (FIFO)'.($finalNote ? ' ('.$finalNote.')' : ''),
                                'paid_at' => now(),
                                'processed_by' => Auth::id(),
                            ]);
                            $lastPayment = $payment;
                            $lastSalesOrder = $salesOrder;
                            event(new PaymentReceivedEvent($payment));
                        }

                        $newPaid = round((float) $salesOrder->paid_amount + $allocAmount, 2);
                        $salesOrder->update(['paid_amount' => $newPaid]);
                        $salesOrder->recalculateDueAndPaymentStatus();
                        $salesOrder->refresh();
                        $newOrderDue = (float) $salesOrder->due_amount;

                        if (! $salesOrder->payment_method || $salesOrder->payment_method === 'credit') {
                            $salesOrder->update(['payment_method' => $newOrderDue <= 0 ? $payMethod : 'mixed']);
                        }

                        $settledOrders[] = $salesOrder->order_number ?? ('#'.$salesOrder->id);
                        $allocatedToInvoices += $allocAmount;
                        $remainingPayment = max(0.0, round($remainingPayment - $allocAmount, 2));
                    }

                    // SETTLEMENT ADJUSTMENT for cascaded invoices in opening_due mode
                    if ($settlementAdjustment > $appliedSettlementAdjustment && $lastPayment && $lastSalesOrder) {
                        $remainingDiff = round($settlementAdjustment - $appliedSettlementAdjustment, 2);
                        $lastOrderDue = (float) $lastSalesOrder->fresh()->due_amount;
                        $applyAdjustment = min($remainingDiff, $lastOrderDue);

                        if ($applyAdjustment > 0.005) {
                            app(SettlementService::class)
                                ->recordUnderPayment($customer->id, $lastPayment, $applyAdjustment);

                            $lastSalesOrder->refresh();
                            $lastSalesOrder->calculateTotals();
                            $appliedSettlementAdjustment = round($appliedSettlementAdjustment + $applyAdjustment, 2);
                        }
                    }
                }
            } else {
                // =========================================================================
                // PATH B: INVOICE DUE FIRST (FIFO), THEN CASCADE EXCESS TO OPENING DUE
                // (Used for both 'invoice_due' and 'smart_all')
                // =========================================================================
                if (Schema::hasTable('sales_orders')) {
                    $dueOrders = SalesOrder::where('customer_id', $customer->id)
                        ->whereIn('status', [SalesOrder::STATUS_COMPLETED, SalesOrder::STATUS_PROCESSING, SalesOrder::STATUS_CONFIRMED])
                        ->where('payment_status', '!=', 'paid')
                        ->where('due_amount', '>', 0)
                        ->orderBy('order_date', 'asc')
                        ->orderBy('id', 'asc')
                        ->get();

                    foreach ($dueOrders as $salesOrder) {
                        if ($remainingPayment <= 0.005) {
                            break;
                        }

                        $orderDue = (float) $salesOrder->due_amount;
                        if ($orderDue <= 0.005) {
                            continue;
                        }

                        $allocAmount = min($remainingPayment, $orderDue);
                        $payMethod = ($selectedMethod === 'credit') ? Payment::METHOD_CASH : $selectedMethod;
                        $paymentRef = 'DUE-PAY-'.$salesOrder->id.'-'.$receiptBatchId;

                        if ($selectedMethod === 'mixed') {
                            $allocatedToOrder = 0.0;
                            foreach ($normalizedTenders as &$tender) {
                                if ($allocatedToOrder >= $allocAmount - 0.005) {
                                    break;
                                }
                                $neededSlice = round($allocAmount - $allocatedToOrder, 2);
                                $slice = min($tender['remaining'], $neededSlice);
                                if ($slice <= 0.005) {
                                    continue;
                                }

                                $tender['remaining'] = max(0.0, round($tender['remaining'] - $slice, 2));
                                $payment = Payment::create([
                                    'tenant_id' => function_exists('tenant') ? tenant('id') : null,
                                    'sales_order_id' => $salesOrder->id,
                                    'bank_id' => $tender['bank_id'],
                                    'payment_method' => $tender['method'],
                                    'amount' => $slice,
                                    'status' => Payment::STATUS_COMPLETED,
                                    'transaction_id' => $receiptNumber,
                                    'reference_number' => $tender['reference'] ?: $paymentRef,
                                    'notes' => 'Invoice Due Payment (FIFO Auto-allocated)'.($finalNote ? ' ('.$finalNote.')' : ''),
                                    'paid_at' => now(),
                                    'processed_by' => Auth::id(),
                                ]);
                                $allocatedToOrder = round($allocatedToOrder + $slice, 2);
                                $lastPayment = $payment;
                                event(new PaymentReceivedEvent($payment));
                            }
                            unset($tender);
                            $lastSalesOrder = $salesOrder;
                        } else {
                            $payment = Payment::create([
                                'tenant_id' => function_exists('tenant') ? tenant('id') : null,
                                'sales_order_id' => $salesOrder->id,
                                'bank_id' => $bankId,
                                'payment_method' => $payMethod,
                                'amount' => $allocAmount,
                                'status' => Payment::STATUS_COMPLETED,
                                'transaction_id' => $receiptNumber,
                                'reference_number' => $paymentRef,
                                'notes' => 'Invoice Due Payment (FIFO Auto-allocated)'.($finalNote ? ' ('.$finalNote.')' : ''),
                                'paid_at' => now(),
                                'processed_by' => Auth::id(),
                            ]);
                            $lastPayment = $payment;
                            $lastSalesOrder = $salesOrder;
                            event(new PaymentReceivedEvent($payment));
                        }

                        $newPaid = round((float) $salesOrder->paid_amount + $allocAmount, 2);
                        $salesOrder->update(['paid_amount' => $newPaid]);
                        $salesOrder->recalculateDueAndPaymentStatus();
                        $salesOrder->refresh();
                        $newOrderDue = (float) $salesOrder->due_amount;

                        if (! $salesOrder->payment_method || $salesOrder->payment_method === 'credit') {
                            $salesOrder->update(['payment_method' => $newOrderDue <= 0 ? $payMethod : 'mixed']);
                        }

                        $settledOrders[] = $salesOrder->order_number ?? ('#'.$salesOrder->id);
                        $allocatedToInvoices += $allocAmount;
                        $remainingPayment = max(0.0, round($remainingPayment - $allocAmount, 2));
                    }

                    // SETTLEMENT ADJUSTMENT — customer paid less than total due on invoice
                    if ($settlementAdjustment > 0.005 && $lastPayment && $lastSalesOrder) {
                        $lastOrderDue = (float) $lastSalesOrder->fresh()->due_amount;
                        $applyAdjustment = min($settlementAdjustment, $lastOrderDue);

                        if ($applyAdjustment > 0.005) {
                            app(SettlementService::class)
                                ->recordUnderPayment($customer->id, $lastPayment, $applyAdjustment);

                            $lastSalesOrder->refresh();
                            $lastSalesOrder->calculateTotals();
                            $appliedSettlementAdjustment = $applyAdjustment;
                        }
                    }
                }

                // CASCADE EXCESS TO OPENING DUE
                $currentOpeningDue = (float) ($customer->due_balance ?? 0.0);
                if ($currentOpeningDue > 0.005 && ($remainingPayment > 0.005 || $settlementAdjustment > $appliedSettlementAdjustment)) {
                    $allocOpening = min($remainingPayment, $currentOpeningDue);
                    $remainingOpeningAfterCash = max(0.0, round($currentOpeningDue - $allocOpening, 2));

                    $openingSettlement = 0.0;
                    if ($settlementAdjustment > $appliedSettlementAdjustment && $remainingOpeningAfterCash > 0.005) {
                        $remainingSettlementDiff = round($settlementAdjustment - $appliedSettlementAdjustment, 2);
                        $openingSettlement = min($remainingSettlementDiff, $remainingOpeningAfterCash);
                        $appliedSettlementAdjustment = round($appliedSettlementAdjustment + $openingSettlement, 2);
                    }

                    $newDueBalance = max(0.0, round($currentOpeningDue - $allocOpening - $openingSettlement, 2));

                    $this->crmRepository->update($customer, [
                        'due_balance' => $newDueBalance,
                    ]);

                    if ($allocOpening > 0.005) {
                        if ($selectedMethod === 'mixed') {
                            $allocatedToOpeningSlice = 0.0;
                            foreach ($normalizedTenders as &$tender) {
                                if ($allocatedToOpeningSlice >= $allocOpening - 0.005) {
                                    break;
                                }
                                $neededSlice = round($allocOpening - $allocatedToOpeningSlice, 2);
                                $slice = min($tender['remaining'], $neededSlice);
                                if ($slice <= 0.005) {
                                    continue;
                                }

                                $tender['remaining'] = max(0.0, round($tender['remaining'] - $slice, 2));
                                $this->crmRepository->createDueTransaction([
                                    'tenant_id' => function_exists('tenant') ? tenant('id') : null,
                                    'customer_id' => $customer->id,
                                    'amount' => $slice,
                                    'type' => 'payment',
                                    'payment_method' => $tender['method'],
                                    'payment_bank_id' => $tender['bank_id'],
                                    'note' => 'Opening Due Payment via Cascaded Excess'.($finalNote ? ' ('.$finalNote.')' : ''),
                                    'created_by' => Auth::id(),
                                ]);
                                $allocatedToOpeningSlice = round($allocatedToOpeningSlice + $slice, 2);
                            }
                            unset($tender);
                        } else {
                            $this->crmRepository->createDueTransaction([
                                'tenant_id' => function_exists('tenant') ? tenant('id') : null,
                                'customer_id' => $customer->id,
                                'amount' => $allocOpening,
                                'type' => 'payment',
                                'payment_method' => $selectedMethod,
                                'payment_bank_id' => $bankId,
                                'note' => 'Opening Due Payment via Cascaded Excess'.($finalNote ? ' ('.$finalNote.')' : ''),
                                'created_by' => Auth::id(),
                            ]);
                        }
                    }

                    if ($openingSettlement > 0.005) {
                        $this->crmRepository->createDueTransaction([
                            'tenant_id' => function_exists('tenant') ? tenant('id') : null,
                            'customer_id' => $customer->id,
                            'amount' => $openingSettlement,
                            'type' => 'payment',
                            'payment_method' => 'credit',
                            'note' => 'Opening Due Settlement Adjustment (Write-off)'.($finalNote ? ' ('.$finalNote.')' : ''),
                            'created_by' => Auth::id(),
                        ]);
                    }

                    $allocatedToOpening += $allocOpening;
                    $remainingPayment = max(0.0, round($remainingPayment - $allocOpening, 2));
                }
            }

            $updatedCustomer = $customer->fresh();

            try {
                if (class_exists(CustomerNotificationService::class)) {
                    app(CustomerNotificationService::class)->sendCustomerDuePaymentNotification(
                        $updatedCustomer,
                        $amount,
                        (float) $updatedCustomer->due_balance,
                        $finalNote
                    );
                }
            } catch (\Throwable $e) {
                Log::warning('Due payment notification failed', [
                    'customer_id' => $customer->id,
                    'error' => $e->getMessage(),
                ]);
            }

            $receiptPayload = [
                'receipt_number' => $receiptNumber,
                'batch_id' => $receiptBatchId,
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'customer_phone' => $customer->phone,
                'amount' => $amount,
                'payment_method' => $selectedMethod,
                'reference_number' => $dto->note,
                'note' => $finalNote,
                'allocated_to_invoices' => $allocatedToInvoices,
                'allocated_to_opening' => $allocatedToOpening,
                'settlement_adjustment' => $appliedSettlementAdjustment,
                'settled_orders' => $settledOrders,
                'date' => now()->format('d M, Y - h:i A'),
            ];

            $this->lastReceipt = $receiptPayload;
            session()->flash('due_payment_receipt', $receiptPayload);

            $totalAllocated = round($allocatedToInvoices + $allocatedToOpening, 2);
            if ($totalAllocated > 0) {
                if (class_exists(SalesAccountingService::class)) {
                    try {
                        $ledgerNote = $allocatedToInvoices > 0 && $allocatedToOpening > 0
                            ? 'Customer Unified Due Payment (Invoices + Opening Due)'
                            : ($allocatedToInvoices > 0 ? 'Invoice Due Payment' : 'Customer Opening Due Payment');

                        if ($finalNote) {
                            $ledgerNote .= ' ('.$finalNote.')';
                        }

                        app(SalesAccountingService::class)->postCustomerDuePayment(
                            $updatedCustomer,
                            $totalAllocated,
                            $selectedMethod,
                            $bankId ? (int) $bankId : null,
                            $ledgerNote,
                            $appliedSettlementAdjustment,
                            $selectedMethod === 'mixed' ? $normalizedTenders : []
                        );
                    } catch (\Throwable $e) {
                        Log::warning('Customer due ledger posting failed: '.$e->getMessage());
                    }
                }
            }

            // Synchronize customer cached financial metrics
            try {
                if (class_exists(CustomerService::class)) {
                    app(CustomerService::class)->syncCustomerTotals($updatedCustomer);
                }
            } catch (\Throwable $e) {
                // Ignore sync errors
            }

            return $updatedCustomer;
        });
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'gt:0'],
            'due_type' => ['nullable', 'string', 'in:smart_all,invoice_due,opening_due'],
            'allocation_type' => ['nullable', 'string', 'in:smart_all,invoice_due,opening_due'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'method' => ['nullable', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
            'payment_bank_id' => ['nullable', 'integer'],
            'settlement_adjustment' => ['nullable', 'numeric', 'min:0'],
            'payments' => ['nullable', 'array'],
            'payments.*.method' => ['required_with:payments', 'string', 'max:50'],
            'payments.*.amount' => ['required_with:payments', 'numeric', 'min:0.01'],
            'payments.*.bank_id' => ['nullable', 'integer'],
            'payments.*.reference' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function htmlResponse($customer = null)
    {
        $receipt = $this->lastReceipt ?? session('due_payment_receipt');
        $receiptNo = $receipt['receipt_number'] ?? null;
        $batchId = $receipt['batch_id'] ?? null;
        $params = ['customer' => $customer?->id ?? $customer];
        if ($receiptNo) {
            $params['receipt_no'] = $receiptNo;
        }
        if ($batchId) {
            $params['batch'] = $batchId;
        }
        $params['amount'] = $receipt['amount'] ?? 0;
        $receiptUrl = $customer ? route('customers.due-receipt', $params) : '#';

        return redirect()
            ->route('customers.show', $customer)
            ->with('success', 'Customer due payment recorded successfully.')
            ->with('receipt_url', $receiptUrl)
            ->with('receipt_data', $receipt);
    }

    public function jsonResponse($customer = null, $status = 200)
    {
        $receipt = $this->lastReceipt ?? session('due_payment_receipt') ?? [];
        $receiptNo = $receipt['receipt_number'] ?? null;
        $batchId = $receipt['batch_id'] ?? null;
        $params = ['customer' => $customer?->id ?? $customer];
        if ($receiptNo) {
            $params['receipt_no'] = $receiptNo;
        }
        if ($batchId) {
            $params['batch'] = $batchId;
        }
        $params['amount'] = $receipt['amount'] ?? 0;
        $receiptUrl = $customer ? route('customers.due-receipt', $params) : '#';

        return response()->json([
            'success' => true,
            'message' => 'Due payment recorded and allocated successfully.',
            'data' => $customer,
            'receipt' => $receipt,
            'receipt_url' => $receiptUrl,
        ]);
    }

    public function getLastReceipt(): ?array
    {
        return $this->lastReceipt;
    }
}
