<?php

namespace App\Modules\Purchase\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Models\CashRegisterSession;
use App\Modules\Accounting\Services\CashRegisterSessionService;
use App\Modules\Banking\Models\Bank;
use App\Modules\Product\Models\ProductVariant;
use App\Modules\Purchase\Actions\CreateSupplierAction;
use App\Modules\Purchase\Actions\DeleteSupplierAction;
use App\Modules\Purchase\Actions\ListSuppliersAction;
use App\Modules\Purchase\Actions\UpdateSupplierAction;
use App\Modules\Purchase\Dtos\CreateSupplierDto;
use App\Modules\Purchase\Dtos\UpdateSupplierDto;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Models\PurchaseOrderItem;
use App\Modules\Purchase\Models\PurchaseOrderPayment;
use App\Modules\Purchase\Models\PurchaseOrderRefund;
use App\Modules\Purchase\Models\Supplier;
use App\Modules\Purchase\Models\SupplierCommunicationLog;
use App\Modules\Sales\Models\Payment;
use App\Modules\Settings\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class SupplierController extends Controller
{
    protected function buildSupplierProductRecordsQuery(Supplier $supplier, ?string $fromDate = null, ?string $toDate = null)
    {
        return PurchaseOrderItem::query()
            ->selectRaw('
                purchase_order_items.product_id,
                purchase_order_items.variant_id,
                products.name as product_name,
                products.sku as product_sku,
                SUM(COALESCE(purchase_order_items.quantity, 0)) as total_ordered_qty,
                SUM(COALESCE(purchase_order_items.received_quantity, 0)) as total_received_qty,
                SUM(COALESCE(purchase_order_items.total_amount, 0)) as total_purchase_amount,
                MAX(purchase_orders.order_date) as last_purchase_date
            ')
            ->join('purchase_orders', 'purchase_orders.id', '=', 'purchase_order_items.purchase_order_id')
            ->join('products', 'products.id', '=', 'purchase_order_items.product_id')
            ->whereNull('purchase_orders.deleted_at')
            ->where('purchase_orders.supplier_id', $supplier->id)
            ->whereIn('purchase_orders.status', ['received', 'partially_received'])
            ->when($fromDate, fn ($q) => $q->whereDate('purchase_orders.order_date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('purchase_orders.order_date', '<=', $toDate))
            ->groupBy('purchase_order_items.product_id', 'purchase_order_items.variant_id', 'products.name', 'products.sku')
            ->orderByDesc('total_purchase_amount');
    }

    protected function addVariantLabelsToProductRecords($records): void
    {
        $variantIds = $records->pluck('variant_id')->filter()->unique()->values();

        if ($variantIds->isEmpty()) {
            return;
        }

        $variants = ProductVariant::with(['attributeValues.attribute'])
            ->whereIn('id', $variantIds)
            ->get()
            ->keyBy('id');

        $records->each(function ($record) use ($variants) {
            $variant = $variants->get($record->variant_id);

            if (! $variant) {
                $record->variant_label = null;

                return;
            }

            $attributeLabel = $variant->attributeValues
                ->map(function ($value) {
                    $attributeName = $value->attribute->name ?? '';
                    $displayValue = $value->display_value ?: $value->value;

                    return $attributeName !== '' ? "{$attributeName}: {$displayValue}" : $displayValue;
                })
                ->filter()
                ->implode(' / ');

            $record->variant_label = $variant->name ?: $attributeLabel ?: $variant->sku;
        });
    }

    public function index(Request $request, ListSuppliersAction $action)
    {
        $data = $action->run($request);

        return view('suppliers.index', $data);
    }

    public function create()
    {
        return view('suppliers.create');
    }

    public function store(Request $request, ?CreateSupplierAction $action = null)
    {
        $action = $action ?? app(CreateSupplierAction::class);
        $validated = $request->validate($action->rules(), $action->messages());
        if ($request->has('is_active')) {
            $validated['is_active'] = $request->boolean('is_active');
        }
        $dto = CreateSupplierDto::fromArray($validated);
        $supplier = $action->run($dto);

        return $action->htmlResponse($supplier);
    }

    public function show(Supplier $supplier)
    {
        $fromDate = request('from_date');
        $toDate = request('to_date');

        $supplier->load([
            'communicationLogs' => function ($q) {
                $q->with('creator')->orderBy('sent_at', 'desc')->orderBy('created_at', 'desc')->limit(50);
            },
        ]);

        // Calculate actual balance due via model encapsulation
        $actualBalanceDue = $supplier->calculateTotalDue();

        // Calculate total purchases and total paid in a single consolidated aggregate query
        $purchaseStats = PurchaseOrder::query()->where('supplier_id', $supplier->id)
            ->whereIn('status', [PurchaseOrder::STATUS_RECEIVED, PurchaseOrder::STATUS_PARTIALLY_RECEIVED])
            ->selectRaw('COALESCE(SUM(total_amount), 0) as total_purchases, COALESCE(SUM(paid_amount), 0) as total_paid')
            ->first();
        $totalPurchases = (float) ($purchaseStats->total_purchases ?? 0);
        $totalPaid = (float) ($purchaseStats->total_paid ?? 0);

        // Get due purchase orders directly filtered in SQL (eliminates in-memory N+1 recalculation)
        $duePurchaseOrders = PurchaseOrder::query()->where('supplier_id', $supplier->id)
            ->whereIn('status', [PurchaseOrder::STATUS_RECEIVED, PurchaseOrder::STATUS_PARTIALLY_RECEIVED])
            ->where('due_amount', '>', 0)
            ->with(['warehouse', 'items.product'])
            ->orderBy('order_date', 'desc')
            ->get();

        // All purchase orders for the Orders tab
        $allPurchaseOrders = PurchaseOrder::query()->where('supplier_id', $supplier->id)
            ->with(['warehouse', 'payments'])
            ->orderBy('order_date', 'desc')
            ->paginate(50, ['*'], 'orders_page');

        // All payments for the Payments tab
        $allPayments = PurchaseOrderPayment::whereHas('purchaseOrder', function ($q) use ($supplier) {
            $q->where('supplier_id', $supplier->id);
        })
            ->with(['purchaseOrder'])
            ->orderBy('paid_at', 'desc')
            ->paginate(50, ['*'], 'payments_page');

        $productPurchaseRecords = $this->buildSupplierProductRecordsQuery($supplier, $fromDate, $toDate)->get();
        $this->addVariantLabelsToProductRecords($productPurchaseRecords);

        $supplierProductSummary = [
            'distinct_products' => $productPurchaseRecords->pluck('product_id')->unique()->count(),
            'total_ordered_qty' => (float) $productPurchaseRecords->sum('total_ordered_qty'),
            'total_received_qty' => (float) $productPurchaseRecords->sum('total_received_qty'),
            'total_purchase_amount' => (float) $productPurchaseRecords->sum('total_purchase_amount'),
        ];

        $banks = Bank::query()->where('is_active', true)->orderBy('name')->get();

        return view('suppliers.show', compact(
            'supplier',
            'actualBalanceDue',
            'totalPurchases',
            'totalPaid',
            'duePurchaseOrders',
            'allPurchaseOrders',
            'allPayments',
            'banks',
            'productPurchaseRecords',
            'supplierProductSummary',
            'fromDate',
            'toDate'
        ));
    }

    public function exportProductRecords(Request $request, Supplier $supplier)
    {
        $fromDate = $request->query('from_date');
        $toDate = $request->query('to_date');
        $records = $this->buildSupplierProductRecordsQuery($supplier, $fromDate, $toDate)->get();

        $fileName = 'supplier_product_records_'.$supplier->id.'_'.now()->format('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($records) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Product', 'SKU', 'Total Ordered Qty', 'Total Received Qty', 'Total Purchase Amount', 'Last Purchase Date']);
            foreach ($records as $record) {
                fputcsv($out, [
                    $record->product_name,
                    $record->product_sku,
                    (float) ($record->total_ordered_qty ?? 0),
                    (float) ($record->total_received_qty ?? 0),
                    (float) ($record->total_purchase_amount ?? 0),
                    $record->last_purchase_date,
                ]);
            }
            fclose($out);
        }, $fileName, [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * Make payment for supplier (can pay multiple purchase orders at once).
     */
    public function makePayment(Request $request, Supplier $supplier)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => ['required', Rule::in(['cash', 'card', 'bkash', 'nagad', 'rocket', 'bank_transfer', 'cheque'])],
            'payment_bank_id' => 'nullable|exists:banks,id',
            'reference_number' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
            'purchase_order_ids' => 'nullable|array',
            'purchase_order_ids.*' => 'exists:purchase_orders,id',
        ]);

        try {
            app('db')->beginTransaction();

            // Get total due amount for this supplier
            $totalDue = (float) $supplier->calculateTotalDue();

            if ($totalDue <= 0) {
                app('db')->rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'No outstanding balance for this supplier',
                ], 400);
            }

            // Validate payment amount doesn't exceed total due
            if ($validated['amount'] > $totalDue) {
                app('db')->rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'Payment amount cannot exceed total due amount: '.number_format($totalDue, 2).' '.Setting::getValue('currency', 'BDT'),
                ], 400);
            }

            $amount = (float) $validated['amount'];
            $method = (string) $validated['payment_method'];
            $currency = (string) Setting::getValue('currency', 'BDT');

            // Enforce fund source before any PO payment rows are created.
            if ($method === 'cash') {
                $cashAvailability = $this->resolveCashAvailableForSupplierPayment();
                $cashBalance = (float) ($cashAvailability['available'] ?? 0);
                if ($cashBalance < $amount) {
                    app('db')->rollBack();

                    return response()->json([
                        'success' => false,
                        'message' => 'Insufficient cash balance. Available: '.number_format($cashBalance, 2).' '.$currency,
                    ], 400);
                }
                if (($cashAvailability['source'] ?? '') === 'store') {
                    Setting::setValue('store_cash_balance', (string) ($cashBalance - $amount), 'float', 'store', 'Store cash on hand');
                }
            } else {
                $bankId = (int) ($validated['payment_bank_id'] ?? 0);
                if ($bankId <= 0) {
                    app('db')->rollBack();

                    return response()->json([
                        'success' => false,
                        'message' => 'Please select a bank account for this payment method.',
                    ], 422);
                }

                $bank = Bank::query()->where('is_active', true)->lockForUpdate()->find($bankId);
                if (! $bank) {
                    app('db')->rollBack();

                    return response()->json([
                        'success' => false,
                        'message' => 'Selected bank account is not available.',
                    ], 404);
                }

                $bankBalance = (float) ($bank->opening_balance ?? 0);
                if ($bankBalance < $amount) {
                    app('db')->rollBack();

                    return response()->json([
                        'success' => false,
                        'message' => 'Insufficient bank balance in '.$bank->name.'. Available: '.number_format($bankBalance, 2).' '.$currency,
                    ], 400);
                }

                $bank->decrement('opening_balance', $amount);
            }

            $remainingPayment = $validated['amount'];
            $paidOrders = [];

            // If specific purchase orders are provided, pay those first
            if (! empty($validated['purchase_order_ids'])) {
                $ordersToPay = PurchaseOrder::query()->where('supplier_id', $supplier->id)
                    ->whereIn('status', [PurchaseOrder::STATUS_RECEIVED, PurchaseOrder::STATUS_PARTIALLY_RECEIVED])
                    ->where('due_amount', '>', 0)
                    ->whereIn('id', $validated['purchase_order_ids'])
                    ->orderBy('order_date', 'asc') // Pay oldest first
                    ->get();

                foreach ($ordersToPay as $order) {
                    if ($remainingPayment <= 0) {
                        break;
                    }

                    $order->calculateTotals();
                    $order->refresh();

                    if ($order->due_amount > 0) {
                        $paymentAmount = min($remainingPayment, $order->due_amount);

                        // Create PurchaseOrderPayment record to track payment in cash register
                        PurchaseOrderPayment::query()->create([
                            'tenant_id' => tenant('id'),
                            'purchase_order_id' => $order->id,
                            'payment_method' => $validated['payment_method'],
                            'amount' => $paymentAmount,
                            'status' => PurchaseOrderPayment::STATUS_COMPLETED,
                            'reference_number' => $validated['reference_number'] ?? null,
                            'notes' => $validated['notes'] ?? null,
                            'paid_at' => now(),
                            'processed_by' => auth()->id(),
                        ]);

                        $order->increment('paid_amount', $paymentAmount);
                        $order->refresh();
                        $order->calculateTotals();
                        $order->refresh();

                        $remainingPayment -= $paymentAmount;
                        $paidOrders[] = [
                            'po_number' => $order->po_number,
                            'amount' => $paymentAmount,
                            'remaining_due' => $order->due_amount,
                        ];
                    }
                }
            }

            // If there's remaining payment and no specific orders, distribute to all due orders
            if ($remainingPayment > 0) {
                $allDueOrders = PurchaseOrder::query()->where('supplier_id', $supplier->id)
                    ->whereIn('status', [PurchaseOrder::STATUS_RECEIVED, PurchaseOrder::STATUS_PARTIALLY_RECEIVED])
                    ->where('due_amount', '>', 0)
                    ->orderBy('order_date', 'asc')
                    ->get();

                foreach ($allDueOrders as $order) {
                    if ($remainingPayment <= 0) {
                        break;
                    }

                    $order->calculateTotals();
                    $order->refresh();

                    if ($order->due_amount > 0) {
                        $paymentAmount = min($remainingPayment, $order->due_amount);

                        // Create PurchaseOrderPayment record to track payment in cash register
                        PurchaseOrderPayment::query()->create([
                            'tenant_id' => tenant('id'),
                            'purchase_order_id' => $order->id,
                            'payment_method' => $validated['payment_method'],
                            'amount' => $paymentAmount,
                            'status' => PurchaseOrderPayment::STATUS_COMPLETED,
                            'reference_number' => $validated['reference_number'] ?? null,
                            'notes' => $validated['notes'] ?? null,
                            'paid_at' => now(),
                            'processed_by' => auth()->id(),
                        ]);

                        $order->increment('paid_amount', $paymentAmount);
                        $order->refresh();
                        $order->calculateTotals();
                        $order->refresh();

                        $remainingPayment -= $paymentAmount;
                        $paidOrders[] = [
                            'po_number' => $order->po_number,
                            'amount' => $paymentAmount,
                            'remaining_due' => $order->due_amount,
                        ];
                    }
                }
            }

            // If remaining payment exceeds all purchase orders, allocate to supplier opening_balance
            if ($remainingPayment > 0 && (float) ($supplier->opening_balance ?? 0) > 0) {
                $openingDeduction = min($remainingPayment, (float) $supplier->opening_balance);
                $supplier->decrement('opening_balance', $openingDeduction);
                $remainingPayment = round($remainingPayment - $openingDeduction, 2);
            }

            // Recalculate and synchronize supplier balance_due
            $supplier->syncBalanceDue();
            $actualBalanceDue = (float) $supplier->balance_due;

            app('db')->commit();

            return response()->json([
                'success' => true,
                'message' => 'Payment recorded successfully',
                'data' => [
                    'total_paid' => $validated['amount'],
                    'remaining_due' => $actualBalanceDue,
                    'paid_orders' => $paidOrders,
                ],
            ]);
        } catch (\Exception $e) {
            app('db')->rollBack();
            \Log::error('Supplier payment failed', [
                'supplier_id' => $supplier->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to record payment: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Store a communication log entry (SMS/email) for the supplier.
     */
    public function storeCommunicationLog(Request $request, Supplier $supplier)
    {
        $validated = $request->validate([
            'channel' => ['required', Rule::in([SupplierCommunicationLog::CHANNEL_SMS, SupplierCommunicationLog::CHANNEL_EMAIL])],
            'subject' => 'nullable|string|max:500',
            'body' => 'nullable|string|max:65535',
            'recipient' => 'nullable|string|max:255',
            'status' => ['nullable', Rule::in([SupplierCommunicationLog::STATUS_SENT, SupplierCommunicationLog::STATUS_FAILED, SupplierCommunicationLog::STATUS_DRAFT])],
            'sent_at' => 'nullable|date',
        ]);

        $recipient = $validated['recipient'] ?? ($validated['channel'] === SupplierCommunicationLog::CHANNEL_EMAIL ? $supplier->email : $supplier->phone);
        $status = $validated['status'] ?? SupplierCommunicationLog::STATUS_SENT;
        $subject = (string) ($validated['subject'] ?? 'Supplier communication');
        $body = (string) ($validated['body'] ?? '');

        if ($validated['channel'] === SupplierCommunicationLog::CHANNEL_EMAIL && $status === SupplierCommunicationLog::STATUS_SENT) {
            if (empty($recipient)) {
                return redirect()
                    ->route('suppliers.show', $supplier)
                    ->with('error', 'Email recipient is required to send communication.');
            }

            if (! (bool) Setting::getValue('email_enabled', false)) {
                $status = SupplierCommunicationLog::STATUS_FAILED;
                $body = trim($body."\n\n[Delivery error] Email notifications are disabled in Settings > Notifications.");
            } else {
                try {
                    Mail::raw($body !== '' ? $body : 'Supplier communication message.', function ($message) use ($recipient, $subject) {
                        $message->to($recipient)->subject($subject);
                    });
                } catch (\Throwable $e) {
                    $status = SupplierCommunicationLog::STATUS_FAILED;
                    $body = trim($body."\n\n[Delivery error] ".$e->getMessage());
                    \Illuminate\Support\Facades\Log::error('Supplier communication email send failed', [
                        'tenant_id' => tenant('id'),
                        'supplier_id' => $supplier->id,
                        'recipient' => $recipient,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        SupplierCommunicationLog::query()->create([
            'tenant_id' => tenant('id'),
            'supplier_id' => $supplier->id,
            'channel' => $validated['channel'],
            'subject' => $subject ?: null,
            'body' => $body ?: null,
            'sent_at' => $validated['sent_at'] ?? now(),
            'status' => $status,
            'recipient' => $recipient,
            'created_by' => auth()->id(),
        ]);

        return redirect()
            ->route('suppliers.show', $supplier)
            ->with('success', 'Communication log entry added successfully.');
    }

    /**
     * Display the unified transaction ledger for a supplier.
     */
    public function supplierLedger(Request $request, Supplier $supplier)
    {
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');
        $preset = $request->get('preset', 'all');

        if (! $dateFrom && ! $dateTo && $preset === 'all') {
            $dateFrom = null;
            $dateTo = null;
        } elseif ($preset !== 'all') {
            $dateTo = now()->format('Y-m-d');
            $dateFrom = match ($preset) {
                'this_month' => now()->startOfMonth()->format('Y-m-d'),
                'last_30' => now()->subDays(30)->format('Y-m-d'),
                'last_90' => now()->subDays(90)->format('Y-m-d'),
                'last_365' => now()->subDays(365)->format('Y-m-d'),
                default => null,
            };
        }

        $transactions = $this->buildSupplierLedger($supplier, $dateFrom, $dateTo);

        $totalDebits = $transactions->where('debit', '>', 0)->sum('debit');
        $totalCredits = $transactions->where('credit', '>', 0)->sum('credit');
        $openingBalance = (float) ($transactions->first()->running_balance ?? 0);
        $closingBalance = (float) ($transactions->last()->running_balance ?? 0);

        if ($request->ajax() && ! $request->acceptsHtml()) {
            return response()->json([
                'html' => view('suppliers.partials.ledger-table', compact(
                    'transactions', 'totalDebits', 'totalCredits', 'openingBalance', 'closingBalance'
                ))->render(),
            ]);
        }

        if ($request->ajax()) {
            return view('suppliers.partials.ledger', compact(
                'supplier', 'transactions', 'totalDebits', 'totalCredits',
                'openingBalance', 'closingBalance', 'dateFrom', 'dateTo', 'preset'
            ));
        }

        return view('suppliers.ledger', compact(
            'supplier', 'transactions', 'totalDebits', 'totalCredits',
            'openingBalance', 'closingBalance', 'dateFrom', 'dateTo', 'preset'
        ));
    }

    /**
     * Generate a PDF/CSV statement for a supplier.
     */
    public function statement(Request $request, Supplier $supplier)
    {
        $request->validate([
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'format' => ['nullable', Rule::in(['pdf', 'csv'])],
        ]);

        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');
        $format = $request->get('format', 'pdf');

        $transactions = $this->buildSupplierLedger($supplier, $dateFrom, $dateTo);

        $totalDebits = $transactions->where('debit', '>', 0)->sum('debit');
        $totalCredits = $transactions->where('credit', '>', 0)->sum('credit');
        $openingBalance = (float) ($transactions->first()->running_balance ?? 0);
        $closingBalance = (float) ($transactions->last()->running_balance ?? 0);

        $filters = [
            'date_from' => $dateFrom ?: 'Beginning',
            'date_to' => $dateTo ?: 'Today',
        ];

        if ($format === 'csv') {
            return $this->exportSupplierStatementCsv($supplier, $transactions, $filters, $openingBalance, $closingBalance, $totalDebits, $totalCredits);
        }

        $pdf = Pdf::loadView('suppliers.statement-pdf', compact(
            'supplier', 'transactions', 'filters',
            'openingBalance', 'closingBalance', 'totalDebits', 'totalCredits'
        ));

        $fileName = 'Supplier_Statement_'.$supplier->id.'_'.date('Y-m-d').'.pdf';

        return $pdf->download($fileName);
    }

    /**
     * Build a unified chronological ledger from all supplier financial sources.
     */
    private function buildSupplierLedger(Supplier $supplier, ?string $dateFrom, ?string $dateTo): Collection
    {
        $entries = collect();

        // Opening balance from purchase orders, payments and refunds before date_from
        $openingPurchaseBalance = 0;
        $openingPaymentBalance = 0;
        $openingRefundBalance = 0;

        if ($dateFrom) {
            $poBeforeQuery = PurchaseOrder::query()->where('supplier_id', $supplier->id)
                ->whereIn('status', [PurchaseOrder::STATUS_RECEIVED, PurchaseOrder::STATUS_PARTIALLY_RECEIVED])
                ->where('order_date', '<', $dateFrom);
            $poBefore = $poBeforeQuery->get();
            foreach ($poBefore as $order) {
                $openingPurchaseBalance += (float) ($order->total_amount ?? 0);
            }

            $openingPaymentBalance = (float) (PurchaseOrderPayment::whereHas('purchaseOrder', function ($q) use ($supplier) {
                $q->where('supplier_id', $supplier->id);
            })->where('status', PurchaseOrderPayment::STATUS_COMPLETED)
                ->where('paid_at', '<', $dateFrom)
                ->sum('amount') ?? 0);

            $openingRefundBalance = (float) (PurchaseOrderRefund::whereHas('purchaseOrder', function ($q) use ($supplier) {
                $q->where('supplier_id', $supplier->id);
            })->where('refunded_at', '<', $dateFrom)
                ->sum('amount') ?? 0);
        }

        // Initial opening balance recorded on supplier profile
        $initialSupplierBalance = (float) ($supplier->opening_balance ?? 0);

        // Running balance = initial supplier balance + purchases (debit) - payments (credit) - refunds (credit)
        $runningBalance = $initialSupplierBalance + $openingPurchaseBalance - $openingPaymentBalance - $openingRefundBalance;

        // Add opening balance entry
        $entries->push((object) [
            'date' => $dateFrom ? Carbon::parse($dateFrom)->subDay() : now()->subYears(10),
            'type' => 'Opening Balance',
            'reference' => '-',
            'description' => 'Balance carried forward',
            'debit' => 0,
            'credit' => 0,
            'running_balance' => $runningBalance,
        ]);

        // Purchase orders in date range (Debit - we owe the supplier)
        $poRangeQuery = PurchaseOrder::query()->where('supplier_id', $supplier->id)
            ->whereIn('status', [PurchaseOrder::STATUS_RECEIVED, PurchaseOrder::STATUS_PARTIALLY_RECEIVED]);
        if ($dateFrom) {
            $poRangeQuery->where('order_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $poRangeQuery->where('order_date', '<=', $dateTo);
        }
        $purchaseOrders = $poRangeQuery->orderBy('order_date')->get();

        foreach ($purchaseOrders as $order) {
            $totalAmount = (float) ($order->total_amount ?? 0);
            $paidAmount = (float) ($order->paid_amount ?? 0);
            $dueAmount = (float) ($order->due_amount ?? 0);

            $runningBalance += $totalAmount;
            $entries->push((object) [
                'date' => $order->order_date,
                'type' => 'Purchase',
                'reference' => $order->po_number,
                'description' => 'Purchase order'.($dueAmount > 0 ? ' (Due: '.number_format($dueAmount, 2).')' : ' (Paid)'),
                'debit' => $totalAmount,
                'credit' => 0,
                'running_balance' => $runningBalance,
            ]);
        }

        // Payments in date range (Credit - we paid the supplier)
        $payRangeQuery = PurchaseOrderPayment::whereHas('purchaseOrder', function ($q) use ($supplier) {
            $q->where('supplier_id', $supplier->id);
        })->where('status', PurchaseOrderPayment::STATUS_COMPLETED);
        if ($dateFrom) {
            $payRangeQuery->where('paid_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $payRangeQuery->where('paid_at', '<=', $dateTo.' 23:59:59');
        }
        $payments = $payRangeQuery->orderBy('paid_at')->get();

        foreach ($payments as $payment) {
            $amount = (float) $payment->amount;
            $runningBalance -= $amount;
            $entries->push((object) [
                'date' => $payment->paid_at,
                'type' => 'Payment',
                'reference' => $payment->payment_number ?? 'PAY-'.$payment->id,
                'description' => 'Payment'.($payment->payment_method ? ' ('.ucfirst(str_replace('_', ' ', $payment->payment_method)).')' : '').($payment->notes ? ' - '.$payment->notes : ''),
                'debit' => 0,
                'credit' => $amount,
                'running_balance' => $runningBalance,
            ]);
        }

        // Refunds in date range (Credit - supplier refunded us)
        $refundRangeQuery = PurchaseOrderRefund::whereHas('purchaseOrder', function ($q) use ($supplier) {
            $q->where('supplier_id', $supplier->id);
        });
        if ($dateFrom) {
            $refundRangeQuery->where('refunded_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $refundRangeQuery->where('refunded_at', '<=', $dateTo.' 23:59:59');
        }
        $refunds = $refundRangeQuery->orderBy('refunded_at')->get();

        foreach ($refunds as $refund) {
            $amount = (float) $refund->amount;
            $runningBalance -= $amount;
            $entries->push((object) [
                'date' => $refund->refunded_at,
                'type' => 'Refund',
                'reference' => $refund->refund_number ?? 'REF-'.$refund->id,
                'description' => 'Refund from supplier'.($refund->notes ? ' - '.$refund->notes : ''),
                'debit' => 0,
                'credit' => $amount,
                'running_balance' => $runningBalance,
            ]);
        }

        // Sort all entries by date
        $entries = $entries->sortBy('date')->values();

        // Recalculate running balances from the sorted entries
        $balance = $entries->first()->running_balance ?? 0;
        $firstEntry = $entries->shift();
        $recalculated = collect([$firstEntry]);

        foreach ($entries as $entry) {
            $balance = $balance + $entry->debit - $entry->credit;
            $entry->running_balance = $balance;
            $recalculated->push($entry);
        }

        return $recalculated;
    }

    /**
     * Export supplier statement as CSV.
     */
    private function exportSupplierStatementCsv(Supplier $supplier, $transactions, array $filters, float $openingBalance, float $closingBalance, float $totalDebits, float $totalCredits)
    {
        $fileName = 'Supplier_Statement_'.$supplier->id.'_'.date('Y-m-d').'.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="'.$fileName.'"',
        ];

        $callback = function () use ($supplier, $transactions, $filters, $closingBalance, $totalDebits, $totalCredits) {
            $file = fopen('php://output', 'w');

            fputcsv($file, ['Supplier Statement']);
            fputcsv($file, ['Supplier', $supplier->name]);
            fputcsv($file, ['Company', $supplier->company_name ?: 'N/A']);
            fputcsv($file, ['Phone', $supplier->phone ?: 'N/A']);
            fputcsv($file, ['Email', $supplier->email ?: 'N/A']);
            fputcsv($file, ['Period', $filters['date_from'].' to '.$filters['date_to']]);
            fputcsv($file, []);

            fputcsv($file, ['Date', 'Type', 'Reference', 'Description', 'Debit', 'Credit', 'Running Balance']);

            foreach ($transactions as $t) {
                fputcsv($file, [
                    $t->date instanceof Carbon ? $t->date->format('Y-m-d H:i') : $t->date,
                    $t->type,
                    $t->reference,
                    $t->description,
                    $t->debit > 0 ? number_format($t->debit, 2) : '',
                    $t->credit > 0 ? number_format($t->credit, 2) : '',
                    number_format($t->running_balance, 2),
                ]);
            }

            fputcsv($file, []);
            fputcsv($file, ['', '', '', 'Total Debits', number_format($totalDebits, 2)]);
            fputcsv($file, ['', '', '', 'Total Credits', number_format($totalCredits, 2)]);
            fputcsv($file, ['', '', '', 'Closing Balance', number_format($closingBalance, 2)]);

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function edit(Supplier $supplier)
    {
        return view('suppliers.edit', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier, ?UpdateSupplierAction $action = null)
    {
        $action = $action ?? app(UpdateSupplierAction::class);
        $validated = $request->validate($action->rules(), $action->messages());
        $validated['is_active'] = $request->boolean('is_active');
        $dto = UpdateSupplierDto::fromArray($validated);
        $updated = $action->run($supplier, $dto);

        return $action->htmlResponse($updated);
    }

    public function destroy(Supplier $supplier, ?DeleteSupplierAction $action = null)
    {
        $action = $action ?? app(DeleteSupplierAction::class);
        $action->run($supplier);

        return $action->htmlResponse($supplier);
    }

    /**
     * Resolve available cash for supplier payment:
     * prefer current user's open cash session; fallback to store cash balance.
     *
     * @return array{available: float, source: string}
     */
    private function resolveCashAvailableForSupplierPayment(): array
    {
        $storeCash = (float) (Setting::getValue('store_cash_balance') ?? 0);

        $openSession = CashRegisterSession::query()
            ->where('user_id', auth()->id())
            ->where('status', CashRegisterSession::STATUS_OPEN)
            ->orderByDesc('opened_at')
            ->first();

        if (! $openSession) {
            return [
                'available' => $storeCash,
                'source' => 'store',
            ];
        }

        $service = app(CashRegisterSessionService::class);
        $breakdown = $service->calculateSessionCashBreakdown($openSession);
        $sessionAvailable = $breakdown['expected_cash'];
        $totalAvailable = max(0, $storeCash + max(0, $sessionAvailable));

        return [
            'available' => $totalAvailable,
            'source' => 'store',
        ];
    }
}
