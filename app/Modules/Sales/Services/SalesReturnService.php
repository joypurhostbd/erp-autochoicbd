<?php

declare(strict_types=1);

namespace App\Modules\Sales\Services;

use App\Modules\Accounting\Actions\ReverseVoucherAction;
use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Modules\Accounting\Models\CashRegisterSession;
use App\Modules\Accounting\Models\Invoice;
use App\Modules\Crm\Contracts\CrmRepositoryInterface;
use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Models\CustomerDueTransaction;
use App\Modules\Crm\Services\CustomerService;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Contracts\InventoryRepositoryInterface;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Services\BatchService;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductSerial;
use App\Modules\Reports\Models\AuditLog;
use App\Modules\Sales\Actions\CascadeReturnExcessCreditAction;
use App\Modules\Sales\Contracts\SalesRepositoryInterface;
use App\Modules\Sales\Models\EmiInstallment;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderItem;
use App\Modules\Sales\Models\SalesReturn;
use App\Modules\Sales\Models\SalesReturnItem;
use App\Modules\Sales\Models\SalesReturnRefund;
use App\Modules\Sales\Models\StoreCreditTransaction;
use App\Modules\Sales\Policies\SalesReturnPolicy;
use App\Modules\SuperAdmin\Models\Module;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Module-owned Sales Return application service.
 *
 * Owns the Sales Return business workflow (eligibility, quantity rules,
 * allocation, stock restoration coordination, refund/ledger/accounting
 * coordination, audit). Persistence is delegated to repositories; this
 * service performs no direct model/query-builder work.
 */
class SalesReturnService
{
    protected BatchService $batchService;

    public function __construct(
        protected SalesRepositoryInterface $salesRepository,
        protected InventoryRepositoryInterface $inventoryRepository,
        protected AccountingRepositoryInterface $accountingRepository,
        protected CrmRepositoryInterface $crmRepository,
        ?BatchService $batchService = null,
    ) {
        $this->batchService = $batchService ?? app(BatchService::class);
    }

    /**
     * Search a completed/refunded Sales Order by invoice number, IMEI/serial or customer phone.
     */
    public function searchAndLockOrder(string $searchQuery): ?SalesOrder
    {
        return $this->salesRepository->searchCompletedOrderForReturn($searchQuery);
    }

    /**
     * Create a new Sales Return request with idempotency protection.
     */
    public function createReturnRequest(array $data, ?User $user = null): SalesReturn
    {
        $user = $user ?? auth()->user();
        $tenantId = $this->tenantId();

        $idempotencyToken = $data['idempotency_token'] ?? null;
        if ($idempotencyToken) {
            $existingReturn = $this->salesRepository->findReturnByToken($idempotencyToken);
            if ($existingReturn) {
                return $existingReturn;
            }
        }

        /** @var SalesOrder|null $order */
        $order = $this->salesRepository->lockOrderForReturn($data['sales_order_id']);
        if (! $order) {
            throw new RuntimeException('Sales order not found for return.');
        }

        if (! in_array($order->status, [SalesOrder::STATUS_COMPLETED, SalesOrder::STATUS_REFUNDED], true)) {
            throw new RuntimeException(
                "Only completed sales can be returned. Order #{$order->order_number} is '{$order->status}'."
            );
        }

        $allocation = $this->calculateReturnAllocation($order, $data['items'] ?? [], (float) ($data['restocking_fee'] ?? 0.0));
        if (empty($allocation['items'])) {
            throw new RuntimeException('No valid items selected for return.');
        }

        $returnNumber = $this->nextReturnNumber();

        $resolvedReturnMode = $data['return_mode'] ?? null;
        if (! $resolvedReturnMode && ! empty($allocation['items'])) {
            $itemModes = array_values(array_unique(array_filter(array_column($allocation['items'], 'settlement_type'))));
            if (count($itemModes) === 1) {
                $resolvedReturnMode = $itemModes[0];
            } elseif (count($itemModes) > 1) {
                $resolvedReturnMode = 'mixed';
            }
        }
        if (! $resolvedReturnMode) {
            $resolvedReturnMode = ((float) $order->due_amount > 0 && (float) $order->paid_amount <= 0.0001)
                ? SalesReturnRefund::METHOD_ADJUST_DUE
                : SalesReturn::MODE_REFUND;
        }

        $salesReturn = $this->salesRepository->createReturn([
            'tenant_id' => $tenantId,
            'return_number' => $returnNumber,
            'sales_order_id' => $order->id,
            'customer_id' => $order->customer_id,
            'warehouse_id' => ! empty($data['warehouse_id']) ? $data['warehouse_id'] : $order->warehouse_id,
            'status' => SalesReturn::STATUS_PENDING_APPROVAL,
            'return_mode' => $resolvedReturnMode,
            'reason_summary' => $data['reason_summary'] ?? 'Customer Return',
            'customer_note' => $data['customer_note'] ?? null,
            'staff_note' => $data['staff_note'] ?? null,
            'subtotal' => $allocation['subtotal'],
            'discount_deduction' => $allocation['discount_deduction'],
            'tax_adjustment' => $allocation['tax_adjustment'],
            'restocking_fee' => $allocation['restocking_fee'],
            'net_return_amount' => $allocation['net_return_amount'],
            'is_stock_posted' => false,
            'idempotency_token' => $idempotencyToken ?? (string) Str::uuid(),
            'created_by' => $user ? $user->id : null,
        ]);

        foreach ($allocation['items'] as $item) {
            $this->salesRepository->createReturnItem(array_merge($item, [
                'tenant_id' => $tenantId,
                'sales_return_id' => $salesReturn->id,
                'received_quantity' => 0,
                'inspected_quantity' => 0,
                'stock_posted_quantity' => 0,
            ]));
        }

        $this->logAuditEvent('RETURN_CREATED', "Return {$salesReturn->return_number} created for Order #{$order->order_number}.", $salesReturn, $user);

        return $salesReturn;
    }

    /**
     * Approve a pending return request (status transition only — stock is restored at QC).
     */
    public function approveReturn(SalesReturn $salesReturn, ?string $approvalNotes, ?float $overrideRestockingFee, ?User $user = null): SalesReturn
    {
        $user = $user ?? auth()->user();

        if ($salesReturn->status !== SalesReturn::STATUS_PENDING_APPROVAL) {
            throw new RuntimeException('Only pending returns can be approved. Current status: '.$salesReturn->status);
        }

        $updateData = [
            'status' => SalesReturn::STATUS_APPROVED,
            'approved_by' => $user ? $user->id : null,
            'approved_at' => now(),
        ];

        if ($approvalNotes !== null) {
            $updateData['staff_note'] = $approvalNotes;
        }

        if ($overrideRestockingFee !== null) {
            $updateData['restocking_fee'] = $overrideRestockingFee;
            $subtotal = (float) ($salesReturn->subtotal ?? 0);
            $discountDeduction = (float) ($salesReturn->discount_deduction ?? 0);
            $taxAdjustment = (float) ($salesReturn->tax_adjustment ?? 0);
            $updateData['net_return_amount'] = max(0, round($subtotal - $discountDeduction + $taxAdjustment - $overrideRestockingFee, 2));
        }

        $this->salesRepository->updateReturn($salesReturn, $updateData);

        $this->logAuditEvent('RETURN_APPROVED', "Return #{$salesReturn->return_number} approved.", $salesReturn, $user);

        return $this->salesRepository->findReturnById($salesReturn->id);
    }

    /**
     * Mark return items as physically received at warehouse.
     */
    public function markAsReceived(SalesReturn $salesReturn, array $receivedQuantities, ?User $user = null): SalesReturn
    {
        $user = $user ?? auth()->user();

        if (in_array($salesReturn->status, [SalesReturn::STATUS_CANCELLED, SalesReturn::STATUS_REJECTED])) {
            throw new RuntimeException('Cannot receive items for a cancelled or rejected return.');
        }

        $allFullyReceived = true;

        foreach ($salesReturn->items as $item) {
            $newReceived = (float) ($receivedQuantities[$item->id] ?? $item->return_quantity);

            $this->validateQuantityInvariants(
                (float) $item->stock_posted_quantity,
                (float) $item->inspected_quantity,
                $newReceived,
                (float) $item->return_quantity
            );

            $this->salesRepository->updateReturnItem($item, ['received_quantity' => $newReceived]);

            if ($newReceived < (float) $item->return_quantity - 0.0001) {
                $allFullyReceived = false;
            }
        }

        $newStatus = $allFullyReceived ? SalesReturn::STATUS_RECEIVED : SalesReturn::STATUS_PARTIALLY_RECEIVED;
        $this->salesRepository->updateReturn($salesReturn, [
            'status' => $newStatus,
            'received_by' => $user ? $user->id : null,
            'received_at' => now(),
        ]);

        $this->logAuditEvent('PRODUCT_RECEIVED', "Return {$salesReturn->return_number} items received at warehouse.", $salesReturn, $user);

        return $this->salesRepository->findReturnById($salesReturn->id);
    }

