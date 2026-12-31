<?php

namespace App\Modules\Crm\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Models\Invoice;
use App\Modules\Banking\Models\Bank;
use App\Modules\Crm\Actions\AddCustomerDueAction;
use App\Modules\Crm\Actions\CreateCustomerAction;
use App\Modules\Crm\Actions\DeleteCustomerAction;
use App\Modules\Crm\Actions\GetCustomerAction;
use App\Modules\Crm\Actions\GetLoyaltyHistoryAction;
use App\Modules\Crm\Actions\PayCustomerDueAction;
use App\Modules\Crm\Actions\SearchCustomersAction;
use App\Modules\Crm\Actions\UpdateCustomerAction;
use App\Modules\Crm\Dtos\AddCustomerDueDto;
use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Models\CustomerCommunicationLog;
use App\Modules\Crm\Models\CustomerDueTransaction;
use App\Modules\Crm\Models\CustomerRefundPayout;
use App\Modules\Crm\Services\CustomerService;
use App\Modules\Hr\Models\Employee;
use App\Modules\Identity\Models\User;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesReturn;
use App\Modules\Sales\Models\SalesReturnRefund;
use App\Modules\Sales\Models\StoreCreditTransaction;
use App\Modules\Settings\Models\Setting;
use App\Modules\SuperAdmin\Services\ResourceLimitService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function __construct(protected ResourceLimitService $resourceLimitService) {}

    public function index(Request $request)
    {
        return SearchCustomersAction::make()->asController($request);
    }

    public function create()
    {
        $limitError = $this->resourceLimitService->getLimitError('customers');
        if ($limitError) {
            return redirect()->route('customers.index')->withErrors(['error' => $limitError]);
        }

        $employees = Employee::where('status', 'active')->orderBy('first_name')->orderBy('last_name')->get();
        $defaultEmployeeId = auth()->user()?->linked_employee?->id;
        $canAssignAnyStaff = auth()->user() ? (auth()->user()->isSuperAdmin() || auth()->user()->canEditAllCustomers()) : false;

        return view('customers.create', compact('employees', 'defaultEmployeeId', 'canAssignAnyStaff'));
    }

    public function store(Request $request)
    {
        return CreateCustomerAction::make()->asController($request);
    }

    public function show($id)
    {
        $customer = Customer::findOrFail($id);
        if (auth()->check() && ! auth()->user()->isSuperAdmin()) {
            $this->authorize('view', $customer);
        }

        return GetCustomerAction::make()->asController(request());
    }

    /**
     * Make bulk due payments for multiple sales orders of a customer.
     * This is intended for paying full due amounts of selected orders in one action.
     */
    public function makeBulkDuePayment(Request $request, $id)
    {
        $customer = Customer::findOrFail($id);

        $validated = $request->validate([
            'order_ids' => 'required|array|min:1',
            'order_ids.*' => 'integer|distinct',
            'payment_method' => [
                'required',
                function ($attribute, $value, $fail) {
                    $fixed = [
                        Payment::METHOD_CASH,
                        Payment::METHOD_CARD,
                        Payment::METHOD_BKASH,
                        Payment::METHOD_NAGAD,
                        Payment::METHOD_ROCKET,
                        Payment::METHOD_SSLCOMMERZ,
                        Payment::METHOD_CREDIT,
                        Payment::METHOD_STORE_CREDIT,
                    ];
                    if (in_array($value, $fixed, true)) {
                        return;
                    }
                    if (preg_match('/^bank_(\d+)$/', $value, $m)) {
                        if (! Bank::query()->where('id', (int) $m[1])->where('is_active', true)->exists()) {
                            $fail('Selected bank is invalid or inactive.');
                        }

                        return;
                    }
                    $fail('Invalid payment method.');
                },
            ],
            'payment_bank_id' => 'nullable|exists:banks,id',
            'reference_number' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);

        // For simplicity and to avoid complex wallet edge cases,
        // bulk payments via store credit are not supported.
        $isStoreCredit = $validated['payment_method'] === Payment::METHOD_STORE_CREDIT
            || $validated['payment_method'] === 'store_credit';
        if ($isStoreCredit) {
            return response()->json([
                'success' => false,
                'message' => 'Store credit / wallet cannot be used for bulk payments. Please pay those orders individually.',
            ], 400);
        }

        $orderIds = $validated['order_ids'];

        $orders = SalesOrder::query()->where('customer_id', $customer->id)
            ->whereIn('id', $orderIds)
            ->with('customer')
            ->get();

        if ($orders->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No valid due orders found for this customer.',
            ], 400);
        }

        app('db')->beginTransaction();

        try {
            // Normalize payment method (bank_<id> -> bank)
            $paymentMethod = $validated['payment_method'];
            $paymentBankId = null;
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
                Payment::METHOD_BANK,
            ];

            if (! in_array($paymentMethod, $allowedMethods)) {
                app('db')->rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'Invalid payment method: '.$validated['payment_method'],
                ], 400);
            }

            $processedCount = 0;
            $totalPaid = 0;

            foreach ($orders as $salesOrder) {
                // Only process completed orders for this customer
                if ($salesOrder->status !== SalesOrder::STATUS_COMPLETED || $salesOrder->customer_id !== $customer->id) {
                    continue;
                }

                // Recalculate totals to get fresh due amount
                $salesOrder->calculateTotals();
                if ($salesOrder->due_amount <= 0) {
                    continue;
                }

                $amountToPay = $salesOrder->due_amount;

                // Create payment record
                Payment::query()->create([
                    'tenant_id' => tenant('id'),
                    'sales_order_id' => $salesOrder->id,
                    'bank_id' => $paymentBankId ?? $validated['payment_bank_id'] ?? null,
                    'payment_method' => $paymentMethod,
                    'amount' => $amountToPay,
                    'status' => Payment::STATUS_COMPLETED,
                    'reference_number' => $validated['reference_number'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                    'paid_at' => now(),
                    'processed_by' => auth()->id(),
                ]);

                // Update sales order paid amount and totals
                $salesOrder->increment('paid_amount', $amountToPay);
                $salesOrder->refresh();
                $salesOrder->calculateTotals();
                $salesOrder->refresh();

                // Update payment method / status on order
                if (! $salesOrder->payment_method || $salesOrder->payment_method === 'credit') {
                    if ($salesOrder->due_amount <= 0) {
                        $salesOrder->update(['payment_method' => $paymentMethod]);
                    } else {
                        $salesOrder->update(['payment_method' => 'mixed']);
                    }
                } elseif ($salesOrder->due_amount > 0) {
                    $salesOrder->update(['payment_method' => 'mixed']);
                }

                if ($salesOrder->due_amount <= 0) {
                    if ($salesOrder->payment_status !== 'paid') {
                        $salesOrder->update(['payment_status' => 'paid']);
                    }
                } elseif ($salesOrder->paid_amount > 0) {
                    if ($salesOrder->payment_status !== 'partial') {
                        $salesOrder->update(['payment_status' => 'partial']);
                    }
                }

                $processedCount++;
                $totalPaid += $amountToPay;
            }

            if ($processedCount === 0) {
                app('db')->rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'No eligible due orders were processed. They may already be fully paid.',
                ], 400);
            }

            app('db')->commit();

            return response()->json([
                'success' => true,
                'message' => "Bulk payment recorded successfully for {$processedCount} order(s). Total paid: ".number_format($totalPaid, 2).' '.Setting::getValue('currency', 'BDT'),
                'processed_orders' => $processedCount,
                'total_paid' => $totalPaid,
            ]);
        } catch (\Throwable $e) {
            app('db')->rollBack();

            Log::error('Bulk due payment failed', [
                'customer_id' => $customer->id,
                'order_ids' => $orderIds ?? [],
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Bulk payment failed: '.$e->getMessage(),
            ], 500);
        }
    }

    public function loyaltyHistory($id)
    {
        return GetLoyaltyHistoryAction::make()->asController(request());
    }

    public function edit($id)
    {
        $customer = Customer::findOrFail($id);
        if (auth()->check() && ! auth()->user()->isSuperAdmin()) {
            $this->authorize('update', $customer);
        }
        $employees = Employee::where('status', 'active')->orderBy('first_name')->orderBy('last_name')->get();
        $defaultEmployeeId = $customer->assigned_employee_id ?? auth()->user()?->linked_employee?->id;
        $canAssignAnyStaff = auth()->user() ? (auth()->user()->isSuperAdmin() || auth()->user()->canEditAllCustomers()) : false;

        return view('customers.edit', compact('customer', 'employees', 'defaultEmployeeId', 'canAssignAnyStaff'));
    }

    public function update(Request $request, $id)
    {
        $customer = Customer::findOrFail($id);
        if (auth()->check() && ! auth()->user()->isSuperAdmin()) {
            $this->authorize('update', $customer);
        }

        return UpdateCustomerAction::make()->asController($request);
    }

    /**
     * Reassign customer to another staff or employee.
     */
    public function reassignStaff(Request $request, Customer $customer)
    {
        if (auth()->check() && ! auth()->user()->isSuperAdmin()) {
            $this->authorize('assignStaff', $customer);
        }

        $validated = $request->validate([
            'assigned_employee_id' => 'nullable|integer|exists:employees,id',
        ]);

        $customer->assigned_employee_id = $validated['assigned_employee_id'] ?? null;
        $customer->save();

        $customer->load(['assignedEmployee', 'assignedUser']);

        $staffData = $customer->assignedEmployee ? [
            'id' => $customer->assignedEmployee->id,
            'first_name' => $customer->assignedEmployee->first_name,
            'last_name' => $customer->assignedEmployee->last_name,
            'full_name' => $customer->assignedEmployee->full_name,
            'position' => $customer->assignedEmployee->employment_position ?? $customer->assignedEmployee->designation ?? 'Staff',
        ] : null;

        return response()->json([
            'success' => true,
            'message' => 'Staff assigned successfully.',
            'data' => [
                'id' => $customer->id,
                'assigned_employee_id' => $customer->assigned_employee_id,
                'assigned_employee_name' => $customer->assignedEmployee?->full_name ?? 'Unassigned',
                'assigned_employee_position' => $customer->assignedEmployee?->resolved_position ?? '',
            ],
            'staff' => $staffData,
        ]);
    }

    /**
     * Record a payment against the customer's due balance.
     */
    public function payDue(Request $request, Customer $customer)
    {
        return PayCustomerDueAction::make()->asController($request);
    }

    /**
     * Add or adjust opening / direct due for customer.
     */
    public function addDue(Request $request, Customer $customer)
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'adjustment_direction' => ['nullable', 'string', 'in:increase,decrease'],
            'due_type' => ['nullable', 'string', 'in:opening_due,direct_adjustment'],
            'effective_date' => ['nullable', 'date'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $direction = $validated['adjustment_direction'] ?? 'increase';
        $currentDue = (float) ($customer->due_balance ?? 0.0);

        if ($direction === 'decrease' && (float) $validated['amount'] > $currentDue) {
            $currency = Setting::getValue('currency', 'BDT');
            $msg = 'Cannot reduce more than current opening due ('.number_format($currentDue, 2)." {$currency}).";
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $msg,
                ], 422);
            }

            return back()->with('error', $msg)->withInput();
        }

        $dto = AddCustomerDueDto::fromArray($validated);
        $action = app(AddCustomerDueAction::class);
        $updatedCustomer = $action->run($customer, $dto);
        $tx = $action->lastTransaction;
        $receiptUrl = $tx ? route('customers.due-receipt', ['customer' => $customer->id, 'id' => $tx->id]) : null;

        $successMsg = $direction === 'decrease'
            ? 'Customer due reduced/adjusted successfully.'
            : 'Customer due added/adjusted successfully.';

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $successMsg,
                'due_balance' => (float) $updatedCustomer->due_balance,
                'total_due' => app(CustomerService::class)->getCustomerDueAmount($updatedCustomer),
                'receipt_url' => $receiptUrl,
            ]);
        }

        return redirect()
            ->route('customers.show', $customer)
            ->with('success', $successMsg);
    }

    /**
     * Display printable official Money Receipt / Voucher for customer due payments.
     */
    public function dueReceipt(Request $request, Customer $customer, $id = null)
    {
        $currency = Setting::getValue('currency', 'BDT');
        $customerService = app(CustomerService::class);
        $remainingDue = $customerService->getCustomerDueAmount($customer);

        $amount = (float) $request->get('amount', 0);
        $paymentMethod = $request->get('method', $request->get('payment_method', 'cash'));
        $referenceNumber = $request->get('ref', $request->get('reference_number', ''));
        $notes = $request->get('note', $request->get('notes', ''));
        $receiptNumber = 'MR-'.date('Ymd').'-'.($id ? $id : strtoupper(substr(uniqid(), -4)));
        $paidAt = now()->format('d M, Y - h:i A');
        $bankName = null;
        $allocatedInvoices = 0.0;
        $allocatedOpening = 0.0;
        $settlementAdjustment = (float) $request->get('settlement_adjustment', 0.0);
        $settledOrdersList = [];

        $receiptNo = $request->get('receipt_no', (is_string($id) && str_starts_with((string) $id, 'MR-') ? $id : null));
        $batchId = $request->get('batch', (is_string($id) && preg_match('/^\d{12}$/', (string) $id) ? $id : null));

        $receiptType = 'money_receipt';

        // 1. If batch ID or receipt number provided, reconstruct from batched payments
        if ($receiptNo || $batchId) {
            $batchQuery = Payment::with('salesOrder')
                ->whereHas('salesOrder', fn ($q) => $q->where('customer_id', $customer->id));

            if ($receiptNo) {
                $batchQuery->where('transaction_id', $receiptNo);
            } else {
                $batchQuery->where('reference_number', 'LIKE', "%-{$batchId}");
            }

            $batchPayments = $batchQuery->orderBy('id', 'asc')->get();

            if ($batchPayments->isNotEmpty()) {
                $amount = (float) $batchPayments->sum('amount');
                $settlementAdjustment = (float) $batchPayments->sum('settlement_adjustment');
                $firstPay = $batchPayments->first();
                $paymentMethod = $firstPay->payment_method ?? $paymentMethod;
                $receiptNumber = $receiptNo ?: ($firstPay->transaction_id ?: ('MR-'.date('Ymd', strtotime($firstPay->created_at)).'-'.($batchId ?: $firstPay->id)));
                $paidAt = $firstPay->paid_at ? $firstPay->paid_at->format('d M, Y - h:i A') : $firstPay->created_at->format('d M, Y - h:i A');
                $allocatedInvoices = $amount;
                $referenceNumber = $firstPay->reference_number ?? '';
                $notes = $firstPay->notes ?? '';
                $settledOrdersList = [];

                foreach ($batchPayments as $bp) {
                    if ($bp->salesOrder) {
                        $bpAdj = (float) ($bp->settlement_adjustment ?? 0.0);
                        $settledOrdersList[] = [
                            'order_number' => $bp->salesOrder->order_number,
                            'total_amount' => (float) $bp->salesOrder->total_amount,
                            'allocated_amount' => (float) $bp->amount,
                            'settlement_adjustment' => $bpAdj,
                            'total_settled' => round((float) $bp->amount + $bpAdj, 2),
                        ];
                    }
                }
            }
        }

        // 2. If specific CustomerDueTransaction ID given (supports id param, DT-X, dt_X)
        $txId = null;
        if ($id && (is_numeric($id) || str_starts_with((string) $id, 'DT-') || str_starts_with((string) $id, 'dt_'))) {
            $txId = is_numeric($id) ? (int) $id : (int) substr((string) $id, 3);
        } elseif ($request->has('id')) {
            $reqId = $request->get('id');
            $txId = is_numeric($reqId) ? (int) $reqId : (int) substr((string) $reqId, 3);
        }

        if (empty($settledOrdersList) && $txId) {
            $dueTx = CustomerDueTransaction::where('customer_id', $customer->id)->find($txId);
            if ($dueTx) {
                $amount = (float) $dueTx->amount;
                $notes = $dueTx->note ?? '';
                $paidAt = $dueTx->created_at->format('d M, Y - h:i A');

                if ($dueTx->type === CustomerDueTransaction::TYPE_DEBIT) {
                    $receiptType = 'debit_memo';
                    $receiptNumber = 'MEMO-'.$dueTx->created_at->format('Ymd').'-'.$dueTx->id;
                    $paymentMethod = 'direct_adjustment';
                } elseif (in_array($dueTx->type, [CustomerDueTransaction::TYPE_ADJUSTMENT, CustomerDueTransaction::TYPE_CREDIT, 'adjustment'], true) || ($dueTx->payment_method === 'adjustment')) {
                    $receiptType = 'credit_memo';
                    $receiptNumber = 'CMEMO-'.$dueTx->created_at->format('Ymd').'-'.$dueTx->id;
                    $paymentMethod = 'credit_adjustment';
                } else {
                    $receiptType = 'money_receipt';
                    $receiptNumber = 'MR-'.$dueTx->created_at->format('Ymd').'-'.$dueTx->id;
                    $paymentMethod = $dueTx->payment_method ?? 'cash';
                    $allocatedOpening = $amount;
                }
            }
        }

        // 3. If specific Payment ID given (cust_X or numeric)
        if (empty($settledOrdersList) && $id && (str_starts_with((string) $id, 'cust_') || (is_numeric($id) && ! isset($dueTx)))) {
            $payId = str_starts_with((string) $id, 'cust_') ? (int) substr((string) $id, 5) : (int) $id;
            $pay = Payment::with('salesOrder')->whereHas('salesOrder', fn ($q) => $q->where('customer_id', $customer->id))->find($payId);
            if ($pay) {
                $amount = (float) $pay->amount;
                $settlementAdjustment = (float) ($pay->settlement_adjustment ?? 0.0);
                $paymentMethod = $pay->payment_method ?? 'cash';
                $referenceNumber = $pay->reference_number ?? '';
                $notes = $pay->notes ?? '';
                $receiptNumber = $pay->transaction_id ?: ($pay->reference_number ?: ('PAY-'.$pay->id));
                $paidAt = $pay->paid_at ? $pay->paid_at->format('d M, Y - h:i A') : $pay->created_at->format('d M, Y - h:i A');
                $allocatedInvoices = $amount;
                if ($pay->salesOrder) {
                    $payAdj = (float) ($pay->settlement_adjustment ?? 0.0);
                    $settledOrdersList[] = [
                        'order_number' => $pay->salesOrder->order_number,
                        'total_amount' => (float) $pay->salesOrder->total_amount,
                        'allocated_amount' => $amount,
                        'settlement_adjustment' => $payAdj,
                        'total_settled' => round($amount + $payAdj, 2),
                    ];
                }
            }
        }

        // 4. Fallback: If amount is provided without session, match the latest batch totaling that amount
        if (empty($settledOrdersList) && $amount > 0 && ! session()->has('due_payment_receipt')) {
            $duePayments = Payment::with('salesOrder')
                ->whereHas('salesOrder', fn ($q) => $q->where('customer_id', $customer->id))
                ->where('reference_number', 'LIKE', 'DUE-PAY-%')
                ->orderBy('created_at', 'desc')
                ->take(15)
                ->get();

            // Group by batch timestamp (last segment of reference number: DUE-PAY-{order_id}-{timestamp})
            $groupedByBatch = $duePayments->groupBy(function ($payment) {
                $parts = explode('-', $payment->reference_number);

                return end($parts);
            });

            foreach ($groupedByBatch as $batchPayments) {
                $batchSum = (float) $batchPayments->sum('amount');
                if (abs($batchSum - $amount) < 0.01) {
                    $firstPay = $batchPayments->first();
                    $receiptNumber = $firstPay->transaction_id ?: ($firstPay->reference_number ?: ('BATCH-'.end(explode('-', $firstPay->reference_number))));
                    $paymentMethod = $firstPay->payment_method ?? $paymentMethod;
                    $paidAt = $firstPay->paid_at ? $firstPay->paid_at->format('d M, Y - h:i A') : $firstPay->created_at->format('d M, Y - h:i A');
                    $referenceNumber = $firstPay->reference_number ?? '';
                    $notes = $firstPay->notes ?? '';
                    $allocatedInvoices = $amount;
                    $settlementAdjustment = (float) $batchPayments->sum('settlement_adjustment');
                    $settledOrdersList = [];

                    foreach ($batchPayments as $bp) {
                        if ($bp->salesOrder) {
                            $bpAdj = (float) ($bp->settlement_adjustment ?? 0.0);
                            $settledOrdersList[] = [
                                'order_number' => $bp->salesOrder->order_number,
                                'total_amount' => (float) $bp->salesOrder->total_amount,
                                'allocated_amount' => (float) $bp->amount,
                                'settlement_adjustment' => $bpAdj,
                                'total_settled' => round((float) $bp->amount + $bpAdj, 2),
                            ];
                        }
                    }
                    break;
                }
            }
        }

        // If flashed from recent transaction in session
        if (session()->has('due_payment_receipt')) {
            $sess = session('due_payment_receipt');
            $receiptNumber = $sess['receipt_number'] ?? $receiptNumber;
            $amount = (float) ($sess['amount'] ?? $amount);
            $paymentMethod = $sess['payment_method'] ?? $paymentMethod;
            $notes = $sess['note'] ?? $notes;
            $allocatedInvoices = (float) ($sess['allocated_to_invoices'] ?? 0);
            $allocatedOpening = (float) ($sess['allocated_to_opening'] ?? 0);
            $settlementAdjustment = (float) ($sess['settlement_adjustment'] ?? $settlementAdjustment);
            if (empty($settledOrdersList) && ! empty($sess['settled_orders'])) {
                $settledOrdersList = $sess['settled_orders'];
            }
            $paidAt = $sess['date'] ?? $paidAt;
        }

        // If bank method
        if (str_starts_with((string) $paymentMethod, 'bank_')) {
            $bId = (int) substr($paymentMethod, 5);
            $bankObj = Bank::find($bId);
            $bankName = $bankObj?->name;
        }

        $isPos = $request->has('pos') || $request->get('format') === 'pos';

        if (! isset($previousDue)) {
            $previousDue = match ($receiptType) {
                'debit_memo' => max(0.0, round($remainingDue - $amount, 2)),
                'credit_memo' => round($remainingDue + $amount, 2),
                default => round($remainingDue + $amount + $settlementAdjustment, 2),
            };
        }

        return view('customers.due-receipt', compact(
            'customer', 'amount', 'settlementAdjustment', 'paymentMethod', 'bankName', 'referenceNumber',
            'notes', 'receiptNumber', 'paidAt', 'allocatedInvoices', 'allocatedOpening',
            'settledOrdersList', 'previousDue', 'remainingDue', 'currency', 'receiptType', 'isPos'
        ));
    }

    /**
     * Store a communication log entry (SMS/email) for the customer.
     */
    public function storeCommunicationLog(Request $request, Customer $customer)
    {
        $validated = $request->validate([
            'channel' => ['required', Rule::in([CustomerCommunicationLog::CHANNEL_SMS, CustomerCommunicationLog::CHANNEL_EMAIL])],
            'subject' => 'nullable|string|max:500',
            'body' => 'nullable|string|max:65535',
            'recipient' => 'nullable|string|max:255',
            'status' => ['nullable', Rule::in([CustomerCommunicationLog::STATUS_SENT, CustomerCommunicationLog::STATUS_FAILED, CustomerCommunicationLog::STATUS_DRAFT])],
            'sent_at' => 'nullable|date',
        ]);

        $recipient = $validated['recipient'] ?? ($validated['channel'] === CustomerCommunicationLog::CHANNEL_EMAIL ? $customer->email : $customer->phone);
        $status = $validated['status'] ?? CustomerCommunicationLog::STATUS_SENT;
        $subject = (string) ($validated['subject'] ?? 'Customer communication');
        $body = (string) ($validated['body'] ?? '');

        // If user marks an email as sent, attempt to actually send it first.
        if ($validated['channel'] === CustomerCommunicationLog::CHANNEL_EMAIL && $status === CustomerCommunicationLog::STATUS_SENT) {
            if (empty($recipient)) {
                return redirect()
                    ->route('customers.show', $customer)
                    ->with('error', 'Email recipient is required to send communication.');
            }

            if (! (bool) Setting::getValue('email_enabled', false)) {
                $status = CustomerCommunicationLog::STATUS_FAILED;
                $body = trim($body."\n\n[Delivery error] Email notifications are disabled in Settings > Notifications.");
            } else {
                try {
                    $this->applyTenantMailConfig();

                    Mail::raw($body !== '' ? $body : 'Customer communication message.', function ($message) use ($recipient, $subject) {
                        $message->to($recipient)->subject($subject);
                    });
                } catch (\Throwable $e) {
                    $status = CustomerCommunicationLog::STATUS_FAILED;
                    $body = trim($body."\n\n[Delivery error] ".$e->getMessage());
                    Log::error('Customer communication email send failed', [
                        'tenant_id' => tenant('id'),
                        'customer_id' => $customer->id,
                        'recipient' => $recipient,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        CustomerCommunicationLog::query()->create([
            'tenant_id' => tenant('id'),
            'customer_id' => $customer->id,
            'channel' => $validated['channel'],
            'subject' => $subject ?: null,
            'body' => $body ?: null,
            'recipient' => $recipient,
            'status' => $status,
            'sent_at' => isset($validated['sent_at']) ? $validated['sent_at'] : now(),
            'created_by' => auth()->id(),
        ]);

        return redirect()
            ->route('customers.show', $customer)
            ->with('success', $status === CustomerCommunicationLog::STATUS_FAILED
                ? 'Communication log saved, but email delivery failed.'
                : 'Communication sent and logged successfully.');
    }

    /**
     * Display the unified transaction ledger for a customer.
     */
    public function customerLedger(Request $request, Customer $customer)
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

        try {
            $transactions = $this->buildUnifiedLedger($customer, $dateFrom, $dateTo);
        } catch (\Exception $e) {
            \Log::error('Customer ledger error', ['customer_id' => $customer->id, 'error' => $e->getMessage()]);
            $transactions = collect();
        }

        $totalDebits = $transactions->where('debit', '>', 0)->sum('debit');
        $totalCredits = $transactions->where('credit', '>', 0)->sum('credit');
        $openingBalance = (float) ($transactions->first()->running_balance ?? 0);
        $closingBalance = (float) ($transactions->last()->running_balance ?? 0);

        if ($request->ajax() && ! $request->acceptsHtml()) {
            return response()->json([
                'html' => view('customers.partials.ledger-table', compact(
                    'transactions', 'totalDebits', 'totalCredits', 'openingBalance', 'closingBalance'
                ))->render(),
            ]);
        }

        if ($request->ajax()) {
            return view('customers.partials.ledger', compact(
                'customer', 'transactions', 'totalDebits', 'totalCredits',
                'openingBalance', 'closingBalance', 'dateFrom', 'dateTo', 'preset'
            ));
        }

        $customer->load(['assignedEmployee', 'assignedUser']);

        return view('customers.ledger', compact(
            'customer', 'transactions', 'totalDebits', 'totalCredits',
            'openingBalance', 'closingBalance', 'dateFrom', 'dateTo', 'preset'
        ));
    }

    /**
     * Generate a PDF/CSV statement for a customer.
     */
    public function statement(Request $request, Customer $customer)
    {
        $request->validate([
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'format' => ['nullable', Rule::in(['pdf', 'csv'])],
        ]);

        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');
        $format = $request->get('format', 'pdf');

        $transactions = $this->buildUnifiedLedger($customer, $dateFrom, $dateTo);

        $totalDebits = $transactions->where('debit', '>', 0)->sum('debit');
        $totalCredits = $transactions->where('credit', '>', 0)->sum('credit');
        $openingBalance = (float) ($transactions->first()->running_balance ?? 0);
        $closingBalance = (float) ($transactions->last()->running_balance ?? 0);

        $filters = [
            'date_from' => $dateFrom ?: 'Beginning',
            'date_to' => $dateTo ?: 'Today',
        ];

        if ($format === 'csv') {
            return $this->exportStatementCsv($customer, $transactions, $filters, $openingBalance, $closingBalance, $totalDebits, $totalCredits);
        }

        $pdf = Pdf::loadView('customers.statement-pdf', compact(
            'customer', 'transactions', 'filters',
            'openingBalance', 'closingBalance', 'totalDebits', 'totalCredits'
        ));

        $fileName = 'Customer_Statement_'.$customer->id.'_'.date('Y-m-d').'.pdf';

        return $pdf->download($fileName);
    }

    /**
     * Build a unified chronological double-entry ledger from all financial sources.
     */
    private function buildUnifiedLedger(Customer $customer, ?string $dateFrom, ?string $dateTo): Collection
    {
        $entries = collect();

        // 1. Opening balance calculation (if $dateFrom is set)
        $openingBalance = 0.0;
        if ($dateFrom) {
            // Due transactions before $dateFrom
            if (Schema::hasTable('customer_due_transactions')) {
                $dueBefore = CustomerDueTransaction::query()->where('customer_id', $customer->id)
                    ->where('created_at', '<', $dateFrom)
                    ->get();
                foreach ($dueBefore as $dt) {
                    if ($dt->type === CustomerDueTransaction::TYPE_DEBIT) {
                        $openingBalance += (float) $dt->amount;
                    } else {
                        $openingBalance -= (float) $dt->amount;
                    }
                }
            }

            // Sales orders & payments before $dateFrom
            $salesBefore = SalesOrder::query()->where('customer_id', $customer->id)
                ->where('status', SalesOrder::STATUS_COMPLETED)
                ->where('order_date', '<', $dateFrom)
                ->get();
            foreach ($salesBefore as $order) {
                $openingBalance += (float) $order->total_amount;
                $openingBalance -= (float) $order->paid_amount;
                $openingBalance -= (float) $order->payments()->where('status', 'completed')->sum('settlement_adjustment');
            }

            // Sales returns before $dateFrom
            if (Schema::hasTable('sales_returns')) {
                $retBefore = SalesReturn::query()->where('customer_id', $customer->id)
                    ->whereIn('status', ['completed', 'refunded', 'approved', 'inspected', 'received'])
                    ->where('created_at', '<', $dateFrom)
                    ->get();
                foreach ($retBefore as $ret) {
                    $openingBalance -= (float) $ret->net_return_amount;
                }
            }

            // Return refunds paid before $dateFrom
            if (Schema::hasTable('sales_return_refunds')) {
                $rfBefore = SalesReturnRefund::whereHas('salesReturn', fn ($q) => $q->where('customer_id', $customer->id))
                    ->where('status', 'completed')
                    ->where('created_at', '<', $dateFrom)
                    ->get();
                foreach ($rfBefore as $rf) {
                    if (in_array($rf->payment_method, ['adjust_due', 'store_credit', 'exchange'], true)) {
                        continue;
                    }
                    $openingBalance += (float) $rf->amount;
                }
            }
        }

        // Find earliest transaction date for customer
        $earliestTxDate = null;
        $firstOrder = SalesOrder::query()->where('customer_id', $customer->id)->where('status', SalesOrder::STATUS_COMPLETED)->orderBy('created_at')->first();
        if ($firstOrder) {
            $earliestTxDate = $firstOrder->created_at ?? Carbon::parse($firstOrder->order_date);
        }
        if ($customer->created_at && (! $earliestTxDate || $customer->created_at->lt($earliestTxDate))) {
            $earliestTxDate = $customer->created_at;
        }

        // Add Opening Balance entry (placed 1 sec before earliest transaction)
        $openingDate = $dateFrom
            ? Carbon::parse($dateFrom)->startOfDay()
            : ($earliestTxDate ? $earliestTxDate->copy()->subSecond() : now()->startOfDay());

        $entries->push((object) [
            'date' => $openingDate,
            'type' => 'Opening Balance',
            'reference' => '-',
            'description' => 'Balance carried forward',
            'debit' => 0.0,
            'credit' => 0.0,
            'running_balance' => $openingBalance,
        ]);

        // 2. Sales Orders & Payments in date range
        $salesQuery = SalesOrder::query()->where('customer_id', $customer->id)
            ->where('status', SalesOrder::STATUS_COMPLETED);
        if ($dateFrom) {
            $salesQuery->where('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $salesQuery->where('created_at', '<=', $dateTo.' 23:59:59');
        }
        $salesOrders = $salesQuery->with('payments')->orderBy('created_at')->get();

        foreach ($salesOrders as $order) {
            $totalAmount = (float) $order->total_amount;
            $paidAmount = (float) $order->paid_amount;
            $txDate = $order->created_at ?? Carbon::parse($order->order_date);

            // Sale (Invoice) -> Debit (creates customer receivable)
            $entries->push((object) [
                'date' => $txDate,
                'type' => 'Sale',
                'reference' => $order->order_number,
                'description' => 'Sales Order: '.$order->order_number,
                'debit' => $totalAmount,
                'credit' => 0.0,
                'running_balance' => 0.0,
            ]);

            // Order Payments -> Credit (reduces customer receivable)
            if ($order->payments->where('status', 'completed')->isNotEmpty()) {
                foreach ($order->payments->where('status', 'completed') as $p) {
                    if (
                        str_starts_with($p->reference_number ?? '', 'RET-ADJ-') ||
                        str_starts_with($p->reference_number ?? '', 'RET-EXCH-') ||
                        str_starts_with($p->reference_number ?? '', 'SR-') ||
                        $p->payment_method === 'adjust_due' ||
                        ($p->payment_method === 'store_credit' && (
                            str_contains(strtolower($p->notes ?? ''), 'return voucher') ||
                            str_contains(strtolower($p->notes ?? ''), 'exchange credit') ||
                            str_contains(strtolower($p->notes ?? ''), 'return #')
                        ))
                    ) {
                        continue;
                    }
                    $method = $p->payment_method ? ucfirst(str_replace('_', ' ', $p->payment_method)) : 'Cash';
                    $pDate = $p->paid_at ?? $p->created_at ?? $txDate;
                    $entries->push((object) [
                        'date' => $pDate,
                        'type' => 'Payment',
                        'reference' => $p->payment_number ?? $order->order_number,
                        'description' => 'Payment for order '.$order->order_number.' ('.$method.')',
                        'debit' => 0.0,
                        'credit' => (float) $p->amount,
                        'running_balance' => 0.0,
                        'receipt_url' => route('payments.receipt', $p->id),
                    ]);

                    if ((float) ($p->settlement_adjustment ?? 0) > 0.005) {
                        $entries->push((object) [
                            'date' => $pDate,
                            'type' => 'Settlement Adjustment',
                            'reference' => $p->payment_number ?? $order->order_number,
                            'description' => 'Payment Difference (Write-off) for order '.$order->order_number,
                            'debit' => 0.0,
                            'credit' => (float) $p->settlement_adjustment,
                            'running_balance' => 0.0,
                        ]);
                    }
                }
            } elseif ($paidAmount > 0) {
                $entries->push((object) [
                    'date' => $txDate,
                    'type' => 'Payment',
                    'reference' => $order->order_number,
                    'description' => 'Payment received for order '.$order->order_number,
                    'debit' => 0.0,
                    'credit' => $paidAmount,
                    'running_balance' => 0.0,
                ]);
            }
        }

        // 3. Customer Due Transactions in date range
        if (Schema::hasTable('customer_due_transactions')) {
            $dueQuery = CustomerDueTransaction::query()->where('customer_id', $customer->id);
            if ($dateFrom) {
                $dueQuery->where('created_at', '>=', $dateFrom);
            }
            if ($dateTo) {
                $dueQuery->where('created_at', '<=', $dateTo.' 23:59:59');
            }
            $dueTxs = $dueQuery->orderBy('created_at')->get();

            foreach ($dueTxs as $dt) {
                if ($dt->reference_type === SalesReturn::class
                    || $dt->reference_type === SalesReturnRefund::class
                    || str_contains(strtolower($dt->note ?? ''), 'return #')
                ) {
                    continue;
                }
                $amount = (float) $dt->amount;
                if ($dt->type === CustomerDueTransaction::TYPE_DEBIT) {
                    $isOpening = str_contains(strtolower($dt->note ?? ''), 'opening');
                    $entries->push((object) [
                        'date' => $dt->created_at,
                        'type' => $isOpening ? 'Opening Due' : 'Due Added',
                        'reference' => 'DUE-'.$dt->id,
                        'description' => $dt->note ?: ($isOpening ? 'Opening due balance' : 'Due amount added'),
                        'debit' => $amount,
                        'credit' => 0.0,
                        'running_balance' => 0.0,
                    ]);
                } elseif (in_array($dt->type, [CustomerDueTransaction::TYPE_ADJUSTMENT, CustomerDueTransaction::TYPE_CREDIT, 'adjustment'], true) || $dt->payment_method === 'adjustment') {
                    $entries->push((object) [
                        'date' => $dt->created_at,
                        'type' => 'Due Adjustment',
                        'reference' => 'ADJ-'.$dt->id,
                        'description' => $dt->note ?: 'Due balance adjustment / reduction',
                        'debit' => 0.0,
                        'credit' => $amount,
                        'running_balance' => 0.0,
                        'receipt_url' => route('customers.due-receipt', ['customer' => $customer->id, 'id' => $dt->id]),
                    ]);
                } else {
                    $method = $dt->payment_method ? ucfirst(str_replace('_', ' ', $dt->payment_method)) : 'Cash';
                    $entries->push((object) [
                        'date' => $dt->created_at,
                        'type' => 'Due Payment',
                        'reference' => 'PAY-'.$dt->id,
                        'description' => $dt->note ?: ('Due payment received ('.$method.')'),
                        'debit' => 0.0,
                        'credit' => $amount,
                        'running_balance' => 0.0,
                        'receipt_url' => route('customers.due-receipt', ['customer' => $customer->id, 'id' => $dt->id]),
                    ]);
                }
            }
        }

        // 4. Store Credit Transactions in date range
        if (Schema::hasTable('store_credit_transactions')) {
            $scQuery = StoreCreditTransaction::query()->where('customer_id', $customer->id);
            if ($dateFrom) {
                $scQuery->where('created_at', '>=', $dateFrom);
            }
            if ($dateTo) {
                $scQuery->where('created_at', '<=', $dateTo.' 23:59:59');
            }
            $scTransactions = $scQuery->orderBy('created_at')->get();

            foreach ($scTransactions as $sc) {
                if ($sc->reference_type === SalesReturn::class
                    || $sc->reference_type === SalesReturnRefund::class
                    || str_contains(strtolower($sc->notes ?? ''), 'return #')
                ) {
                    continue;
                }
                $amount = (float) $sc->amount;
                $isCredit = in_array($sc->type, ['credit', 'refund', 'points_conversion', 'adjustment_add']);
                if ($isCredit) {
                    $entries->push((object) [
                        'date' => $sc->created_at,
                        'type' => 'Store Credit',
                        'reference' => 'SC-'.$sc->id,
                        'description' => $sc->notes ?: (ucfirst(str_replace('_', ' ', $sc->type)).' - Store credit added'),
                        'debit' => 0.0,
                        'credit' => $amount,
                        'running_balance' => 0.0,
                    ]);
                } else {
                    $entries->push((object) [
                        'date' => $sc->created_at,
                        'type' => 'Store Debit',
                        'reference' => 'SC-'.$sc->id,
                        'description' => $sc->notes ?: (ucfirst(str_replace('_', ' ', $sc->type)).' - Store credit used'),
                        'debit' => $amount,
                        'credit' => 0.0,
                        'running_balance' => 0.0,
                    ]);
                }
            }
        }

        // 5. Sales Returns in date range
        if (Schema::hasTable('sales_returns')) {
            $retQuery = SalesReturn::query()->where('customer_id', $customer->id)
                ->whereIn('status', ['completed', 'refunded', 'approved', 'inspected', 'received', 'partially_refunded']);
            if ($dateFrom) {
                $retQuery->where('created_at', '>=', $dateFrom);
            }
            if ($dateTo) {
                $retQuery->where('created_at', '<=', $dateTo.' 23:59:59');
            }
            $salesReturns = $retQuery->with('refunds')->orderBy('created_at')->get();

            foreach ($salesReturns as $ret) {
                $amount = (float) $ret->net_return_amount;

                // Entry 1: Sales Return -> Credit (reduces customer balance / creates return credit)
                $entries->push((object) [
                    'date' => $ret->created_at,
                    'type' => 'Sales Return',
                    'reference' => $ret->return_number ?: ('RET-'.$ret->id),
                    'description' => 'Sales Return: '.($ret->return_number ?: $ret->id).($ret->reason_summary ? ' ('.$ret->reason_summary.')' : ''),
                    'debit' => 0.0,
                    'credit' => $amount,
                    'running_balance' => 0.0,
                ]);

                // Entry 2: Refund Paid -> Debit (store pays cash/bank out to customer)
                if ($ret->refunds->where('status', 'completed')->isNotEmpty()) {
                    foreach ($ret->refunds->where('status', 'completed') as $rf) {
                        if (in_array($rf->payment_method, ['adjust_due', 'store_credit', 'exchange'], true)) {
                            continue;
                        }
                        $method = $rf->payment_method ? ucfirst(str_replace('_', ' ', $rf->payment_method)) : 'Cash';
                        $entries->push((object) [
                            'date' => $rf->processed_at ?? $rf->created_at,
                            'type' => 'Refund Paid',
                            'reference' => $ret->return_number ?: ('RET-'.$ret->id),
                            'description' => 'Refund paid to customer ('.$method.')',
                            'debit' => (float) $rf->amount,
                            'credit' => 0.0,
                            'running_balance' => 0.0,
                        ]);
                    }
                } elseif ($ret->status === 'completed' && $ret->return_mode === 'refund') {
                    $entries->push((object) [
                        'date' => $ret->refunded_at ?? $ret->created_at,
                        'type' => 'Refund Paid',
                        'reference' => $ret->return_number ?: ('RET-'.$ret->id),
                        'description' => 'Refund paid to customer (Cash)',
                        'debit' => $amount,
                        'credit' => 0.0,
                        'running_balance' => 0.0,
                    ]);
                }
            }
        }

        // 6. Standalone Customer Refund Payouts in date range
        if (Schema::hasTable('customer_refund_payouts')) {
            $rpQuery = CustomerRefundPayout::query()->where('customer_id', $customer->id);
            if ($dateFrom) {
                $rpQuery->where('created_at', '>=', $dateFrom);
            }
            if ($dateTo) {
                $rpQuery->where('created_at', '<=', $dateTo.' 23:59:59');
            }
            $refundPayouts = $rpQuery->orderBy('created_at')->get();

            foreach ($refundPayouts as $rp) {
                $method = $rp->payment_method ? ucfirst(str_replace('_', ' ', $rp->payment_method)) : 'Cash';
                $entries->push((object) [
                    'date' => $rp->created_at,
                    'type' => 'Refund Paid',
                    'reference' => 'RP-'.$rp->id,
                    'description' => $rp->notes ?: ('Refund payout paid to customer ('.$method.')'),
                    'debit' => (float) $rp->amount,
                    'credit' => 0.0,
                    'running_balance' => 0.0,
                ]);
            }
        }

        // Sort all entries by date
        $sortedEntries = $entries->sortBy('date')->values();

        if ($sortedEntries->isEmpty()) {
            return $sortedEntries;
        }

        // Recalculate running balance in strict chronological order
        $running = 0.0;
        foreach ($sortedEntries as $idx => $entry) {
            if ($idx === 0 && $entry->type === 'Opening Balance') {
                $running = (float) $entry->running_balance;

                continue;
            }
            $running = $running + (float) $entry->debit - (float) $entry->credit;
            $entry->running_balance = $running;
        }

        return $sortedEntries;
    }

    /**
     * Export statement as CSV.
     */
    private function exportStatementCsv(Customer $customer, $transactions, array $filters, float $openingBalance, float $closingBalance, float $totalDebits, float $totalCredits)
    {
        $fileName = 'Customer_Statement_'.$customer->id.'_'.date('Y-m-d').'.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="'.$fileName.'"',
        ];

        $callback = function () use ($customer, $transactions, $filters, $closingBalance, $totalDebits, $totalCredits) {
            $file = fopen('php://output', 'w');

            fputcsv($file, ['Customer Statement']);
            fputcsv($file, ['Customer', $customer->name]);
            fputcsv($file, ['Phone', $customer->phone ?: 'N/A']);
            fputcsv($file, ['Email', $customer->email ?: 'N/A']);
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

    /**
     * Calculate ageing analysis for a customer's outstanding receivables.
     */
    private function calculateCustomerAgeing(Customer $customer): array
    {
        $dueOrders = SalesOrder::query()->where('customer_id', $customer->id)
            ->where('status', SalesOrder::STATUS_COMPLETED)
            ->where('due_amount', '>', 0)
            ->get();

        $current = 0;
        $days30 = 0;
        $days60 = 0;
        $days90 = 0;
        $over90 = 0;

        foreach ($dueOrders as $order) {
            $daysDiff = now()->diffInDays($order->order_date);
            $dueAmount = (float) $order->due_amount;

            if ($daysDiff <= 30) {
                $current += $dueAmount;
            } elseif ($daysDiff <= 60) {
                $days30 += $dueAmount;
            } elseif ($daysDiff <= 90) {
                $days60 += $dueAmount;
            } elseif ($daysDiff <= 120) {
                $days90 += $dueAmount;
            } else {
                $over90 += $dueAmount;
            }
        }

        // Also include customer-level due balance (distributed to current bucket)
        $customerDue = (float) ($customer->due_balance ?? 0);
        if ($customerDue > 0) {
            $current += $customerDue;
        }

        return [
            'current' => $current,
            'days30' => $days30,
            'days60' => $days60,
            'days90' => $days90,
            'over90' => $over90,
            'total' => $current + $days30 + $days60 + $days90 + $over90,
        ];
    }

    private function applyTenantMailConfig(): void
    {
        $mailer = Setting::getValue('mail_mailer', 'smtp');
        Config::set('mail.default', $mailer);

        if ($mailer === 'smtp') {
            Config::set('mail.mailers.smtp.host', Setting::getValue('smtp_host', ''));
            Config::set('mail.mailers.smtp.port', (int) Setting::getValue('smtp_port', 587));
            Config::set('mail.mailers.smtp.username', Setting::getValue('smtp_username', ''));
            Config::set('mail.mailers.smtp.encryption', Setting::getValue('smtp_encryption', 'tls'));

            $passwordSetting = Setting::query()->where('key', 'smtp_password')->first();
            if ($passwordSetting && $passwordSetting->value) {
                try {
                    Config::set('mail.mailers.smtp.password', Crypt::decryptString($passwordSetting->value));
                } catch (\Throwable $e) {
                    // Keep running; password may be unchanged or invalid.
                }
            }
        }

        Config::set('mail.from.address', Setting::getValue('mail_from_address', config('mail.from.address')));
        Config::set('mail.from.name', Setting::getValue('mail_from_name', config('mail.from.name')));
    }

    public function destroy($id)
    {
        $customer = Customer::findOrFail($id);
        if (auth()->check() && ! auth()->user()->isSuperAdmin()) {
            $this->authorize('delete', $customer);
        }

        return DeleteCustomerAction::make()->asController(request());
    }
}
