<?php

declare(strict_types=1);

namespace App\Modules\Banking\Actions;

use App\Modules\Banking\Dtos\PaymentFilterDto;
use App\Modules\Banking\Dtos\UnifiedPaymentTransactionDto;
use App\Modules\Purchase\Models\PurchaseOrderPayment;
use App\Modules\Sales\Models\Payment;
use App\Ship\Abstracts\Actions\Action;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ListPaymentTransactionsAction extends Action
{
    /**
     * Run the action to retrieve filtered unified payment transactions and financial summary.
     */
    public function run(Request|PaymentFilterDto $input): array
    {
        $dto = $input instanceof PaymentFilterDto ? $input : PaymentFilterDto::fromRequest($input);

        // 1. Build queries
        $includeCustomer = in_array($dto->partyType, ['all', 'customer'], true);
        $includeSupplier = in_array($dto->partyType, ['all', 'supplier'], true);

        $customerQuery = $this->buildCustomerPaymentsQuery($dto);
        $supplierQuery = $this->buildSupplierPaymentsQuery($dto);

        // 2. Fetch all matching records for statistics & pagination
        $customerRecords = $includeCustomer ? $customerQuery->get() : collect();
        $supplierRecords = $includeSupplier ? $supplierQuery->get() : collect();

        // 3. Compute Summary Statistics
        $summary = $this->computeSummaryStatistics($customerRecords, $supplierRecords);

        // 4. Map into Unified DTO items
        $unifiedItems = collect();

        if ($includeCustomer) {
            foreach ($customerRecords as $p) {
                $unifiedItems->push($this->mapCustomerPaymentToDto($p));
            }
        }

        if ($includeSupplier) {
            foreach ($supplierRecords as $pop) {
                $unifiedItems->push($this->mapSupplierPaymentToDto($pop));
            }
        }

        // 5. Sort Unified Collection
        $unifiedItems = $this->sortTransactions($unifiedItems, $dto->sortBy, $dto->sortDir);

        // 6. Paginate Unified Collection
        $paginated = $this->paginateCollection($unifiedItems, $dto->perPage, $dto->page);

        // 7. Reference dictionaries for filters
        $paymentMethods = $this->getAvailablePaymentMethods();
        $statuses = $this->getAvailableStatuses();
        $partyTypes = [
            'all' => 'All Transactions',
            'customer' => 'Customer Payments (Inflow)',
            'supplier' => 'Supplier Payments (Outflow)',
        ];

        return [
            'transactions' => $paginated,
            'summary' => $summary,
            'paymentMethods' => $paymentMethods,
            'statuses' => $statuses,
            'partyTypes' => $partyTypes,
            'filter' => $dto,
        ];
    }

    protected function buildCustomerPaymentsQuery(PaymentFilterDto $dto)
    {
        $query = Payment::query()
            ->with(['salesOrder.customer', 'salesOrder.warehouse', 'bank']);

        if ($dto->search) {
            $search = $dto->search;
            $query->where(function ($q) use ($search) {
                $q->where('payment_number', 'ilike', "%{$search}%")
                    ->orWhere('transaction_id', 'ilike', "%{$search}%")
                    ->orWhere('reference_number', 'ilike', "%{$search}%")
                    ->orWhere('notes', 'ilike', "%{$search}%")
                    ->orWhereHas('salesOrder', function ($sq) use ($search) {
                        $sq->where('order_number', 'ilike', "%{$search}%")
                            ->orWhereHas('customer', function ($cq) use ($search) {
                                $cq->where('name', 'ilike', "%{$search}%")
                                    ->orWhere('phone', 'ilike', "%{$search}%")
                                    ->orWhere('email', 'ilike', "%{$search}%");
                            });
                    });
            });
        }

        if ($dto->paymentMethod) {
            $method = $dto->paymentMethod;
            if ($method === 'bank' || $method === 'bank_transfer') {
                $query->where(function ($q) {
                    $q->where('payment_method', 'bank')
                        ->orWhereNotNull('bank_id');
                });
            } else {
                $query->where('payment_method', $method);
            }
        }

        if ($dto->status) {
            $query->where('status', $dto->status);
        }

        if ($dto->dateFrom) {
            $query->where(function ($q) use ($dto) {
                $q->whereDate('paid_at', '>=', $dto->dateFrom)
                    ->orWhere(function ($sub) use ($dto) {
                        $sub->whereNull('paid_at')
                            ->whereDate('created_at', '>=', $dto->dateFrom);
                    });
            });
        }

        if ($dto->dateTo) {
            $query->where(function ($q) use ($dto) {
                $q->whereDate('paid_at', '<=', $dto->dateTo)
                    ->orWhere(function ($sub) use ($dto) {
                        $sub->whereNull('paid_at')
                            ->whereDate('created_at', '<=', $dto->dateTo);
                    });
            });
        }

        return $query;
    }

    protected function buildSupplierPaymentsQuery(PaymentFilterDto $dto)
    {
        $query = PurchaseOrderPayment::query()
            ->with(['purchaseOrder.supplier', 'purchaseOrder.warehouse']);

        if ($dto->search) {
            $search = $dto->search;
            $query->where(function ($q) use ($search) {
                $q->where('payment_number', 'ilike', "%{$search}%")
                    ->orWhere('transaction_id', 'ilike', "%{$search}%")
                    ->orWhere('reference_number', 'ilike', "%{$search}%")
                    ->orWhere('notes', 'ilike', "%{$search}%")
                    ->orWhereHas('purchaseOrder', function ($sq) use ($search) {
                        $sq->where('order_number', 'ilike', "%{$search}%")
                            ->orWhereHas('supplier', function ($cq) use ($search) {
                                $cq->where('name', 'ilike', "%{$search}%")
                                    ->orWhere('company_name', 'ilike', "%{$search}%")
                                    ->orWhere('phone', 'ilike', "%{$search}%")
                                    ->orWhere('email', 'ilike', "%{$search}%");
                            });
                    });
            });
        }

        if ($dto->paymentMethod) {
            $method = $dto->paymentMethod;
            if ($method === 'bank') {
                $query->whereIn('payment_method', ['bank', 'bank_transfer']);
            } else {
                $query->where('payment_method', $method);
            }
        }

        if ($dto->status) {
            $query->where('status', $dto->status);
        }

        if ($dto->dateFrom) {
            $query->where(function ($q) use ($dto) {
                $q->whereDate('paid_at', '>=', $dto->dateFrom)
                    ->orWhere(function ($sub) use ($dto) {
                        $sub->whereNull('paid_at')
                            ->whereDate('created_at', '>=', $dto->dateFrom);
                    });
            });
        }

        if ($dto->dateTo) {
            $query->where(function ($q) use ($dto) {
                $q->whereDate('paid_at', '<=', $dto->dateTo)
                    ->orWhere(function ($sub) use ($dto) {
                        $sub->whereNull('paid_at')
                            ->whereDate('created_at', '<=', $dto->dateTo);
                    });
            });
        }

        return $query;
    }

    protected function mapCustomerPaymentToDto(Payment $p): UnifiedPaymentTransactionDto
    {
        $order = $p->salesOrder;
        $customer = $order?->customer;
        $methodLabel = $this->formatMethodLabel($p->payment_method);
        $statusLabel = ucfirst($p->status ?? 'pending');
        $paidDate = $p->paid_at ?? $p->created_at;

        return new UnifiedPaymentTransactionDto(
            id: 'cust_'.$p->id,
            rawId: $p->id,
            type: 'customer',
            direction: 'inflow',
            paymentNumber: (string) ($p->payment_number ?? 'PAY-'.$p->id),
            orderNumber: $order?->order_number,
            orderId: $order?->id,
            orderUrl: $order ? route('sales-orders.show', $order->id) : null,
            partyType: 'Customer',
            partyName: $customer?->name ?? 'Walk-in Customer',
            partyPhone: $customer?->phone,
            partyEmail: $customer?->email,
            partyId: $customer?->id,
            partyUrl: $customer ? route('customers.show', $customer->id) : null,
            paymentMethod: (string) $p->payment_method,
            paymentMethodLabel: $methodLabel,
            amount: (float) $p->amount,
            status: (string) ($p->status ?? 'completed'),
            statusLabel: $statusLabel,
            transactionId: $p->transaction_id,
            referenceNumber: $p->reference_number,
            paidAt: $paidDate,
            processedByName: null,
            notes: $p->notes,
            bankName: $p->bank?->name,
            warehouseName: $order?->warehouse?->name,
            itemsCount: $order?->items?->count() ?? 0,
            rawModel: $p->toArray()
        );
    }

    protected function mapSupplierPaymentToDto(PurchaseOrderPayment $pop): UnifiedPaymentTransactionDto
    {
        $order = $pop->purchaseOrder;
        $supplier = $order?->supplier;
        $methodLabel = $this->formatMethodLabel($pop->payment_method);
        $statusLabel = ucfirst($pop->status ?? 'completed');
        $paidDate = $pop->paid_at ?? $pop->created_at;

        return new UnifiedPaymentTransactionDto(
            id: 'supp_'.$pop->id,
            rawId: $pop->id,
            type: 'supplier',
            direction: 'outflow',
            paymentNumber: (string) ($pop->payment_number ?? 'POP-'.$pop->id),
            orderNumber: $order?->order_number,
            orderId: $order?->id,
            orderUrl: $order ? route('purchase-orders.show', $order->id) : null,
            partyType: 'Supplier',
            partyName: $supplier?->name ?? $supplier?->company_name ?? 'Direct Supplier',
            partyPhone: $supplier?->phone,
            partyEmail: $supplier?->email,
            partyId: $supplier?->id,
            partyUrl: $supplier ? route('suppliers.show', $supplier->id) : null,
            paymentMethod: (string) $pop->payment_method,
            paymentMethodLabel: $methodLabel,
            amount: (float) $pop->amount,
            status: (string) ($pop->status ?? 'completed'),
            statusLabel: $statusLabel,
            transactionId: $pop->transaction_id,
            referenceNumber: $pop->reference_number,
            paidAt: $paidDate,
            processedByName: null,
            notes: $pop->notes,
            bankName: null,
            warehouseName: $order?->warehouse?->name,
            itemsCount: 0,
            rawModel: $pop->toArray()
        );
    }

    protected function computeSummaryStatistics(Collection $customerRecords, Collection $supplierRecords): array
    {
        $today = Carbon::today();

        $completedCust = $customerRecords->where('status', 'completed');
        $completedSupp = $supplierRecords->where('status', 'completed');

        $totalInflow = (float) $completedCust->sum('amount');
        $totalOutflow = (float) $completedSupp->sum('amount');
        $netCashFlow = $totalInflow - $totalOutflow;

        $totalCount = $customerRecords->count() + $supplierRecords->count();
        $customerCount = $customerRecords->count();
        $supplierCount = $supplierRecords->count();

        $completedCount = $completedCust->count() + $completedSupp->count();
        $pendingCount = $customerRecords->whereIn('status', ['pending', 'processing'])->count()
            + $supplierRecords->whereIn('status', ['pending', 'processing'])->count();
        $failedCount = $customerRecords->whereIn('status', ['failed', 'cancelled'])->count()
            + $supplierRecords->whereIn('status', ['failed', 'cancelled'])->count();

        // Today's collections
        $todayInflow = (float) $customerRecords->filter(function ($item) use ($today) {
            $d = $item->paid_at ?? $item->created_at;

            return $d && Carbon::parse($d)->isSameDay($today) && $item->status === 'completed';
        })->sum('amount');

        $todayOutflow = (float) $supplierRecords->filter(function ($item) use ($today) {
            $d = $item->paid_at ?? $item->created_at;

            return $d && Carbon::parse($d)->isSameDay($today) && $item->status === 'completed';
        })->sum('amount');

        $todayTransactionsCount = $customerRecords->filter(fn ($i) => ($i->paid_at ?? $i->created_at) && Carbon::parse($i->paid_at ?? $i->created_at)->isSameDay($today))->count()
            + $supplierRecords->filter(fn ($i) => ($i->paid_at ?? $i->created_at) && Carbon::parse($i->paid_at ?? $i->created_at)->isSameDay($today))->count();

        // Method Breakdown
        $methodBreakdown = [
            'cash' => [
                'count' => $customerRecords->where('payment_method', 'cash')->count() + $supplierRecords->where('payment_method', 'cash')->count(),
                'amount' => $customerRecords->where('payment_method', 'cash')->where('status', 'completed')->sum('amount') + $supplierRecords->where('payment_method', 'cash')->where('status', 'completed')->sum('amount'),
            ],
            'card' => [
                'count' => $customerRecords->where('payment_method', 'card')->count() + $supplierRecords->where('payment_method', 'card')->count(),
                'amount' => $customerRecords->where('payment_method', 'card')->where('status', 'completed')->sum('amount') + $supplierRecords->where('payment_method', 'card')->where('status', 'completed')->sum('amount'),
            ],
            'mobile' => [
                'count' => $customerRecords->whereIn('payment_method', ['bkash', 'nagad', 'rocket'])->count() + $supplierRecords->whereIn('payment_method', ['bkash', 'nagad', 'rocket'])->count(),
                'amount' => $customerRecords->whereIn('payment_method', ['bkash', 'nagad', 'rocket'])->where('status', 'completed')->sum('amount') + $supplierRecords->whereIn('payment_method', ['bkash', 'nagad', 'rocket'])->where('status', 'completed')->sum('amount'),
            ],
            'bank' => [
                'count' => $customerRecords->whereIn('payment_method', ['bank', 'bank_transfer', 'cheque'])->count() + $supplierRecords->whereIn('payment_method', ['bank', 'bank_transfer', 'cheque'])->count(),
                'amount' => $customerRecords->whereIn('payment_method', ['bank', 'bank_transfer', 'cheque'])->where('status', 'completed')->sum('amount') + $supplierRecords->whereIn('payment_method', ['bank', 'bank_transfer', 'cheque'])->where('status', 'completed')->sum('amount'),
            ],
            'online' => [
                'count' => $customerRecords->whereIn('payment_method', ['sslcommerz', 'uddoktapay', 'piprapay'])->count(),
                'amount' => $customerRecords->whereIn('payment_method', ['sslcommerz', 'uddoktapay', 'piprapay'])->where('status', 'completed')->sum('amount'),
            ],
        ];

        return [
            'total_inflow' => $totalInflow,
            'total_outflow' => $totalOutflow,
            'net_cash_flow' => $netCashFlow,
            'total_count' => $totalCount,
            'customer_count' => $customerCount,
            'supplier_count' => $supplierCount,
            'completed_count' => $completedCount,
            'pending_count' => $pendingCount,
            'failed_count' => $failedCount,
            'today_inflow' => $todayInflow,
            'today_outflow' => $todayOutflow,
            'today_transactions_count' => $todayTransactionsCount,
            'method_breakdown' => $methodBreakdown,
        ];
    }

    protected function sortTransactions(Collection $collection, string $sortBy, string $sortDir): Collection
    {
        $isDesc = $sortDir === 'desc';

        return $collection->sortBy(function (UnifiedPaymentTransactionDto $item) use ($sortBy) {
            return match ($sortBy) {
                'amount' => $item->amount,
                'party_name' => strtolower($item->partyName),
                'payment_number' => $item->paymentNumber,
                'status' => $item->status,
                'type' => $item->type,
                default => $item->paidAt ? $item->paidAt->timestamp : 0,
            };
        }, SORT_REGULAR, $isDesc)->values();
    }

    protected function paginateCollection(Collection $collection, int $perPage, int $currentPage): LengthAwarePaginator
    {
        $total = $collection->count();
        $results = $collection->slice(($currentPage - 1) * $perPage, $perPage)->values();

        return new LengthAwarePaginator(
            $results,
            $total,
            $perPage,
            $currentPage,
            [
                'path' => request()->url(),
                'query' => request()->query(),
            ]
        );
    }

    protected function formatMethodLabel(?string $method): string
    {
        return match (strtolower((string) $method)) {
            'cash' => 'Cash',
            'card' => 'Card',
            'bkash' => 'bKash',
            'nagad' => 'Nagad',
            'rocket' => 'Rocket',
            'bank', 'bank_transfer' => 'Bank Transfer',
            'cheque' => 'Cheque',
            'sslcommerz' => 'SSLCommerz',
            'credit' => 'Credit',
            'store_credit' => 'Store Credit',
            'uddoktapay' => 'UddoktaPay',
            'piprapay' => 'PipraPay',
            default => ucfirst(str_replace('_', ' ', (string) $method)),
        };
    }

    protected function getAvailablePaymentMethods(): array
    {
        return [
            'cash' => 'Cash',
            'card' => 'Card',
            'bkash' => 'bKash',
            'nagad' => 'Nagad',
            'rocket' => 'Rocket',
            'bank' => 'Bank Transfer',
            'cheque' => 'Cheque',
            'sslcommerz' => 'SSLCommerz',
            'credit' => 'Credit',
            'store_credit' => 'Store Credit',
        ];
    }

    protected function getAvailableStatuses(): array
    {
        return [
            'completed' => 'Completed',
            'pending' => 'Pending',
            'processing' => 'Processing',
            'failed' => 'Failed',
            'refunded' => 'Refunded',
            'cancelled' => 'Cancelled',
        ];
    }
}