    /**
     * Process Quality Control (QC) inspection & post stock to inventory ledger.
     */
    public function processQcAndDisposition(SalesReturn $salesReturn, array $qcItemsData, ?User $user = null): SalesReturn
    {
        $user = $user ?? auth()->user();

        if (in_array($salesReturn->status, [SalesReturn::STATUS_CANCELLED, SalesReturn::STATUS_REJECTED])) {
            throw new RuntimeException('Cannot process QC for a cancelled or rejected return.');
        }

        $allFullyInspected = true;
        $totalRestockCost = 0.0;

        foreach ($salesReturn->items as $item) {
            $qcData = $qcItemsData[$item->id] ?? [];
            $inspectedQty = (float) ($qcData['inspected_quantity'] ?? $item->received_quantity);

            $this->validateQuantityInvariants(
                (float) $item->stock_posted_quantity,
                $inspectedQty,
                (float) $item->received_quantity,
                (float) $item->return_quantity
            );

            $condition = $qcData['condition'] ?? $item->condition ?? SalesReturnItem::CONDITION_SELLABLE;
            $disposition = $qcData['disposition'] ?? $item->disposition ?? SalesReturnItem::DISPOSITION_RESTORE_TO_STOCK;

            // Post stock movement to StockLedger for sellable/damaged disposition
            if ($inspectedQty > 0 && $disposition === SalesReturnItem::DISPOSITION_RESTORE_TO_STOCK) {
                $lineCost = round($inspectedQty * (float) $item->unit_cost, 2);
                $totalRestockCost += $lineCost;

                $cleanSerials = ! empty($item->serial_imei) ? array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', (string) $item->serial_imei)))) : null;
                $batchNumbers = $item->salesOrderItem && ! empty($item->salesOrderItem->batch_numbers) ? (array) $item->salesOrderItem->batch_numbers : null;

                $restoredBatch = $this->batchService->restoreBatchStock(
                    $item->product,
                    $salesReturn->warehouse,
                    $inspectedQty,
                    $item->batch_id,
                    $batchNumbers,
                    $cleanSerials,
                    $item->product_variant_id
                );

                $effectiveBatchId = $restoredBatch ? $restoredBatch->id : $item->batch_id;
                if ($effectiveBatchId && (int) $item->batch_id !== (int) $effectiveBatchId) {
                    $item->batch_id = $effectiveBatchId;
                }

                $this->inventoryRepository->recordStockMovement([
                    'tenant_id' => $this->tenantId(),
                    'product_id' => $item->product_id,
                    'batch_id' => $effectiveBatchId,
                    'warehouse_id' => $salesReturn->warehouse_id,
                    'transaction_type' => StockLedger::TYPE_IN,
                    'reference_type' => SalesReturn::class,
                    'reference_id' => $salesReturn->id,
                    'quantity' => $inspectedQty,
                    'unit_cost' => $item->unit_cost,
                    'total_cost' => $lineCost,
                    'inventory_method' => strtolower((string) ($item->product?->inventory_method ?? 'fifo')),
                    'transaction_date' => now()->toDateString(),
                    'notes' => "Return #{$salesReturn->return_number} QC Passed ({$condition})",
                    'created_by' => $user ? $user->id : null,
                ]);
            }

            // Restore Product Serials in 300-chunks
            if ($inspectedQty > 0) {
                $rawSerials = trim((string) ($item->serial_imei ?? ''));
                if ($rawSerials !== '') {
                    $serials = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $rawSerials))));
                    if (! empty($serials)) {
                        $serialChunks = array_chunk($serials, 300);
                        foreach ($serialChunks as $schunk) {
                            if ($disposition === SalesReturnItem::DISPOSITION_RESTORE_TO_STOCK) {
                                ProductSerial::query()
                                    ->where('product_id', $item->product_id)
                                    ->whereIn('serial_number', $schunk)
                                    ->update([
                                        'status' => ProductSerial::STATUS_AVAILABLE,
                                        'sales_order_item_id' => null,
                                        'warehouse_id' => $salesReturn->warehouse_id,
                                    ]);
                            } elseif (in_array($disposition, [SalesReturnItem::DISPOSITION_SCRAP, SalesReturnItem::DISPOSITION_RTV])) {
                                ProductSerial::query()
                                    ->where('product_id', $item->product_id)
                                    ->whereIn('serial_number', $schunk)
                                    ->update([
                                        'status' => ProductSerial::STATUS_RETURNED,
                                        'sales_order_item_id' => null,
                                        'warehouse_id' => $salesReturn->warehouse_id,
                                    ]);
                            }
                        }
                    }
                }
            }

            $this->salesRepository->updateReturnItem($item, [
                'inspected_quantity' => $inspectedQty,
                'stock_posted_quantity' => ($disposition === SalesReturnItem::DISPOSITION_RESTORE_TO_STOCK) ? $inspectedQty : 0,
                'condition' => $condition,
                'disposition' => $disposition,
            ]);

            if ($inspectedQty < (float) $item->return_quantity - 0.0001) {
                $allFullyInspected = false;
            }
        }

        if ($totalRestockCost > 0) {
            $this->postRestockJournalEntries($salesReturn, $totalRestockCost, $user);
        }

        $newStatus = $allFullyInspected ? SalesReturn::STATUS_INSPECTED : SalesReturn::STATUS_PARTIALLY_INSPECTED;
        $this->salesRepository->updateReturn($salesReturn, [
            'status' => $newStatus,
            'is_stock_posted' => true,
            'stock_posted_at' => now(),
            'stock_posted_by' => $user ? $user->id : null,
            'inspected_by' => $user ? $user->id : null,
            'inspected_at' => now(),
        ]);

        $this->logAuditEvent('QC_COMPLETED', "QC Inspection completed for Return #{$salesReturn->return_number}.", $salesReturn, $user);
        $this->logAuditEvent('STOCK_RESTORED', "Stock restored for Return #{$salesReturn->return_number}.", $salesReturn, $user);

        return $this->salesRepository->findReturnById($salesReturn->id);
    }

    /**
     * Process Exchange / Replacement Sale Order creation with idempotency protection.
     */
    public function processExchangeReplacement(SalesReturn $salesReturn, array $replacementItemsData, ?User $user = null, array $paymentData = []): SalesOrder
    {
        $user = $user ?? auth()->user();

        if ($salesReturn->replacement_sales_order_id) {
            /** @var SalesOrder $existingOrder */
            $existingOrder = $this->salesRepository->findById($salesReturn->replacement_sales_order_id);
            if (! $existingOrder) {
                throw new RuntimeException('Existing replacement order not found.');
            }

            return $existingOrder;
        }

        if (in_array($salesReturn->status, [SalesReturn::STATUS_CANCELLED, SalesReturn::STATUS_REJECTED])) {
            throw new RuntimeException('Cannot process replacement sale for a cancelled or rejected return.');
        }

        $year = date('Y');
        $latestCount = $this->salesRepository->countOrdersInYear($year);
        $orderNumber = 'SO-EXCH-'.$year.'-'.str_pad((string) ($latestCount + 1), 6, '0', STR_PAD_LEFT);

        $orderData = [
            'tenant_id' => $this->tenantId(),
            'order_number' => $orderNumber,
            'customer_id' => $salesReturn->customer_id,
            'warehouse_id' => $salesReturn->warehouse_id,
            'status' => SalesOrder::STATUS_COMPLETED,
            'order_type' => 'pos',
            'order_date' => now(),
            'total_amount' => 0.0,
            'paid_amount' => 0.0,
            'notes' => "Exchange replacement for Return #{$salesReturn->return_number}",
            'created_by' => $user ? $user->id : null,
        ];

        $itemsData = [];
        $replacementTotal = 0.0;

        foreach ($replacementItemsData as $rItem) {
            $productId = (int) $rItem['product_id'];
            $qty = (float) ($rItem['quantity'] ?? 1.0);
            $unitPrice = (float) ($rItem['unit_price'] ?? 0.0);
            $lineTotal = round($qty * $unitPrice, 2);
            $replacementTotal += $lineTotal;

            $itemsData[] = [
                'tenant_id' => $this->tenantId(),
                'product_id' => $productId,
                'product_variant_id' => $rItem['product_variant_id'] ?? null,
                'batch_id' => $rItem['batch_id'] ?? null,
                'quantity' => $qty,
                'unit_price' => $unitPrice,
                'unit_cost' => (float) ($rItem['unit_cost'] ?? 0.0),
                'line_total' => $lineTotal,
            ];
        }

        $origOrder = $salesReturn->salesOrder;
        $origDue = $origOrder ? max(0.0, (float) $origOrder->due_amount) : 0.0;
        $netReturn = (float) $salesReturn->net_return_amount;

        // 1. If original order had outstanding due, offset it with the return value first
        $dueOffset = min($origDue, $netReturn);
        if ($dueOffset > 0 && $origOrder) {
            $newOrigDue = max(0.0, round($origDue - $dueOffset, 2));
            $this->salesRepository->updateOrder($origOrder, $this->dueAdjustmentData($origOrder, $newOrigDue));

            if ($salesReturn->customer_id) {
                $this->crmRepository->createDueTransaction([
                    'tenant_id' => $this->tenantId(),
                    'customer_id' => $salesReturn->customer_id,
                    'amount' => $dueOffset,
                    'type' => CustomerDueTransaction::TYPE_ADJUSTMENT,
                    'payment_method' => 'adjustment',
                    'note' => "Due offset BDT {$dueOffset} on Order #{$origOrder->order_number} for Exchange Return #{$salesReturn->return_number}",
                    'reference_type' => SalesReturn::class,
                    'reference_id' => $salesReturn->id,
                    'created_by' => $user ? $user->id : null,
                ]);
            }
        }

        // 2. Only net return exceeding original due represents actual credit for replacement
        $availableExchangeCredit = max(0.0, round($netReturn - $dueOffset, 2));
        $appliedToReplacement = min($replacementTotal, $availableExchangeCredit);
        $replacementDue = max(0.0, round($replacementTotal - $appliedToReplacement, 2));

        $replacementOrder = $this->salesRepository->createOrderWithItems($orderData, $itemsData);

        // Deduct inventory stock movement for each replacement item
        foreach ($replacementItemsData as $rItem) {
            $productId = (int) $rItem['product_id'];
            $qty = (float) ($rItem['quantity'] ?? 1.0);
            $unitCost = (float) ($rItem['unit_cost'] ?? 0.0);

            try {
                $this->inventoryRepository->recordStockMovement([
                    'tenant_id' => $this->tenantId(),
                    'product_id' => $productId,
                    'warehouse_id' => $salesReturn->warehouse_id,
                    'transaction_type' => StockLedger::TYPE_OUT,
                    'reference_type' => SalesOrder::class,
                    'reference_id' => $replacementOrder->id,
                    'quantity' => -$qty,
                    'unit_cost' => $unitCost,
                    'total_cost' => round($unitCost * $qty, 2),
                    'transaction_date' => now(),
                    'notes' => "Exchange Sale #{$orderNumber} for Return #{$salesReturn->return_number}",
                    'created_by' => $user ? $user->id : null,
                ]);
            } catch (\Throwable $e) {
                Log::warning("Could not record stock movement for replacement product {$productId}: ".$e->getMessage());
            }

            $serialImei = trim((string) ($rItem['serial_imei'] ?? ''));
            if ($serialImei !== '') {
                $serials = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $serialImei))));
                if (! empty($serials)) {
                    $orderItemId = $replacementOrder->items()->where('product_id', $productId)->value('id');
                    ProductSerial::where('product_id', $productId)
                        ->whereIn('serial_number', $serials)
                        ->where('status', ProductSerial::STATUS_AVAILABLE)
                        ->update([
                            'status' => ProductSerial::STATUS_SOLD,
                            'sales_order_item_id' => $orderItemId,
                        ]);
                }
            }
        }

        // 3. Process additional payment if replacement items exceed return credit and payment details provided
        $additionalPaid = 0.0;
        if (! empty($paymentData) && (float) ($paymentData['amount'] ?? 0) > 0 && $replacementDue > 0) {
            $additionalPaid = min($replacementDue, (float) $paymentData['amount']);
            $payMethod = (string) ($paymentData['method'] ?? 'cash');
            if ($payMethod === 'mobile_wallet') {
                $payMethod = 'bkash';
            }
            $bankId = ! empty($paymentData['bank_id']) ? (int) $paymentData['bank_id'] : null;
            $refNo = ! empty($paymentData['reference_no']) ? (string) $paymentData['reference_no'] : "EXCH-{$orderNumber}";

            if (in_array($payMethod, ['cash', 'card', 'bkash', 'nagad', 'rocket', 'bank'])) {
                $paymentPayload = [
                    'tenant_id' => $this->tenantId(),
                    'sales_order_id' => $replacementOrder->id,
                    'payment_method' => $payMethod,
                    'amount' => $additionalPaid,
                    'transaction_type' => 'income',
                    'status' => 'completed',
                    'reference_no' => $refNo,
                    'payment_date' => now(),
                    'paid_at' => now(),
                    'created_by' => $user ? $user->id : null,
                ];

                if ($bankId && Schema::hasColumn('payments', 'bank_id')) {
                    $paymentPayload['bank_id'] = $bankId;
                }

                $this->salesRepository->createPayment($paymentPayload);

                if ($payMethod === 'cash') {
                    $session = CashRegisterSession::where('tenant_id', $this->tenantId())
                        ->where('user_id', $user ? $user->id : auth()->id())
                        ->where('status', 'open')
                        ->first();
                    if ($session) {
                        $session->increment('expected_cash', $additionalPaid);
                    }
                }
            }
        }

        $finalPaid = round($appliedToReplacement + $additionalPaid, 2);
        $finalDue = max(0.0, round($replacementTotal - $finalPaid, 2));

        $this->salesRepository->updateOrder($replacementOrder, [
            'total_amount' => $replacementTotal,
            'paid_amount' => $finalPaid,
            'due_amount' => $finalDue,
            'payment_status' => $finalDue <= 0.0001 ? 'paid' : ($finalPaid > 0 ? 'partial' : 'pending'),
        ]);

        $refundRecord = $this->salesRepository->createReturnRefund([
            'tenant_id' => $this->tenantId(),
            'sales_return_id' => $salesReturn->id,
            'payment_method' => SalesReturnRefund::METHOD_EXCHANGE,
            'amount' => $appliedToReplacement,
            'reference_no' => $orderNumber,
            'status' => SalesReturnRefund::STATUS_COMPLETED,
            'processed_by' => $user ? $user->id : null,
            'processed_at' => now(),
        ]);

        $this->postReturnJournalEntries($salesReturn, $refundRecord, $user, 0.0, 0.0, 0.0);

        // Cascade any excess exchange credit across customer dues & store credit
        $excessExchangeCredit = round($netReturn - $appliedToReplacement, 2);
        if ($excessExchangeCredit > 0) {
            $cascadeResult = app(CascadeReturnExcessCreditAction::class)->execute(
                $salesReturn,
                $excessExchangeCredit,
                $replacementOrder,
                $user,
                true
            );
            foreach ($cascadeResult['refund_records'] as $rRec) {
                $this->postReturnJournalEntries(
                    $salesReturn,
                    $rRec,
                    $user,
                    0.0,
                    $cascadeResult['due_reduction'],
                    $cascadeResult['excess_store_credit']
                );
            }
        }

        if ($salesReturn->customer_id) {
            $customer = $this->crmRepository->findById($salesReturn->customer_id);
            if ($customer) {
                app(CustomerService::class)->syncCustomerTotals($customer);
            }
        }

        $this->salesRepository->updateReturn($salesReturn, [
            'replacement_sales_order_id' => $replacementOrder->id,
            'return_mode' => SalesReturn::MODE_EXCHANGE,
        ]);

        $this->logAuditEvent('EXCHANGE_CREATED', "Replacement Sales Order #{$orderNumber} created for Return #{$salesReturn->return_number}.", $salesReturn, $user);

        $this->evaluateAndSetCompletionStatus($salesReturn);

        return $replacementOrder;
    }

    /**
     * Execute split refund payout across cash, bank, mobile wallet, store credit or due adjustment.
     */
    public function executeSplitRefund(SalesReturn $salesReturn, array $refundSplits, ?User $user = null): SalesReturn
    {
        $user = $user ?? auth()->user();
        $tenantId = $this->tenantId();

        if (in_array($salesReturn->status, [SalesReturn::STATUS_CANCELLED, SalesReturn::STATUS_REJECTED])) {
            throw new RuntimeException('Cannot execute refund for a cancelled or rejected return.');
        }

        $salesOrder = $salesReturn->salesOrder;
        $orderPaid = $salesOrder ? (float) $salesOrder->paid_amount : 0.0;

        $alreadyCashBankRefunded = 0.0;
        if ($salesOrder) {
            $alreadyCashBankRefunded += $this->salesRepository->sumCashBankRefundsForOrder($salesOrder->id);
            $alreadyCashBankRefunded += $this->salesRepository->sumOrderRefunds($salesOrder->id);
        }

        $currentPaidRefundable = max(0.0, round($orderPaid - $alreadyCashBankRefunded, 2));
        $currentOrderDue = $salesOrder ? max(0.0, (float) $salesOrder->due_amount) : 0.0;

        $totalRequestedRefund = (float) array_sum(array_map(fn ($s) => (float) ($s['amount'] ?? 0), $refundSplits));
        $alreadyRefundedAmount = $this->salesRepository->sumCompletedRefundAmount($salesReturn->id);
        $approvedRefundableAmount = (float) $salesReturn->net_return_amount;

        if (($alreadyRefundedAmount + $totalRequestedRefund) > $approvedRefundableAmount + 0.01) {
            $maxAllowed = $approvedRefundableAmount - $alreadyRefundedAmount;
            throw new RuntimeException("Total refund amount ({$totalRequestedRefund}) exceeds remaining approved refundable limit ({$maxAllowed}).");
        }

        foreach ($refundSplits as $split) {
            $method = $split['payment_method'] ?? SalesReturnRefund::METHOD_ADJUST_DUE;
            $amount = (float) ($split['amount'] ?? 0.0);
            $bankId = $split['bank_id'] ?? null;
            $refNo = $split['reference_no'] ?? null;

            if ($amount <= 0) {
                continue;
            }

            if (in_array($method, [SalesReturnRefund::METHOD_CASH, SalesReturnRefund::METHOD_BANK, SalesReturnRefund::METHOD_MOBILE_WALLET])) {
                $maxCashBankRefundable = min($currentPaidRefundable, max(0.0, round($approvedRefundableAmount - $alreadyRefundedAmount - $currentOrderDue, 2)));
                if ($amount > $maxCashBankRefundable + 0.01) {
                    $formattedMax = number_format($maxCashBankRefundable, 2);
                    throw new RuntimeException(
                        "Cannot payout cash/bank refund of BDT {$amount}. The maximum refundable paid money for this invoice is BDT {$formattedMax}. Please select 'Adjust Against Invoice Due' or 'Customer Store Credit' for unpaid invoice amounts."
                    );
                }
                $currentPaidRefundable = max(0.0, round($currentPaidRefundable - $amount, 2));
            }

            $consumedAdjustment = 0.0;
            if ($salesReturn->customer_id && in_array($method, [SalesReturnRefund::METHOD_CASH, SalesReturnRefund::METHOD_BANK, SalesReturnRefund::METHOD_MOBILE_WALLET], true)) {
                $adjResult = app(SettlementService::class)
                    ->consumeAdjustment($salesReturn->customer_id, $amount, $salesReturn->id);
                $consumedAdjustment = (float) ($adjResult['consumed'] ?? 0.0);
            }

            $actualCashPayout = max(0.0, round($amount - $consumedAdjustment, 2));

            $auditMsg = "Initiating return settlement of BDT {$amount} via {$method} for Return #{$salesReturn->return_number}.";
            if ($consumedAdjustment > 0) {
                $auditMsg .= " (Offset BDT {$consumedAdjustment} from customer adjustment pool; net payout: BDT {$actualCashPayout})";
            }
            $this->logAuditEvent('REFUND_CREATED', $auditMsg, $salesReturn, $user);

            $refundRecord = $this->salesRepository->createReturnRefund([
                'tenant_id' => $tenantId,
                'sales_return_id' => $salesReturn->id,
                'original_payment_id' => $split['original_payment_id'] ?? null,
                'payment_method' => $method,
                'bank_id' => $bankId,
                'amount' => $amount,
                'reference_no' => $refNo,
                'status' => SalesReturnRefund::STATUS_COMPLETED,
                'processed_by' => $user ? $user->id : null,
                'processed_at' => now(),
            ]);

            $dueReduction = 0.0;
            $excessCredit = 0.0;

            if ($method === SalesReturnRefund::METHOD_ADJUST_DUE) {
                $remainingAdjustment = $amount;
                if ($salesOrder && (float) $salesOrder->due_amount > 0) {
                    $orderDue = (float) $salesOrder->due_amount;
                    $dueAdjustment = min($orderDue, $remainingAdjustment);
                    $newDue = max(0.0, round($orderDue - $dueAdjustment, 2));
                    $this->salesRepository->updateOrder($salesOrder, $this->dueAdjustmentData($salesOrder, $newDue));
                    $remainingAdjustment = round($remainingAdjustment - $dueAdjustment, 2);
                    $dueReduction += $dueAdjustment;
                    $currentOrderDue = $newDue;

                    if ($salesOrder->isEmi() || (float) $salesOrder->emi_remaining_balance > 0) {
                        $newEmiBal = max(0.0, round((float) $salesOrder->emi_remaining_balance - $dueAdjustment, 2));
                        $salesOrder->emi_remaining_balance = $newEmiBal;
                        if ($newEmiBal <= 0) {
                            $salesOrder->emi_next_due_date = null;
                            $salesOrder->emiInstallments()->whereIn('status', [EmiInstallment::STATUS_PENDING, EmiInstallment::STATUS_OVERDUE])
                                ->update(['status' => EmiInstallment::STATUS_CANCELLED]);
                        } else {
                            $adjPool = $dueAdjustment;
                            $futureInsts = $salesOrder->emiInstallments()
                                ->whereIn('status', [EmiInstallment::STATUS_PENDING, EmiInstallment::STATUS_OVERDUE])
                                ->orderBy('installment_number', 'desc')
                                ->get();
                            foreach ($futureInsts as $fInst) {
                                if ($adjPool <= 0) {
                                    break;
                                }
                                $instRemaining = $fInst->remainingAmount();
                                if ($instRemaining <= 0) {
                                    continue;
                                }
                                if ($adjPool >= $instRemaining) {
                                    $fInst->update(['status' => EmiInstallment::STATUS_CANCELLED]);
                                    $adjPool = round($adjPool - $instRemaining, 2);
                                } else {
                                    $fInst->update([
                                        'amount' => round((float) $fInst->amount - $adjPool, 2),
                                    ]);
                                    $adjPool = 0;
                                }
                            }
                            $nextDue = $salesOrder->emiInstallments()
                                ->whereIn('status', [EmiInstallment::STATUS_PENDING, EmiInstallment::STATUS_OVERDUE])
                                ->orderBy('due_date')
                                ->first();
                            $salesOrder->emi_next_due_date = $nextDue ? $nextDue->due_date : null;
                        }
                        $salesOrder->saveQuietly();
                    }

                    if ($salesReturn->customer_id) {
                        $this->crmRepository->createDueTransaction([
                            'tenant_id' => $tenantId,
                            'customer_id' => $salesReturn->customer_id,
                            'amount' => $dueAdjustment,
                            'type' => CustomerDueTransaction::TYPE_ADJUSTMENT,
                            'payment_method' => 'adjustment',
                            'note' => "Due adjusted BDT {$dueAdjustment} on Order #{$salesOrder->order_number} from Return #{$salesReturn->return_number}",
                            'reference_type' => SalesReturn::class,
                            'reference_id' => $salesReturn->id,
                            'created_by' => $user ? $user->id : null,
                        ]);
                    }
                }

                // Tier 2-4: Cascade excess against customer's other outstanding unpaid sales orders, direct due, and store credit
                if ($remainingAdjustment > 0 && $salesReturn->customer_id) {
                    $cascadeResult = app(CascadeReturnExcessCreditAction::class)->execute(
                        $salesReturn,
                        $remainingAdjustment,
                        $salesOrder,
                        $user,
                        false
                    );
                    $dueReduction += $cascadeResult['due_reduction'];
                    $excessCredit += $cascadeResult['excess_store_credit'];
                    $remainingAdjustment = 0.0;
                }
            } elseif ($method === SalesReturnRefund::METHOD_CASH) {
                $session = CashRegisterSession::where('tenant_id', $tenantId)
                    ->where('user_id', $user ? $user->id : auth()->id())
                    ->where('status', 'open')
                    ->first();
                if ($session && $actualCashPayout > 0) {
                    $session->decrement('expected_cash', $actualCashPayout);
                }
            } elseif ($method === SalesReturnRefund::METHOD_STORE_CREDIT && $salesReturn->customer_id) {
                $customer = $this->crmRepository->findById($salesReturn->customer_id);
                if ($customer) {
                    $customer->increment('store_credit_balance', $amount);
                    $this->crmRepository->recordStoreCredit([
                        'tenant_id' => $tenantId,
                        'customer_id' => $customer->id,
                        'type' => StoreCreditTransaction::TYPE_CREDIT,
                        'amount' => $amount,
                        'balance_after' => $customer->store_credit_balance,
                        'reference_type' => SalesReturn::class,
                        'reference_id' => $salesReturn->id,
                        'notes' => "Store credit refund for Return #{$salesReturn->return_number}",
                        'created_by' => $user ? $user->id : null,
                    ]);
                }
            }

            $this->postReturnJournalEntries($salesReturn, $refundRecord, $user, $consumedAdjustment, $dueReduction, $excessCredit);
        }

        $this->salesRepository->updateReturn($salesReturn, [
            'refunded_by' => $user ? $user->id : null,
            'refunded_at' => now(),
        ]);

        $this->logAuditEvent('REFUND_COMPLETED', "Settlement of BDT {$totalRequestedRefund} completed for Return #{$salesReturn->return_number}.", $salesReturn, $user);

        $this->evaluateAndSetCompletionStatus($salesReturn);

        return $this->salesRepository->findReturnById($salesReturn->id);
    }

    /**
     * Reverse a completed sales return refund and restore ledger, customer balances, and return state.
     */
    public function reverseRefund(SalesReturnRefund $refund, string $reason, ?User $user = null): SalesReturn
    {
        $user = $user ?? auth()->user();
        $tenantId = $this->tenantId();

        if ($refund->status !== SalesReturnRefund::STATUS_COMPLETED) {
            throw new RuntimeException("Only completed refunds can be reversed. Current status: {$refund->status}.");
        }

        $salesReturn = $refund->salesReturn;
        if (! $salesReturn) {
            throw new RuntimeException('Associated Sales Return record not found for refund.');
        }

        return DB::transaction(function () use ($refund, $salesReturn, $reason, $user, $tenantId) {
            $amount = (float) $refund->amount;
            $method = $refund->payment_method;

            // 1. Channel-specific unwinding
            if ($method === SalesReturnRefund::METHOD_STORE_CREDIT && $salesReturn->customer_id) {
                $customer = $this->crmRepository->findById($salesReturn->customer_id);
                if ($customer) {
                    if ((float) $customer->store_credit_balance < $amount - 0.0001) {
                        throw new RuntimeException(
                            "Cannot reverse store credit refund: Customer '{$customer->name}' has already utilized the store credit balance (current balance: BDT {$customer->store_credit_balance}, required: BDT {$amount})."
                        );
                    }
                    $customer->decrement('store_credit_balance', $amount);
                    $this->crmRepository->recordStoreCredit([
                        'tenant_id' => $tenantId,
                        'customer_id' => $customer->id,
                        'type' => StoreCreditTransaction::TYPE_DEBIT,
                        'amount' => $amount,
                        'balance_after' => $customer->store_credit_balance,
                        'reference_type' => SalesReturnRefund::class,
                        'reference_id' => $refund->id,
                        'notes' => "Reversal of store credit refund for Return #{$salesReturn->return_number}: {$reason}",
                        'created_by' => $user ? $user->id : null,
                    ]);
                    app(CustomerService::class)->syncCustomerTotals($customer);
                }
            } elseif ($method === SalesReturnRefund::METHOD_CASH) {
                $session = CashRegisterSession::where('tenant_id', $tenantId)
                    ->where('user_id', $user ? $user->id : auth()->id())
                    ->where('status', 'open')
                    ->first();
                if ($session && $amount > 0) {
                    $session->increment('expected_cash', $amount);
                }
            } elseif ($method === SalesReturnRefund::METHOD_ADJUST_DUE) {
                $salesOrder = $salesReturn->salesOrder;
                $remainingReversal = $amount;

                // 1. Unwind payments applied to other orders via RET-ADJ-{return_number}
                $retRef = "RET-ADJ-{$salesReturn->return_number}";
                $linkedPayments = Payment::where('tenant_id', $tenantId)
                    ->where('reference_number', $retRef)
                    ->where('status', Payment::STATUS_COMPLETED)
                    ->orderBy('id', 'desc')
                    ->get();

                foreach ($linkedPayments as $lPay) {
                    if ($remainingReversal <= 0.005) {
                        break;
                    }
                    $payAmt = (float) $lPay->amount;
                    $reversalSlice = min($payAmt, $remainingReversal);

                    $lPay->update(['status' => Payment::STATUS_CANCELLED]);

                    if ($lPay->salesOrder) {
                        $order = $lPay->salesOrder;
                        $order->paid_amount = max(0.0, round((float) $order->paid_amount - $reversalSlice, 2));
                        $order->recalculateDueAndPaymentStatus();
                    }

                    $remainingReversal = round($remainingReversal - $reversalSlice, 2);
                }

                // 2. Unwind original returned sales order due reduction
                if ($remainingReversal > 0.005 && $salesOrder) {
                    $orderReversal = min((float) $salesOrder->total_amount, $remainingReversal);
                    $newDue = round((float) $salesOrder->due_amount + $orderReversal, 2);
                    $this->salesRepository->updateOrder($salesOrder, [
                        'due_amount' => $newDue,
                        'payment_status' => $newDue >= (float) $salesOrder->total_amount ? 'unpaid' : 'partially_paid',
                    ]);
                    $remainingReversal = round($remainingReversal - $orderReversal, 2);
                }

                // 3. Unwind direct opening due reduction if any remainder was applied to due_balance
                if ($remainingReversal > 0.005 && $salesReturn->customer_id) {
                    $customer = $this->crmRepository->findById($salesReturn->customer_id);
                    if ($customer) {
                        $this->crmRepository->adjustCustomerDueWithTransaction(
                            $customer->id,
                            $remainingReversal,
                            "Due adjustment reversed for Return #{$salesReturn->return_number}: {$reason}",
                            $user?->id
                        );
                    }
                }

                if ($salesReturn->customer_id) {
                    $customer = $this->crmRepository->findById($salesReturn->customer_id);
                    if ($customer) {
                        app(CustomerService::class)->syncCustomerTotals($customer);
                    }
                }
            }

            // 2. Accounting GL Reversal
            $reversalVoucher = null;
            if ($refund->voucher_id && $refund->voucher) {
                /** @var ReverseVoucherAction $reverseVoucherAction */
                $reverseVoucherAction = app(ReverseVoucherAction::class);
                $reversalVoucher = $reverseVoucherAction->run($refund->voucher, [
                    'reason' => "Reversal of Refund #{$refund->id} for Return #{$salesReturn->return_number}: {$reason}",
                ]);
            }

            // 3. Mark Refund as Reversed
            $refund->update([
                'status' => SalesReturnRefund::STATUS_REVERSED,
                'reversal_reason' => $reason,
                'reversed_by' => $user ? $user->id : null,
                'reversed_at' => now(),
                'reversal_voucher_id' => $reversalVoucher?->id,
            ]);

            // 4. Restore original sales order status if it was marked refunded
            $salesOrder = $salesReturn->salesOrder;
            if ($salesOrder && in_array($salesOrder->status, [SalesOrder::STATUS_REFUNDED, 'refunded'], true)) {
                $orderPaid = (float) $salesOrder->paid_amount;
                $orderTotal = (float) $salesOrder->total_amount;
                $orderDue = (float) $salesOrder->due_amount;
                $paymentStatus = 'paid';
                if ($orderDue > 0 && $orderPaid > 0) {
                    $paymentStatus = 'partially_paid';
                } elseif ($orderDue >= $orderTotal) {
                    $paymentStatus = 'unpaid';
                }
                $this->salesRepository->updateOrder($salesOrder, [
                    'status' => SalesOrder::STATUS_COMPLETED,
                    'payment_status' => $paymentStatus,
                ]);
            }

            // 5. Evaluate and set return lifecycle status
            $this->evaluateAndSetCompletionStatus($salesReturn);

            // 6. Audit Log
            $this->logAuditEvent(
                'REFUND_REVERSED',
                "Refund #{$refund->id} of BDT {$amount} ({$method}) reversed for Return #{$salesReturn->return_number}. Reason: {$reason}",
                $salesReturn,
                $user
            );

            return $salesReturn->fresh(['refunds.voucher', 'refunds.reversalVoucher', 'customer', 'salesOrder']);
        });
    }

    /**
     * Cancel a return with deterministic stock ledger reversal if stock was posted.
     */
    public function cancelAndReverseReturn(SalesReturn $salesReturn, ?string $reason = null, ?User $user = null): SalesReturn
    {
        $user = $user ?? auth()->user();

        if (in_array($salesReturn->status, [SalesReturn::STATUS_REFUNDED, SalesReturn::STATUS_COMPLETED])) {
            throw new RuntimeException('Refunded or completed returns cannot be hard cancelled. Use formal reversal transactions instead.');
        }

        if ($salesReturn->is_stock_posted && $user && ! $user->hasPermission(SalesReturnPolicy::PERM_OVERRIDE)) {
            throw new RuntimeException("Post-QC return cancellation requires 'returns.override' permission.");
        }

        if ($salesReturn->is_stock_posted) {
            foreach ($salesReturn->items as $item) {
                if ((float) $item->stock_posted_quantity > 0) {
                    $this->inventoryRepository->recordStockMovement([
                        'tenant_id' => $this->tenantId(),
                        'product_id' => $item->product_id,
                        'batch_id' => $item->batch_id,
                        'warehouse_id' => $salesReturn->warehouse_id,
                        'transaction_type' => StockLedger::TYPE_OUT,
                        'reference_type' => SalesReturn::class,
                        'reference_id' => $salesReturn->id,
                        'quantity' => (float) $item->stock_posted_quantity,
                        'unit_cost' => $item->unit_cost,
                        'total_cost' => round((float) $item->stock_posted_quantity * (float) $item->unit_cost, 2),
                        'inventory_method' => strtolower((string) ($item->product?->inventory_method ?? 'fifo')),
                        'transaction_date' => now()->toDateString(),
                        'notes' => "Reversal of Return #{$salesReturn->return_number} Cancellation",
                        'created_by' => $user ? $user->id : null,
                    ]);

                    if ($item->batch_id) {
                        $this->inventoryRepository->incrementBatchQuantity($item->batch_id, -((float) $item->stock_posted_quantity));
                    }
                }
            }
        }

        $this->salesRepository->updateReturn($salesReturn, [
            'status' => SalesReturn::STATUS_CANCELLED,
            'staff_note' => trim(($salesReturn->staff_note ?? '')."\nCancelled reason: ".($reason ?? 'User cancelled')),
            'cancelled_by' => $user ? $user->id : null,
            'cancelled_at' => now(),
        ]);

        $this->logAuditEvent('RETURN_CANCELLED', "Return #{$salesReturn->return_number} was cancelled.", $salesReturn, $user);
        $this->logAuditEvent('RETURN_REVERSED', "Reversal transactions executed for Return #{$salesReturn->return_number}.", $salesReturn, $user);

        return $this->salesRepository->findReturnById($salesReturn->id);
    }

    /**
     * Calculate pro-rata return allocation including tax, discount adjustments, and restocking fees.
     *
     * @return array{subtotal: float, discount_deduction: float, tax_adjustment: float, restocking_fee: float, net_return_amount: float, items: array<int, array<string, mixed>>}
     */
    protected function calculateReturnAllocation(SalesOrder $order, array $itemsData, float $restockingFee = 0.0): array
    {
        $subtotal = 0.0;
        $totalDiscountDeduction = 0.0;
        $totalTaxAdjustment = 0.0;
        $processedItems = [];

        $orderSubtotal = (float) ($order->subtotal > 0 ? $order->subtotal : $order->items->sum(fn ($i) => $i->quantity * $i->unit_price));
        $orderLevelDiscount = (float) ($order->discount_amount ?? 0.0);
        $couponDiscount = (float) ($order->coupon_discount ?? 0.0);
        $globalOrderDiscount = round($orderLevelDiscount + $couponDiscount, 2);

        foreach ($itemsData as $itemData) {
            $orderItemId = $itemData['sales_order_item_id'] ?? null;
            $returnQty = (float) ($itemData['return_quantity'] ?? 0.0);

            if (! $orderItemId || $returnQty <= 0) {
                continue;
            }

            /** @var SalesOrderItem|null $orderItem */
            $orderItem = $order->items->firstWhere('id', $orderItemId);
            if (! $orderItem) {
                throw new RuntimeException("Invalid Sales Order Item ID: {$orderItemId}");
            }

            $previouslyReturnedQty = $this->salesRepository->sumReturnedQuantityForItem($orderItem->id);

            $maxReturnableQty = (float) ($orderItem->delivered_quantity ?? $orderItem->quantity) - $previouslyReturnedQty;
            if ($returnQty > $maxReturnableQty + 0.0001) {
                $productName = $orderItem->product ? $orderItem->product->name : $orderItemId;
                throw new RuntimeException("Requested return quantity ({$returnQty}) exceeds max returnable quantity ({$maxReturnableQty}) for item '{$productName}'.");
            }

            $lineRawSubtotal = round($returnQty * (float) $orderItem->unit_price, 2);

            // 1. Pro-rated Line-item Specific Discount (Item-level discount)
            $itemSoldQty = max(1.0, (float) $orderItem->quantity);
            $itemTotalDiscount = (float) ($orderItem->discount_amount ?? 0.0);
            $lineItemDiscount = round(($returnQty / $itemSoldQty) * $itemTotalDiscount, 2);

            // 2. Pro-rated Global Order & Coupon Discount (Order-level + Coupon)
            $globalDiscountShare = 0.0;
            if ($orderSubtotal > 0 && $globalOrderDiscount > 0) {
                $globalDiscountShare = round(($lineRawSubtotal / $orderSubtotal) * $globalOrderDiscount, 2);
            }

            $lineTotalDiscount = round($lineItemDiscount + $globalDiscountShare, 2);
            $lineNetTotal = max(0.0, round($lineRawSubtotal - $lineTotalDiscount, 2));

            // Pro-rated Tax calculation
            $itemTotalTax = (float) ($orderItem->tax_amount ?? 0.0);
            $lineItemTax = 0.0;
            if ($itemTotalTax > 0) {
                $lineItemTax = round(($returnQty / $itemSoldQty) * $itemTotalTax, 2);
            } elseif ((float) ($orderItem->tax_rate ?? 0.0) > 0) {
                $lineItemTax = round($lineNetTotal * ((float) $orderItem->tax_rate / 100), 2);
            } elseif ((float) ($order->tax_amount ?? 0.0) > 0 && $orderSubtotal > 0) {
                $lineItemTax = round(($lineNetTotal / max(1.0, (float) ($order->taxable_amount ?: $orderSubtotal))) * (float) $order->tax_amount, 2);
            }

            $subtotal += $lineRawSubtotal;
            $totalDiscountDeduction += $lineTotalDiscount;
            $totalTaxAdjustment += $lineItemTax;

            $rawSerials = trim((string) ($itemData['serial_imei'] ?? $orderItem->serial_imei ?? ''));
            $allocatedSerials = null;
            if ($rawSerials !== '') {
                $serialsArray = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $rawSerials))));
                if (! empty($serialsArray)) {
                    $sliceCount = (int) ceil($returnQty);
                    if (count($serialsArray) > $sliceCount) {
                        $allocatedSerials = implode(', ', array_slice($serialsArray, 0, $sliceCount));
                    } else {
                        $allocatedSerials = implode(', ', $serialsArray);
                    }
                }
            }

            // Resolve batch_id intelligently across serials, order item batch_numbers, and fallback
            $resolvedBatchId = $itemData['batch_id'] ?? null;
            if (! $resolvedBatchId && ! empty($allocatedSerials)) {
                $retSerials = array_values(array_filter(array_map('trim', explode(',', $allocatedSerials))));
                if (! empty($retSerials)) {
                    $resolvedBatchId = ProductSerial::where('product_id', $orderItem->product_id)
                        ->whereIn('serial_number', $retSerials)
                        ->whereNotNull('batch_id')
                        ->value('batch_id');
                }
            }
            if (! $resolvedBatchId && ! empty($orderItem->batch_numbers)) {
                $bNums = is_array($orderItem->batch_numbers) ? $orderItem->batch_numbers : json_decode((string) $orderItem->batch_numbers, true);
                if (is_array($bNums) && ! empty($bNums)) {
                    $cleanBNums = array_values(array_filter(array_map('trim', $bNums)));
                    if (! empty($cleanBNums)) {
                        $resolvedBatchId = Batch::where('product_id', $orderItem->product_id)
                            ->whereIn('batch_number', $cleanBNums)
                            ->orderBy('id', 'desc')
                            ->value('id');
                    }
                }
            }
            if (! $resolvedBatchId && isset($orderItem->batch_id)) {
                $resolvedBatchId = $orderItem->batch_id;
            }

            $processedItems[] = [
                'sales_order_item_id' => $orderItem->id,
                'product_id' => $orderItem->product_id,
                'product_variant_id' => $orderItem->variant_id ?? $orderItem->product_variant_id ?? null,
                'batch_id' => $resolvedBatchId,
                'unit_price' => (float) $orderItem->unit_price,
                'unit_cost' => (float) ($orderItem->unit_cost ?? $orderItem->product->cost_price ?? 0.0),
                'return_quantity' => $returnQty,
                'discount_amount' => $lineTotalDiscount,
                'tax_amount' => $lineItemTax,
                'line_total' => max(0.0, round($lineNetTotal + $lineItemTax, 2)),
                'settlement_type' => $itemData['settlement_type'] ?? SalesReturnItem::SETTLEMENT_REFUND,
                'condition' => $itemData['condition'] ?? SalesReturnItem::CONDITION_SELLABLE,
                'disposition' => $itemData['disposition'] ?? SalesReturnItem::DISPOSITION_RESTORE_TO_STOCK,
                'serial_imei' => $allocatedSerials,
                'return_reason' => $itemData['return_reason'] ?? 'Customer Return',
            ];
        }

        $netReturnAmount = max(0.0, round(($subtotal - $totalDiscountDeduction + $totalTaxAdjustment) - $restockingFee, 2));

        return [
            'subtotal' => round($subtotal, 2),
            'discount_deduction' => round($totalDiscountDeduction, 2),
            'tax_adjustment' => round($totalTaxAdjustment, 2),
            'restocking_fee' => round($restockingFee, 2),
            'net_return_amount' => round($netReturnAmount, 2),
            'items' => $processedItems,
        ];
    }

    /**
     * Evaluate strict 4-point completion criteria before marking return as Completed.
     */
    protected function evaluateAndSetCompletionStatus(SalesReturn $salesReturn): void
    {
        $salesReturn->refresh();
        $items = $salesReturn->items;

        $allReceived = $items->every(fn ($i) => abs((float) $i->received_quantity - (float) $i->return_quantity) < 0.0001);
        $allInspected = $items->every(fn ($i) => abs((float) $i->inspected_quantity - (float) $i->return_quantity) < 0.0001);
        $allPosted = (bool) $salesReturn->is_stock_posted;

        $totalRefunded = $this->salesRepository->sumCompletedRefundAmount($salesReturn->id);
        $hasReplacement = ! empty($salesReturn->replacement_sales_order_id);
        $settlementCompleted = ($totalRefunded >= (float) $salesReturn->net_return_amount - 0.01) || $hasReplacement;

        if ($allReceived && $allInspected && $allPosted && $settlementCompleted) {
            $this->salesRepository->updateReturn($salesReturn, ['status' => SalesReturn::STATUS_COMPLETED]);

            // If this return covers the full original order (or all items returned), update sales order status
            $salesOrder = $salesReturn->salesOrder;
            if ($salesOrder) {
                $orderItems = $salesOrder->items;
                $allOrderItemsReturned = true;
                foreach ($orderItems as $oItem) {
                    $returnedQty = $this->salesRepository->sumReturnedQuantityForItem($oItem->id);
                    if ($returnedQty < (float) $oItem->quantity - 0.0001) {
                        $allOrderItemsReturned = false;
                        break;
                    }
                }
                if ($allOrderItemsReturned) {
                    $this->salesRepository->updateOrder($salesOrder, [
                        'status' => SalesOrder::STATUS_REFUNDED,
                        'payment_status' => 'refunded',
                    ]);
                }
            }
        } elseif ($totalRefunded > 0) {
            $this->salesRepository->updateReturn($salesReturn, ['status' => SalesReturn::STATUS_PARTIALLY_REFUNDED]);
        } else {
            // No completed refunds remaining: restore status based on lifecycle progress
            if ($allInspected || $allPosted) {
                $this->salesRepository->updateReturn($salesReturn, [
                    'status' => SalesReturn::STATUS_INSPECTED,
                    'refunded_at' => null,
                    'refunded_by' => null,
                ]);
            } elseif ($allReceived) {
                $this->salesRepository->updateReturn($salesReturn, [
                    'status' => SalesReturn::STATUS_RECEIVED,
                    'refunded_at' => null,
                    'refunded_by' => null,
                ]);
            }
        }
    }

    /**
     * Post a double-entry refund voucher through the Accounting module boundary.
     *
     * @throws RuntimeException when the journal is unbalanced (defense).
     */
    public function postReturnJournalEntries(
        SalesReturn $salesReturn,
        SalesReturnRefund $refundRecord,
        ?User $user = null,
        float $consumedAdjustment = 0.0,
        float $dueReduction = 0.0,
        float $excessCredit = 0.0
    ): void {
        $tenantId = $this->tenantId();
        $amount = (float) $refundRecord->amount;
        $consumedAdjustment = max(0.0, min($amount, round((float) $consumedAdjustment, 2)));
        $payoutAmount = max(0.0, round($amount - $consumedAdjustment, 2));

        if ($amount <= 0) {
            return;
        }

        $salesAccount = $this->accountingRepository->findAccountByCode('SALES_RET001')
            ?? $this->accountingRepository->findAccountByNameLike('Sales Return', 'income')
            ?? $this->accountingRepository->findAccountByCode('SALES001')
            ?? $this->accountingRepository->findAccountByNameLike('Sales', 'income');

        $receivableAccount = $this->accountingRepository->findAccountByCode('REC001')
            ?? $this->accountingRepository->findAccountByNameLike('Receivable', 'asset');

        // Look for store credit liability account
        $storeCreditAccount = $this->accountingRepository->findOrCreateStoreCreditAccount($tenantId);

        $creditAccount = null;
        if ($refundRecord->payment_method === SalesReturnRefund::METHOD_ADJUST_DUE) {
            $creditAccount = $receivableAccount;
        } elseif ($refundRecord->payment_method === SalesReturnRefund::METHOD_STORE_CREDIT) {
            $creditAccount = $storeCreditAccount;
        } elseif ($refundRecord->bank_id || in_array($refundRecord->payment_method, ['bank', 'bank_transfer', 'bkash', 'nagad', 'rocket'])) {
            $creditAccount = $this->accountingRepository->findAccountByCode('BANK001')
                ?? $this->accountingRepository->findAccountByNameLike('Bank', 'asset');
        }

        if (! $creditAccount) {
            $creditAccount = $this->accountingRepository->findAccountByCode('CASH001')
                ?? $this->accountingRepository->findAccountByNameLike('Cash', 'asset');
        }

        if (! $storeCreditAccount) {
            $storeCreditAccount = $creditAccount;
        }
        if (! $receivableAccount) {
            $receivableAccount = $creditAccount;
        }

        if (! $salesAccount) {
            Log::warning("SalesReturnService: Sales ledger account not configured for return #{$salesReturn->return_number}; refund voucher skipped.");

            return;
        }

        $pdiffAccount = null;
        if ($consumedAdjustment > 0) {
            $pdiffAccount = $this->accountingRepository->findAccountByCode('PDIFF001')
                ?? $this->accountingRepository->findAccountByNameLike('Payment Difference', 'expense');
            if (! $pdiffAccount) {
                $salesAcctService = app(SalesAccountingService::class);
                $accounts = $salesAcctService->getLedgerAccounts($tenantId);
                $pdiffAccount = $accounts['payment_difference'] ?? null;
            }
        }

        // Tax reversal calculation
        $taxPayableAccount = $this->accountingRepository->findOrCreateTaxPayableAccount($tenantId);

        $taxPortion = 0.0;
        if ($taxPayableAccount && (float) $salesReturn->tax_adjustment > 0 && (float) $salesReturn->net_return_amount > 0) {
            // Proportional tax adjustment for this refund
            $taxPortion = round(min(
                (float) $salesReturn->tax_adjustment,
                $amount * ((float) $salesReturn->tax_adjustment / (float) $salesReturn->net_return_amount)
            ), 2);
        }

        $revenueReversalAmount = max(0.0, round($amount - $taxPortion, 2));

        $narration = "Sales Return Settlement for #{$salesReturn->return_number} via {$refundRecord->payment_method}";
        if ($consumedAdjustment > 0) {
            $narration .= " (Adj Offset: {$consumedAdjustment}, Payout: {$payoutAmount})";
        }

        $voucherData = [
            'voucher_number' => $this->accountingRepository->generateVoucherNumber('payment'),
            'voucher_type' => 'payment',
            'voucher_date' => now()->toDateString(),
            'total_amount' => number_format($amount, 2, '.', ''),
            'narration' => $narration,
            'reference_number' => $salesReturn->return_number,
            'status' => 'posted',
            'posted_at' => now(),
            'posted_by' => $user ? $user->id : null,
            'created_by' => $user ? $user->id : null,
        ];

        // 1. Debit entries (Revenue Reversal and Tax Reversal)
        $entriesData = [];
        if ($revenueReversalAmount > 0) {
            $entriesData[] = [
                'ledger_account_id' => $salesAccount->id,
                'entry_type' => 'debit',
                'amount' => $revenueReversalAmount,
                'description' => "Sales Revenue Reversal for #{$salesReturn->return_number}",
            ];
        }
        if ($taxPortion > 0 && $taxPayableAccount) {
            $entriesData[] = [
                'ledger_account_id' => $taxPayableAccount->id,
                'entry_type' => 'debit',
                'amount' => $taxPortion,
                'description' => "Tax Payable Reversal for #{$salesReturn->return_number}",
            ];
        }

        // 2. Credit entries
        if (in_array($refundRecord->payment_method, [SalesReturnRefund::METHOD_ADJUST_DUE, SalesReturnRefund::METHOD_EXCHANGE, 'exchange'], true)) {
            if ($refundRecord->payment_method === SalesReturnRefund::METHOD_EXCHANGE || $refundRecord->payment_method === 'exchange') {
                $entriesData[] = [
                    'ledger_account_id' => ($storeCreditAccount ?? $receivableAccount ?? $creditAccount)->id,
                    'entry_type' => 'credit',
                    'amount' => $amount,
                    'description' => "Store Credit Exchange Offset for Return #{$salesReturn->return_number}",
                ];
            } elseif ($dueReduction > 0 && $excessCredit > 0 && $receivableAccount && $storeCreditAccount) {
                $entriesData[] = [
                    'ledger_account_id' => $receivableAccount->id,
                    'entry_type' => 'credit',
                    'amount' => $dueReduction,
                    'description' => "Accounts Receivable Due Offset for #{$salesReturn->return_number}",
                ];
                $entriesData[] = [
                    'ledger_account_id' => $storeCreditAccount->id,
                    'entry_type' => 'credit',
                    'amount' => $excessCredit,
                    'description' => "Store Credit Liability for Excess Return for #{$salesReturn->return_number}",
                ];
            } elseif ($excessCredit > 0 && $storeCreditAccount) {
                $entriesData[] = [
                    'ledger_account_id' => $storeCreditAccount->id,
                    'entry_type' => 'credit',
                    'amount' => $amount,
                    'description' => "Store Credit Liability for Return #{$salesReturn->return_number}",
                ];
            } else {
                $entriesData[] = [
                    'ledger_account_id' => ($receivableAccount ?? $creditAccount)->id,
                    'entry_type' => 'credit',
                    'amount' => $amount,
                    'description' => "Accounts Receivable Due Reduction for #{$salesReturn->return_number}",
                ];
            }
        } elseif ($refundRecord->payment_method === SalesReturnRefund::METHOD_STORE_CREDIT) {
            $entriesData[] = [
                'ledger_account_id' => ($storeCreditAccount ?? $creditAccount)->id,
                'entry_type' => 'credit',
                'amount' => $amount,
                'description' => "Store Credit Liability for Return #{$salesReturn->return_number}",
            ];
        } else {
            // Cash / Bank / Mobile Wallet
            if ($consumedAdjustment > 0 && $pdiffAccount) {
                $entriesData[] = [
                    'ledger_account_id' => $pdiffAccount->id,
                    'entry_type' => 'credit',
                    'amount' => $consumedAdjustment,
                    'description' => "Payment Difference Offset for #{$salesReturn->return_number}",
                ];
            }
            if ($payoutAmount > 0 && $creditAccount) {
                $entriesData[] = [
                    'ledger_account_id' => $creditAccount->id,
                    'entry_type' => 'credit',
                    'amount' => $payoutAmount,
                    'description' => "Refund Payout via {$refundRecord->payment_method} for #{$salesReturn->return_number}",
                ];
            } elseif ($consumedAdjustment > 0 && ! $pdiffAccount && $creditAccount) {
                $entriesData[] = [
                    'ledger_account_id' => $creditAccount->id,
                    'entry_type' => 'credit',
                    'amount' => $amount,
                    'description' => "Refund Payout for #{$salesReturn->return_number}",
                ];
            }
        }

        // Verify Double-Entry Balance Invariant: Debit == Credit in minor units (cents)
        $totalDebitCents = 0;
        $totalCreditCents = 0;
        foreach ($entriesData as $e) {
            $c = (int) round(((float) $e['amount']) * 100);
            if ($e['entry_type'] === 'debit') {
                $totalDebitCents += $c;
            } else {
                $totalCreditCents += $c;
            }
        }

        if ($totalDebitCents !== $totalCreditCents) {
            throw new RuntimeException(
                "Accounting integrity violation: Total Debit ({$totalDebitCents}) does not equal Total Credit ({$totalCreditCents}) for return #{$salesReturn->return_number}."
            );
        }

        $voucher = $this->accountingRepository->createVoucherWithEntries($voucherData, $entriesData);
        if ($voucher && $refundRecord->exists && Schema::hasColumn('sales_return_refunds', 'voucher_id')) {
            $refundRecord->update(['voucher_id' => $voucher->id]);
        }
    }

    /**
     * Post inventory restoration and COGS reversal when QC restores products to stock.
     */
    protected function postRestockJournalEntries(SalesReturn $salesReturn, float $totalRestockCost, ?User $user = null): void
    {
        $tenantId = $this->tenantId();
        $totalRestockCost = round($totalRestockCost, 2);

        if ($totalRestockCost <= 0) {
            return;
        }

        $invAccount = $this->accountingRepository->findAccountByCode('INV001')
            ?? $this->accountingRepository->findAccountByNameLike('Inventory', 'asset');

        $cogsAccount = $this->accountingRepository->findAccountByCode('COGS001')
            ?? $this->accountingRepository->findAccountByNameLike('Cost of Goods Sold', 'expense')
            ?? $this->accountingRepository->findAccountByNameLike('COGS', 'expense');

        if (! $invAccount || ! $cogsAccount) {
            Log::warning("SalesReturnService: Inventory/COGS accounts not found; restock voucher skipped for Return #{$salesReturn->return_number}.");

            return;
        }

        $voucherData = [
            'voucher_number' => $this->accountingRepository->generateVoucherNumber('journal'),
            'voucher_type' => 'journal',
            'voucher_date' => now()->toDateString(),
            'total_amount' => number_format($totalRestockCost, 2, '.', ''),
            'narration' => "Inventory Restocked & COGS Reversal for Return #{$salesReturn->return_number}",
            'reference_number' => $salesReturn->return_number.'-RESTOCK',
            'status' => 'posted',
            'posted_at' => now(),
            'posted_by' => $user ? $user->id : null,
            'created_by' => $user ? $user->id : null,
        ];

        $entriesData = [
            [
                'ledger_account_id' => $invAccount->id,
                'entry_type' => 'debit',
                'amount' => $totalRestockCost,
                'description' => "Inventory Restored (Asset Increase) for Return #{$salesReturn->return_number}",
            ],
            [
                'ledger_account_id' => $cogsAccount->id,
                'entry_type' => 'credit',
                'amount' => $totalRestockCost,
                'description' => "COGS Expense Reversal for Return #{$salesReturn->return_number}",
            ],
        ];

        $voucher = $this->accountingRepository->createVoucherWithEntries($voucherData, $entriesData);
        if ($voucher && $salesReturn->exists && Schema::hasColumn('sales_returns', 'restock_voucher_id')) {
            $salesReturn->update(['restock_voucher_id' => $voucher->id]);
        }
    }

    /**
     * Build the sales-order update payload for a due adjustment.
     */
    protected function dueAdjustmentData(SalesOrder $salesOrder, float $newDue): array
    {
        $data = ['due_amount' => $newDue];

        if ($newDue <= 0.0001) {
            if ((float) $salesOrder->paid_amount > 0) {
                $data['payment_status'] = 'paid';
            } else {
                $data['payment_status'] = 'refunded';
            }
        } elseif ($newDue < (float) $salesOrder->total_amount) {
            $data['payment_status'] = ((float) $salesOrder->paid_amount > 0) ? 'partial' : 'pending';
        }

        return $data;
    }

    /**
     * Generate the next sequential return number.
     */
    protected function nextReturnNumber(): string
    {
        $year = date('Y');
        $latestCount = $this->salesRepository->countReturnsInYear($year);

        return 'SR-'.$year.'-'.str_pad((string) ($latestCount + 1), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Validate full Quantity Invariant: 0 <= stock_posted <= inspected <= received <= return
     */
    protected function validateQuantityInvariants(float $posted, float $inspected, float $received, float $return): void
    {
        if ($posted < 0 || $inspected < 0 || $received < 0 || $return < 0) {
            throw new RuntimeException('Quantities cannot be negative.');
        }
        if ($posted > $inspected + 0.0001) {
            throw new RuntimeException("Stock posted quantity ({$posted}) cannot exceed inspected quantity ({$inspected}).");
        }
        if ($inspected > $received + 0.0001) {
            throw new RuntimeException("Inspected quantity ({$inspected}) cannot exceed received quantity ({$received}).");
        }
        if ($received > $return + 0.0001) {
            throw new RuntimeException("Received quantity ({$received}) cannot exceed return quantity ({$return}).");
        }
    }

    /**
     * Internal helper to record system audit logs.
     */
    protected function logAuditEvent(string $action, string $description, SalesReturn $salesReturn, ?User $user = null): void
    {
        try {
            AuditLog::log(
                $action,
                SalesReturn::class,
                $salesReturn->id,
                $salesReturn->return_number,
                ['status' => $salesReturn->getOriginal('status')],
                ['status' => $salesReturn->status],
                $description
            );
        } catch (Exception $e) {
            Log::warning("SalesReturnService: Audit log write failed for {$action}: ".$e->getMessage());
        }
    }

    protected function tenantId(): ?string
    {
        return function_exists('tenant') ? tenant('id') : null;
    }
}
