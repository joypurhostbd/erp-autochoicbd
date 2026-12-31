<?php

declare(strict_types=1);

namespace App\Modules\Hr\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Banking\Models\Bank;
use App\Modules\Hr\Models\Employee;
use App\Modules\Hr\Models\EmployeeCommission;
use App\Modules\Hr\Services\CommissionService;
use App\Modules\Sales\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CommissionController extends Controller
{
    public function __construct(
        protected CommissionService $commissionService
    ) {}

    public function index(Request $request)
    {
        $holdingDays = $this->commissionService->getHoldingDays();

        // Apply date preset if provided and from/to not explicitly overriding
        $this->applyDatePresets($request);

        $baseQuery = $this->buildFilteredQuery($request, $holdingDays);

        $commissions = (clone $baseQuery)
            ->with(['employee', 'salesOrder', 'customer', 'paymentBank', 'paidByUser', 'cancelledByUser'])
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString();

        $employees = Employee::orderBy('first_name')->orderBy('last_name')->get();
        $banks = Bank::where('is_active', true)->orderBy('name')->get();

        // Global portfolio statistics
        $pendingTotal = (float) EmployeeCommission::where('status', EmployeeCommission::STATUS_PENDING)->sum('amount');
        $paidTotal = (float) EmployeeCommission::where('status', EmployeeCommission::STATUS_PAID)->sum('amount');
        $pendingCustomerAdded = (float) EmployeeCommission::where('status', EmployeeCommission::STATUS_PENDING)
            ->where('type', EmployeeCommission::TYPE_CUSTOMER_ADDED)
            ->sum('amount');
        $pendingSale = (float) EmployeeCommission::where('status', EmployeeCommission::STATUS_PENDING)
            ->where('type', EmployeeCommission::TYPE_SALE)
            ->sum('amount');
        $cancelledTotal = (float) EmployeeCommission::where('status', EmployeeCommission::STATUS_CANCELLED)->sum('amount');

        // Filtered statistics for currently applied filters
        $hasFilters = $request->filled('employee_id')
            || $request->filled('status')
            || $request->filled('type')
            || $request->filled('from')
            || $request->filled('to')
            || $request->filled('search')
            || $request->filled('payment_method')
            || $request->filled('maturity');

        $filteredMetrics = null;
        if ($hasFilters) {
            $filteredMetrics = [
                'total_count' => (clone $baseQuery)->count(),
                'total_amount' => (float) (clone $baseQuery)->sum('amount'),
                'pending_amount' => (float) (clone $baseQuery)->where('status', EmployeeCommission::STATUS_PENDING)->sum('amount'),
                'paid_amount' => (float) (clone $baseQuery)->where('status', EmployeeCommission::STATUS_PAID)->sum('amount'),
            ];
        }

        // Staff payroll summary rollup (aggregated by employee)
        $staffSummary = $this->calculateStaffPayrollSummary($holdingDays);

        return view('commissions.index', compact(
            'commissions',
            'employees',
            'pendingTotal',
            'paidTotal',
            'pendingCustomerAdded',
            'pendingSale',
            'cancelledTotal',
            'banks',
            'holdingDays',
            'hasFilters',
            'filteredMetrics',
            'staffSummary'
        ));
    }

    public function markAsPaid(Request $request, EmployeeCommission $commission): RedirectResponse
    {
        if ($commission->status !== EmployeeCommission::STATUS_PENDING) {
            return $this->redirectToReturnOrIndex($request)
                ->with('error', 'Only pending commissions can be marked as paid.');
        }

        $validated = $this->validatePaymentRequest($request);
        [$paymentMethod, $paymentBankId] = $this->extractPaymentMethodAndBank(
            $validated['payment_method'],
            $validated['payment_bank_id'] ?? null
        );

        $paymentReference = $validated['payment_reference'] ?? null;

        $this->commissionService->markAsPaid(
            $commission,
            $paymentMethod,
            $paymentBankId,
            auth()->id(),
            $paymentReference
        );

        return $this->redirectToReturnOrIndex($request)
            ->with('success', 'Commission #'.$commission->id.' marked as paid.');
    }

    public function markMultipleAsPaid(Request $request): RedirectResponse
    {
        $validated = $this->validatePaymentRequest($request, true);
        [$paymentMethod, $paymentBankId] = $this->extractPaymentMethodAndBank(
            $validated['payment_method'],
            $validated['payment_bank_id'] ?? null
        );

        $paymentReference = $validated['payment_reference'] ?? null;
        $count = 0;

        foreach ($validated['commission_ids'] as $id) {
            $commission = EmployeeCommission::find($id);
            if ($commission && $commission->status === EmployeeCommission::STATUS_PENDING) {
                $this->commissionService->markAsPaid(
                    $commission,
                    $paymentMethod,
                    $paymentBankId,
                    auth()->id(),
                    $paymentReference
                );
                $count++;
            }
        }

        return $this->redirectToReturnOrIndex($request)
            ->with('success', $count ? "{$count} commission(s) successfully marked as paid." : 'No pending commissions selected.');
    }

    public function cancel(Request $request, EmployeeCommission $commission): RedirectResponse
    {
        if ($commission->status !== EmployeeCommission::STATUS_PENDING) {
            return $this->redirectToReturnOrIndex($request)
                ->with('error', 'Only pending commissions can be cancelled.');
        }

        $validated = $request->validate([
            'cancellation_reason' => 'required|string|min:3|max:500',
        ]);

        try {
            $this->commissionService->cancelCommission(
                $commission,
                $validated['cancellation_reason'],
                auth()->id()
            );

            return $this->redirectToReturnOrIndex($request)
                ->with('success', 'Commission #'.$commission->id.' has been cancelled.');
        } catch (\Throwable $e) {
            return $this->redirectToReturnOrIndex($request)
                ->with('error', 'Failed to cancel commission: '.$e->getMessage());
        }
    }

    public function disburseEmployeePending(Request $request, Employee $employee): RedirectResponse
    {
        $validated = $this->validatePaymentRequest($request);
        [$paymentMethod, $paymentBankId] = $this->extractPaymentMethodAndBank(
            $validated['payment_method'],
            $validated['payment_bank_id'] ?? null
        );

        $paymentReference = $validated['payment_reference'] ?? null;
        $onlyMatured = $request->boolean('only_matured', false);

        $count = $this->commissionService->disburseEmployeePending(
            $employee,
            $paymentMethod,
            $paymentBankId,
            auth()->id(),
            $paymentReference,
            $onlyMatured
        );

        return $this->redirectToReturnOrIndex($request)
            ->with('success', $count > 0
                ? "Disbursed {$count} commission(s) for {$employee->full_name}."
                : "No pending commissions eligible for disbursement for {$employee->full_name}."
            );
    }

    public function export(Request $request): StreamedResponse
    {
        $holdingDays = $this->commissionService->getHoldingDays();
        $query = $this->buildFilteredQuery($request, $holdingDays)
            ->with(['employee', 'salesOrder', 'customer', 'paymentBank', 'paidByUser', 'cancelledByUser'])
            ->orderByDesc('created_at');

        $filename = 'commissions-report-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($query, $holdingDays) {
            $handle = fopen('php://output', 'w');

            // Add UTF-8 BOM for Excel compatibility
            fwrite($handle, "\xEF\xBB\xBF");

            // Header row
            fputcsv($handle, [
                'Commission ID',
                'Date',
                'Type',
                'Employee Name',
                'Employee Code',
                'Order Number',
                'Customer Name',
                'Order Amount (BDT)',
                'Commission Rate (%)',
                'Commission Amount (BDT)',
                'Status',
                'Maturity / Holding',
                'Payment Method',
                'Payment Reference',
                'Paid At',
                'Paid By',
                'Cancelled Reason',
                'Notes',
            ]);

            $query->chunk(200, function ($rows) use ($handle, $holdingDays) {
                foreach ($rows as $c) {
                    $maturityText = $c->status === EmployeeCommission::STATUS_PENDING
                        ? ($c->isMatured($holdingDays) ? 'Eligible' : 'Holding ('.$c->holdingDaysRemaining($holdingDays).' days left)')
                        : '—';

                    fputcsv($handle, [
                        $c->id,
                        $c->created_at ? $c->created_at->format('Y-m-d H:i:s') : '',
                        $c->type === EmployeeCommission::TYPE_CUSTOMER_ADDED ? 'Customer Added' : 'Sale',
                        $c->employee?->full_name ?? '',
                        $c->employee?->employee_id ?? '',
                        $c->salesOrder?->order_number ?? ($c->sales_order_id ? '#'.$c->sales_order_id : ''),
                        $c->customer?->name ?? '',
                        number_format((float) $c->order_amount, 2, '.', ''),
                        number_format((float) $c->commission_rate, 2, '.', ''),
                        number_format((float) $c->amount, 2, '.', ''),
                        ucfirst($c->status),
                        $maturityText,
                        $c->payment_method ? ucfirst(str_replace('_', ' ', $c->payment_method)) : '',
                        $c->payment_reference ?? '',
                        $c->paid_at ? $c->paid_at->format('Y-m-d H:i:s') : '',
                        $c->paidByUser?->name ?? '',
                        $c->cancellation_reason ?? '',
                        $c->notes ?? '',
                    ]);
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    /**
     * Build filtered query matching user inputs.
     */
    protected function buildFilteredQuery(Request $request, int $holdingDays): Builder
    {
        return EmployeeCommission::query()
            ->when($request->employee_id, fn ($q, $id) => $q->where('employee_id', $id))
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->when($request->type, fn ($q, $type) => $q->where('type', $type))
            ->when($request->from, fn ($q, $from) => $q->whereDate('created_at', '>=', $from))
            ->when($request->to, fn ($q, $to) => $q->whereDate('created_at', '<=', $to))
            ->when($request->payment_method, function ($q, $method) {
                if (str_starts_with($method, 'bank_')) {
                    $bankId = (int) substr($method, 5);
                    $q->where('payment_bank_id', $bankId);
                } else {
                    $q->where('payment_method', $method);
                }
            })
            ->when($request->maturity, function ($q, $maturity) use ($holdingDays) {
                if ($holdingDays <= 0) {
                    return;
                }
                $maturedCutoff = now()->subDays($holdingDays);
                if ($maturity === 'matured') {
                    $q->where('status', EmployeeCommission::STATUS_PENDING)
                        ->where(function ($sub) use ($maturedCutoff) {
                            $sub->where('type', '!=', EmployeeCommission::TYPE_SALE)
                                ->orWhere('created_at', '<=', $maturedCutoff);
                        });
                } elseif ($maturity === 'holding') {
                    $q->where('status', EmployeeCommission::STATUS_PENDING)
                        ->where('type', EmployeeCommission::TYPE_SALE)
                        ->where('created_at', '>', $maturedCutoff);
                }
            })
            ->when($request->search, function ($q, $search) {
                $term = '%'.trim((string) $search).'%';
                $trimmedSearch = trim((string) $search);
                $q->where(function ($sub) use ($term, $trimmedSearch) {
                    if (is_numeric($trimmedSearch)) {
                        $sub->where('id', (int) $trimmedSearch);
                    }
                    $sub->orWhere('payment_reference', 'like', $term)
                        ->orWhere('notes', 'like', $term)
                        ->orWhereHas('salesOrder', fn ($so) => $so->where('order_number', 'like', $term))
                        ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $term)->orWhere('phone', 'like', $term))
                        ->orWhereHas('employee', fn ($e) => $e->where('first_name', 'like', $term)
                            ->orWhere('last_name', 'like', $term)
                            ->orWhere('employee_id', 'like', $term)
                        );
                });
            });
    }

    /**
     * Compute staff payroll aggregation summary by employee.
     */
    protected function calculateStaffPayrollSummary(int $holdingDays): Collection
    {
        $employees = Employee::has('commissions')
            ->withCount([
                'commissions as total_commissions_count',
                'commissions as pending_commissions_count' => fn ($q) => $q->where('status', EmployeeCommission::STATUS_PENDING),
                'commissions as paid_commissions_count' => fn ($q) => $q->where('status', EmployeeCommission::STATUS_PAID),
            ])
            ->withSum(['commissions as total_amount' => fn ($q) => $q], 'amount')
            ->withSum(['commissions as pending_amount' => fn ($q) => $q->where('status', EmployeeCommission::STATUS_PENDING)], 'amount')
            ->withSum(['commissions as paid_amount' => fn ($q) => $q->where('status', EmployeeCommission::STATUS_PAID)], 'amount')
            ->orderBy('first_name')
            ->get();

        return $employees;
    }

    /**
     * Parse date presets into from/to parameters if date_preset is selected.
     */
    protected function applyDatePresets(Request $request): void
    {
        $preset = $request->query('date_preset');
        if (! $preset || $request->filled('from') || $request->filled('to')) {
            return;
        }

        switch ($preset) {
            case 'today':
                $request->merge(['from' => today()->toDateString(), 'to' => today()->toDateString()]);
                break;
            case 'yesterday':
                $yesterday = today()->subDay()->toDateString();
                $request->merge(['from' => $yesterday, 'to' => $yesterday]);
                break;
            case 'this_week':
                $request->merge(['from' => now()->startOfWeek()->toDateString(), 'to' => now()->endOfWeek()->toDateString()]);
                break;
            case 'this_month':
                $request->merge(['from' => now()->startOfMonth()->toDateString(), 'to' => now()->endOfMonth()->toDateString()]);
                break;
            case 'last_month':
                $request->merge(['from' => now()->subMonth()->startOfMonth()->toDateString(), 'to' => now()->subMonth()->endOfMonth()->toDateString()]);
                break;
        }
    }

    /**
     * Reusable validation for payment requests.
     */
    protected function validatePaymentRequest(Request $request, bool $isMultiple = false): array
    {
        $rules = [
            'payment_method' => [
                'required',
                'string',
                function ($attribute, $value, $fail) {
                    $fixed = [
                        Payment::METHOD_CASH,
                        Payment::METHOD_CARD,
                        Payment::METHOD_BKASH,
                        Payment::METHOD_NAGAD,
                        Payment::METHOD_ROCKET,
                        Payment::METHOD_SSLCOMMERZ,
                    ];
                    if (in_array($value, $fixed, true)) {
                        return;
                    }
                    if (preg_match('/^bank_(\d+)$/', $value, $m)) {
                        if (! Bank::where('id', (int) $m[1])->where('is_active', true)->exists()) {
                            $fail(__('Selected bank is invalid or inactive.'));
                        }

                        return;
                    }
                    $fail(__('Invalid payment method.'));
                },
            ],
            'payment_bank_id' => 'nullable|exists:banks,id',
            'payment_reference' => 'nullable|string|max:100',
        ];

        if ($isMultiple) {
            $rules['commission_ids'] = 'required|array';
            $rules['commission_ids.*'] = 'integer|exists:employee_commissions,id';
        }

        return $request->validate($rules);
    }

    /**
     * Extract normalized payment method and bank id.
     */
    protected function extractPaymentMethodAndBank(string $paymentMethod, ?int $bankId): array
    {
        if (preg_match('/^bank_(\d+)$/', $paymentMethod, $m)) {
            return [Payment::METHOD_BANK, (int) $m[1]];
        }

        return [$paymentMethod, $bankId];
    }

    protected function redirectToReturnOrIndex(Request $request): RedirectResponse
    {
        return $request->filled('return_to')
            ? redirect()->to($request->get('return_to'))
            : redirect()->route('commissions.index');
    }
}
