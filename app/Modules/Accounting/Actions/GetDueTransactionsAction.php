<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Actions;

use App\Modules\Accounting\Dtos\DueTransactionFilterDto;
use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Models\CustomerDueTransaction;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Models\PurchaseOrderPayment;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Settings\Models\Setting;
use App\Ship\Abstracts\Actions\Action;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GetDueTransactionsAction extends Action
{
    /**
     * Run action to fetch and compute due transactions data and statistics.
     */
    public function run(Request|DueTransactionFilterDto $input): array
    {
        $dto = $input instanceof DueTransactionFilterDto ? $input : DueTransactionFilterDto::fromRequest($input);

        $currency = (string) Setting::getValue('currency', 'BDT');
        $periodLabel = $this->resolvePeriodLabel($dto->period, $dto->dateFrom, $dto->dateTo);
        $likeOp = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        $type = $dto->type;
        $showSales = in_array($type, ['all', 'sales'], true);
        $showCustomerDirect = in_array($type, ['all', 'sales', 'customer_direct'], true);
        $showPurchase = in_array($type, ['all', 'purchase'], true);

        // 1. Sales Due Orders (Outstanding Invoiced Customer Receivables)
        $salesDue = collect();
        $totalSalesDue = 0.0;
        $salesDueCount = 0;

        if ($showSales) {
            $salesQuery = SalesOrder::query()
                ->with(['customer', 'warehouse'])
                ->where('due_amount', '>', 0)
                ->whereNotIn('status', [SalesOrder::STATUS_VOIDED, SalesOrder::STATUS_CANCELLED, SalesOrder::STATUS_REFUNDED]);

            if ($dto->search) {
                $search = $dto->search;
                $salesQuery->where(function ($q) use ($search, $likeOp) {
                    $q->where('order_number', $likeOp, "%{$search}%")
                        ->orWhereHas('customer', function ($cq) use ($search, $likeOp) {
                            $cq->where('name', $likeOp, "%{$search}%")
                                ->orWhere('phone', $likeOp, "%{$search}%")
                                ->orWhere('business_name', $likeOp, "%{$search}%");
                        });
                });
            }

            $totalSalesDue = (float) (clone $salesQuery)->sum('due_amount');
            $salesDueCount = (int) (clone $salesQuery)->count();
            $salesDue = $salesQuery->orderBy('order_date', 'desc')
                ->orderBy('id', 'desc')
                ->paginate($dto->perPage, ['*'], 'sales_page', $dto->salesPage);
        }

        // 2. Customer Opening / Direct Due (Manual & Opening Receivables)
        $customerDirectDue = collect();
        $totalCustomerDirectDue = 0.0;
        $customerDirectDueCount = 0;

        if ($showCustomerDirect) {
            $custQuery = Customer::query()
                ->with(['assignedEmployee', 'assignedUser', 'salesOrders' => function ($sq) {
                    $sq->where('status', SalesOrder::STATUS_COMPLETED)
                        ->where('payment_status', '!=', 'paid')
                        ->where('due_amount', '>', 0);
                }])
                ->where('due_balance', '>', 0);

            if ($dto->search) {
                $search = $dto->search;
                $custQuery->where(function ($q) use ($search, $likeOp) {
                    $q->where('name', $likeOp, "%{$search}%")
                        ->orWhere('phone', $likeOp, "%{$search}%")
                        ->orWhere('business_name', $likeOp, "%{$search}%")
                        ->orWhere('email', $likeOp, "%{$search}%");
                });
            }

            $totalCustomerDirectDue = (float) (clone $custQuery)->sum('due_balance');
            $customerDirectDueCount = (int) (clone $custQuery)->count();
            $customerDirectDue = $custQuery->orderByDesc('due_balance')
                ->orderByDesc('id')
                ->paginate($dto->perPage, ['*'], 'customer_due_page', $dto->customerDuePage);
        }

        // 3. Purchase Due Orders (Outstanding Supplier Payables)
        $purchasesDue = collect();
        $totalPurchaseDue = 0.0;
        $purchasesDueCount = 0;

        if ($showPurchase) {
            $purchaseQuery = PurchaseOrder::query()
                ->with(['supplier', 'warehouse'])
                ->where('due_amount', '>', 0)
                ->where('status', '!=', PurchaseOrder::STATUS_CANCELLED);

            if ($dto->search) {
                $search = $dto->search;
                $purchaseQuery->where(function ($q) use ($search, $likeOp) {
                    $q->where('po_number', $likeOp, "%{$search}%")
                        ->orWhereHas('supplier', function ($sq) use ($search, $likeOp) {
                            $sq->where('name', $likeOp, "%{$search}%")
                                ->orWhere('company_name', $likeOp, "%{$search}%")
                                ->orWhere('phone', $likeOp, "%{$search}%");
                        });
                });
            }

            $totalPurchaseDue = (float) (clone $purchaseQuery)->sum('due_amount');
            $purchasesDueCount = (int) (clone $purchaseQuery)->count();
            $purchasesDue = $purchaseQuery->orderBy('order_date', 'desc')
                ->orderBy('id', 'desc')
                ->paginate($dto->perPage, ['*'], 'purchase_page', $dto->purchasePage);
        }

        // 4. Sales Due Collections in Period (Order Payments)
        $salesCollections = collect();
        $salesCollectionTotal = 0.0;
        $salesCollectionCount = 0;

        if ($showSales) {
            $salesColQuery = $this->buildSalesDueCollectionsQuery($dto->dateFrom, $dto->dateTo, $dto->search);
            $salesCollectionTotal = (float) (clone $salesColQuery)->sum('amount');
            $salesCollectionCount = (int) (clone $salesColQuery)->count();
            $salesCollections = $salesColQuery->orderByDesc('paid_at')
                ->orderByDesc('id')
                ->paginate($dto->perPage, ['*'], 'sales_pay_page', $dto->salesPayPage);
        }

        // 5. Customer Direct Due Collections in Period
        $directDueCollections = collect();
        $directDueCollectionTotal = 0.0;
        $directDueCollectionCount = 0;

        if ($showCustomerDirect || $showSales) {
            $directDueColQuery = $this->buildDirectDueCollectionsQuery($dto->dateFrom, $dto->dateTo, $dto->search);
            $directDueCollectionTotal = (float) (clone $directDueColQuery)->sum('amount');
            $directDueCollectionCount = (int) (clone $directDueColQuery)->count();
            $directDueCollections = $directDueColQuery->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate($dto->perPage, ['*'], 'direct_pay_page', 1);
        }

        // 6. Purchase Due Payments in Period
        $purchasePayments = collect();
        $purchasePaymentTotal = 0.0;
        $purchasePaymentCount = 0;

        if ($showPurchase) {
            $purchasePayQuery = $this->buildPurchaseDuePaymentsQuery($dto->dateFrom, $dto->dateTo, $dto->search);
            $purchasePaymentTotal = (float) (clone $purchasePayQuery)->sum('amount');
            $purchasePaymentCount = (int) (clone $purchasePayQuery)->count();
            $purchasePayments = $purchasePayQuery->orderByDesc('paid_at')
                ->orderByDesc('id')
                ->paginate($dto->perPage, ['*'], 'purchase_pay_page', $dto->purchasePayPage);
        }

        // Combined Financial Totals
        $totalCustomerReceivables = $totalSalesDue + $totalCustomerDirectDue;
        $totalReceivablesCount = $salesDueCount + $customerDirectDueCount;
        $combinedSalesCollectionTotal = $salesCollectionTotal + $directDueCollectionTotal;
        $combinedSalesCollectionCount = $salesCollectionCount + $directDueCollectionCount;

        // Unique Due Customers Count (for bulk notification)
        $uniqueDueCustomersCount = Customer::query()
            ->where(function ($q) {
                $q->where('due_balance', '>', 0)
                    ->orWhereHas('salesOrders', function ($sq) {
                        $sq->where('due_amount', '>', 0)
                            ->whereNotIn('status', [SalesOrder::STATUS_VOIDED, SalesOrder::STATUS_CANCELLED, SalesOrder::STATUS_REFUNDED]);
                    });
            })->count();

        // Notification Settings & Gateway Status
        $storeName = (string) Setting::getValue('store_name', config('app.name', 'MaccPro'));
        $notificationConfig = [
            'sms_enabled' => (bool) Setting::getValue('sms_enabled', false),
            'email_enabled' => (bool) Setting::getValue('email_enabled', false),
            'whatsapp_enabled' => (bool) Setting::getValue('whatsapp_enabled', false),
            'store_name' => $storeName,
            'default_template' => (string) Setting::getValue('notify_due_reminder_template', "Dear {customer_name},\nThis is a friendly reminder that you have an outstanding due balance of {due_amount} with {$storeName}. Please settle the due amount at your earliest convenience.\n\nThank you,\n{$storeName}"),
            'default_subject' => (string) Setting::getValue('notify_due_reminder_email_subject', "Due Payment Reminder - {$storeName}"),
        ];

        // Summary Data
        $summary = [
            'total_sales_due' => $totalSalesDue,
            'total_customer_direct_due' => $totalCustomerDirectDue,
            'total_customer_receivables' => $totalCustomerReceivables,
            'total_purchase_due' => $totalPurchaseDue,
            'net_due_position' => $totalCustomerReceivables - $totalPurchaseDue,
            'sales_due_count' => $salesDueCount,
            'customer_direct_due_count' => $customerDirectDueCount,
            'total_receivables_count' => $totalReceivablesCount,
            'unique_due_customers_count' => $uniqueDueCustomersCount,
            'purchase_due_count' => $purchasesDueCount,
            'sales_due_collection' => $combinedSalesCollectionTotal,
            'sales_order_due_collection' => $salesCollectionTotal,
            'customer_direct_due_collection' => $directDueCollectionTotal,
            'purchase_due_payment' => $purchasePaymentTotal,
            'sales_collection_count' => $combinedSalesCollectionCount,
            'purchase_payment_count' => $purchasePaymentCount,
        ];

        return [
            'type' => $type,
            'period' => $dto->period,
            'dateFrom' => $dto->dateFrom,
            'dateTo' => $dto->dateTo,
            'search' => $dto->search,
            'periodLabel' => $periodLabel,
            'currency' => $currency,
            'summary' => $summary,
            'salesDue' => $salesDue,
            'customerDirectDue' => $customerDirectDue,
            'purchasesDue' => $purchasesDue,
            'salesCollections' => $salesCollections,
            'directDueCollections' => $directDueCollections,
            'purchasePayments' => $purchasePayments,
            'totalSalesDue' => $totalSalesDue,
            'totalCustomerDirectDue' => $totalCustomerDirectDue,
            'totalCustomerReceivables' => $totalCustomerReceivables,
            'totalPurchaseDue' => $totalPurchaseDue,
            'notificationConfig' => $notificationConfig,
            'filter' => $dto,
        ];
    }

    protected function buildSalesDueCollectionsQuery(?string $dateFrom, ?string $dateTo, ?string $search)
    {
        $query = Payment::query()
            ->with(['salesOrder.customer'])
            ->where('status', Payment::STATUS_COMPLETED);

        // Scope to payments that represent due collections
        $query->where(function ($q) {
            $q->whereRaw('(
                SELECT COUNT(*) FROM payments AS earlier
                WHERE earlier.sales_order_id = payments.sales_order_id
                AND earlier.id < payments.id
            ) > 0')
                ->orWhereRaw('payments.amount < (
                SELECT total_amount FROM sales_orders
                WHERE sales_orders.id = payments.sales_order_id
            )')
                ->orWhereExists(function ($sub) {
                    $sub->select(DB::raw('1'))
                        ->from('sales_orders as so')
                        ->whereColumn('so.id', 'payments.sales_order_id')
                        ->whereIn('so.payment_method', ['credit', 'due', 'mixed']);
                });
        });

        if ($dateFrom) {
            $query->whereDate(DB::raw('COALESCE(paid_at, created_at)'), '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate(DB::raw('COALESCE(paid_at, created_at)'), '<=', $dateTo);
        }

        if ($search) {
            $likeOp = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($search, $likeOp) {
                $q->where('payment_number', $likeOp, "%{$search}%")
                    ->orWhere('transaction_id', $likeOp, "%{$search}%")
                    ->orWhereHas('salesOrder', function ($sq) use ($search, $likeOp) {
                        $sq->where('order_number', $likeOp, "%{$search}%")
                            ->orWhereHas('customer', function ($cq) use ($search, $likeOp) {
                                $cq->where('name', $likeOp, "%{$search}%")
                                    ->orWhere('phone', $likeOp, "%{$search}%");
                            });
                    });
            });
        }

        return $query;
    }

    protected function buildPurchaseDuePaymentsQuery(?string $dateFrom, ?string $dateTo, ?string $search)
    {
        $query = PurchaseOrderPayment::query()
            ->with(['purchaseOrder.supplier'])
            ->where('status', PurchaseOrderPayment::STATUS_COMPLETED);

        if ($dateFrom) {
            $query->whereDate(DB::raw('COALESCE(paid_at, created_at)'), '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate(DB::raw('COALESCE(paid_at, created_at)'), '<=', $dateTo);
        }

        if ($search) {
            $likeOp = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($search, $likeOp) {
                $q->where('payment_number', $likeOp, "%{$search}%")
                    ->orWhere('transaction_id', $likeOp, "%{$search}%")
                    ->orWhereHas('purchaseOrder', function ($sq) use ($search, $likeOp) {
                        $sq->where('po_number', $likeOp, "%{$search}%")
                            ->orWhereHas('supplier', function ($cq) use ($search, $likeOp) {
                                $cq->where('name', $likeOp, "%{$search}%")
                                    ->orWhere('company_name', $likeOp, "%{$search}%")
                                    ->orWhere('phone', $likeOp, "%{$search}%");
                            });
                    });
            });
        }

        return $query;
    }

    protected function buildDirectDueCollectionsQuery(?string $dateFrom, ?string $dateTo, ?string $search)
    {
        $query = CustomerDueTransaction::query()
            ->with(['customer', 'creator'])
            ->whereIn('type', [CustomerDueTransaction::TYPE_PAYMENT, 'credit', 'payment']);

        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        if ($search) {
            $likeOp = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($search, $likeOp) {
                $q->where('note', $likeOp, "%{$search}%")
                    ->orWhere('payment_method', $likeOp, "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search, $likeOp) {
                        $cq->where('name', $likeOp, "%{$search}%")
                            ->orWhere('phone', $likeOp, "%{$search}%")
                            ->orWhere('business_name', $likeOp, "%{$search}%");
                    });
            });
        }

        return $query;
    }

    protected function resolvePeriodLabel(string $period, ?string $dateFrom, ?string $dateTo): string
    {
        return match ($period) {
            'today' => 'Today',
            'this_week' => 'This Week',
            'this_month' => 'This Month',
            'custom' => ($dateFrom && $dateTo)
                ? Carbon::parse($dateFrom)->format('M j, Y').' – '.Carbon::parse($dateTo)->format('M j, Y')
                : 'Custom Range',
            default => 'All Time',
        };
    }
}
