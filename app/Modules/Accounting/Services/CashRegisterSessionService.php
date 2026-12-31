<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Services;

use App\Modules\Accounting\Models\CashBankMovement;
use App\Modules\Accounting\Models\CashRegisterSession;
use App\Modules\Accounting\Models\Expense;
use App\Modules\Crm\Models\CustomerDueTransaction;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Purchase\Models\PurchaseOrderPayment;
use App\Modules\Purchase\Models\PurchaseOrderRefund;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesReturnRefund;
use App\Modules\Settings\Models\Setting;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Schema;

class CashRegisterSessionService
{
    /**
     * Safely resolve active cash register session ID for a warehouse/user,
     * guarding against missing tables in test or isolated environments.
     */
    public static function resolveActiveSessionId(?int $warehouseId = null, ?int $userId = null): ?int
    {
        try {
            if (! Schema::hasTable('cash_register_sessions')) {
                return null;
            }

            if ($warehouseId === null && $userId !== null && Schema::hasTable('warehouses')) {
                $warehouseId = Warehouse::resolveDefaultWarehouseId($userId);
            }

            if (! $warehouseId) {
                return null;
            }

            return app(self::class)->getActiveSession($warehouseId, $userId)?->id;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Resolve and normalize transfer timestamp to ensure accurate session inclusion.
     * If only a date (Y-m-d) is supplied, it attaches current time if the date is today,
     * or noon if another date, preventing premature midnight (00:00:00) placement before session open.
     */
    public function normalizeTransferDateTime(?string $input): Carbon
    {
        if (empty($input)) {
            return now();
        }

        $trimmed = trim($input);

        // If string contains time components (T, space, or colon)
        if (str_contains($trimmed, 'T') || str_contains($trimmed, ' ') || str_contains($trimmed, ':')) {
            try {
                return Carbon::parse($trimmed);
            } catch (\Throwable) {
                return now();
            }
        }

        // Date-only string (e.g. Y-m-d)
        try {
            $parsedDate = Carbon::parse($trimmed);
            if ($parsedDate->isToday()) {
                return $parsedDate->setTimeFrom(now());
            }

            return $parsedDate->setTime(12, 0, 0);
        } catch (\Throwable) {
            return now();
        }
    }

    /**
     * Find active cash register session for a warehouse (and optionally user).
     */
    public function getActiveSession(int $warehouseId, ?int $userId = null): ?CashRegisterSession
    {
        if (! Schema::hasTable('cash_register_sessions')) {
            return null;
        }

        $query = CashRegisterSession::query()
            ->where('warehouse_id', $warehouseId)
            ->where('status', CashRegisterSession::STATUS_OPEN);

        if ($userId !== null) {
            // Prioritize user's own open session if exists
            $userSession = (clone $query)->where('user_id', $userId)->orderByDesc('opened_at')->first();
            if ($userSession) {
                return $userSession;
            }
        }

        return $query->orderByDesc('opened_at')->first();
    }

    /**
     * Calculate detailed cash breakdown for a session.
     *
     * @return array{
     *     opening_cash: float,
     *     cash_sales: float,
     *     cash_purchase_payments: float,
     *     expenses: float,
     *     cash_supplier_refunds: float,
     *     customer_cash_refunds: float,
     *     cash_deposits: float,
     *     cash_withdrawals: float,
     *     add_cash: float,
     *     remove_cash: float,
     *     net_cash: float,
     *     expected_cash: float
     * }
     */
    public function calculateSessionCashBreakdown(CashRegisterSession $session, ?CarbonInterface $sessionEnd = null): array
    {
        $sessionEnd = $sessionEnd ?? ($session->closed_at ?? now());
        $warehouseId = (int) $session->warehouse_id;
        $openedAt = $session->opened_at;

        // 1. New Cash Sales (Orders created during this session paid in cash)
        $cashPayments = Payment::query()
            ->where('payment_method', Payment::METHOD_CASH)
            ->where('status', Payment::STATUS_COMPLETED)
            ->where(function ($q) use ($session, $warehouseId, $openedAt, $sessionEnd) {
                $q->where(function ($sessionQ) use ($session, $openedAt) {
                    $sessionQ->where('cash_register_session_id', $session->id)
                        ->where(function ($orderTimeQ) use ($openedAt) {
                            $orderTimeQ->whereNull('sales_order_id')
                                ->orWhereHas('salesOrder', fn ($sq) => $sq->where('created_at', '>=', $openedAt)->whereNotIn('status', [SalesOrder::STATUS_CANCELLED, SalesOrder::STATUS_VOIDED]));
                        });
                })->orWhere(function ($fallbackQ) use ($warehouseId, $openedAt, $sessionEnd) {
                    $fallbackQ->whereNull('cash_register_session_id')
                        ->whereHas('salesOrder', function ($query) use ($warehouseId, $openedAt, $sessionEnd) {
                            $query->where('warehouse_id', $warehouseId)
                                ->where('status', SalesOrder::STATUS_COMPLETED)
                                ->whereBetween('created_at', [$openedAt, $sessionEnd]);
                        })
                        ->where(function ($timeQ) use ($openedAt, $sessionEnd) {
                            $timeQ->whereBetween('paid_at', [$openedAt, $sessionEnd])
                                ->orWhere(function ($subQ) use ($openedAt, $sessionEnd) {
                                    $subQ->whereNull('paid_at')
                                        ->whereBetween('created_at', [$openedAt, $sessionEnd]);
                                });
                        });
                });
            })
            ->with('salesOrder')
            ->get();

        $cashSalesNew = (float) $cashPayments->groupBy(fn (Payment $p) => $p->sales_order_id ? 'order_'.$p->sales_order_id : 'direct_'.$p->id)
            ->sum(function ($group) {
                $first = $group->first();
                $order = $first->salesOrder;
                $groupSum = (float) $group->sum('amount');
                if ($order && $order->total_amount !== null) {
                    $orderCap = min((float) ($order->paid_amount ?? $order->total_amount), (float) $order->total_amount);

                    return min($groupSum, $orderCap);
                }

                return $groupSum;
            });

        if ($cashSalesNew <= 0.001) {
            $cashSalesNew = (float) SalesOrder::query()
                ->where('status', SalesOrder::STATUS_COMPLETED)
                ->where(function ($q) use ($session, $warehouseId, $openedAt, $sessionEnd) {
                    $q->where('cash_register_session_id', $session->id)
                        ->orWhere(function ($fallbackQ) use ($warehouseId, $openedAt, $sessionEnd) {
                            $fallbackQ->whereNull('cash_register_session_id')
                                ->where('warehouse_id', $warehouseId)
                                ->whereBetween('created_at', [$openedAt, $sessionEnd]);
                        });
                })
                ->where(function ($q) {
                    $q->where('payment_method', 'cash')
                        ->orWhereHas('payments', function ($payQ) {
                            $payQ->where('payment_method', 'cash')
                                ->where('status', Payment::STATUS_COMPLETED);
                        });
                })
                ->get()
                ->sum(fn ($so) => min((float) $so->paid_amount, (float) $so->total_amount));
        }

        // 2. Order Due Collections (Cash payments during this session for orders created before this session)
        $cashOrderDues = (float) Payment::query()
            ->where('payment_method', Payment::METHOD_CASH)
            ->where('status', Payment::STATUS_COMPLETED)
            ->where(function ($q) use ($session, $warehouseId, $openedAt, $sessionEnd) {
                $q->where(function ($sessionQ) use ($session, $openedAt) {
                    $sessionQ->where('cash_register_session_id', $session->id)
                        ->whereHas('salesOrder', fn ($orderQ) => $orderQ->where('created_at', '<', $openedAt)->whereNotIn('status', [SalesOrder::STATUS_CANCELLED, SalesOrder::STATUS_VOIDED]));
                })->orWhere(function ($fallbackQ) use ($warehouseId, $openedAt, $sessionEnd) {
                    $fallbackQ->whereNull('cash_register_session_id')
                        ->whereHas('salesOrder', function ($query) use ($warehouseId, $openedAt) {
                            $query->where('warehouse_id', $warehouseId)
                                ->where('status', SalesOrder::STATUS_COMPLETED)
                                ->where('created_at', '<', $openedAt);
                        })
                        ->where(function ($timeQ) use ($openedAt, $sessionEnd) {
                            $timeQ->whereBetween('paid_at', [$openedAt, $sessionEnd])
                                ->orWhere(function ($subQ) use ($openedAt, $sessionEnd) {
                                    $subQ->whereNull('paid_at')
                                        ->whereBetween('created_at', [$openedAt, $sessionEnd]);
                                });
                        });
                });
            })
            ->sum('amount');

        // 3. Direct Customer Due Collections (Opening/Direct due payments received in cash at the counter)
        $cashDirectDues = 0.0;
        if (class_exists(CustomerDueTransaction::class)) {
            $cashDirectDues = (float) CustomerDueTransaction::query()
                ->where('type', CustomerDueTransaction::TYPE_PAYMENT)
                ->where('payment_method', 'cash')
                ->where(function ($q) use ($session, $openedAt, $sessionEnd) {
                    $q->where('cash_register_session_id', $session->id)
                        ->orWhere(function ($fallbackQ) use ($openedAt, $sessionEnd) {
                            $fallbackQ->whereNull('cash_register_session_id')
                                ->whereBetween('created_at', [$openedAt, $sessionEnd]);
                        });
                })
                ->sum('amount');
        }

        $totalDueCollected = $cashOrderDues + $cashDirectDues;
        $totalCashSalesInflow = $cashSalesNew + $totalDueCollected;

        // 4. Cash Purchases Outflow
        $cashPurchasePayments = (float) PurchaseOrderPayment::query()
            ->where('payment_method', 'cash')
            ->where('status', PurchaseOrderPayment::STATUS_COMPLETED)
            ->where(function ($q) use ($session, $warehouseId, $openedAt, $sessionEnd) {
                $q->where('cash_register_session_id', $session->id)
                    ->orWhere(function ($fallbackQ) use ($warehouseId, $openedAt, $sessionEnd) {
                        $fallbackQ->whereNull('cash_register_session_id')
                            ->whereHas('purchaseOrder', function ($query) use ($warehouseId) {
                                $query->where('warehouse_id', $warehouseId);
                            })
                            ->whereBetween('paid_at', [$openedAt, $sessionEnd]);
                    });
            })
            ->sum('amount');

        // 5. Cash Expenses (Only cash payments affect physical cash register drawer)
        $expenses = (float) Expense::query()
            ->where(function ($q) {
                $q->where('payment_method', 'cash')
                    ->orWhereNull('payment_method');
            })
            ->where(function ($q) use ($session, $warehouseId, $openedAt, $sessionEnd) {
                $q->where('cash_register_session_id', $session->id)
                    ->orWhere(function ($fallbackQ) use ($warehouseId, $openedAt, $sessionEnd) {
                        $fallbackQ->whereNull('cash_register_session_id')
                            ->where(function ($whQ) use ($warehouseId) {
                                $whQ->where('warehouse_id', $warehouseId)
                                    ->orWhereNull('warehouse_id');
                            })
                            ->whereBetween('expense_date', [$openedAt, $sessionEnd]);
                    });
            })
            ->sum('amount');

        // 6. Cash Supplier Refunds Inflow
        $cashSupplierRefunds = (float) PurchaseOrderRefund::query()
            ->whereHas('purchaseOrder', function ($query) use ($warehouseId) {
                $query->where('warehouse_id', $warehouseId);
            })
            ->where('refund_method', 'cash')
            ->whereBetween('refunded_at', [$openedAt, $sessionEnd])
            ->sum('amount');

        // 7. Cash Customer Refunds Outflow
        $customerCashRefunds = (float) SalesReturnRefund::query()
            ->where('payment_method', 'cash')
            ->where('status', SalesReturnRefund::STATUS_COMPLETED)
            ->where(function ($q) use ($session, $warehouseId, $openedAt, $sessionEnd) {
                $q->where('cash_register_session_id', $session->id)
                    ->orWhere(function ($fallbackQ) use ($warehouseId, $openedAt, $sessionEnd) {
                        $fallbackQ->whereNull('cash_register_session_id')
                            ->whereHas('salesReturn', function ($query) use ($warehouseId) {
                                $query->where('warehouse_id', $warehouseId);
                            })
                            ->where(function ($timeQ) use ($openedAt, $sessionEnd) {
                                $timeQ->whereBetween('processed_at', [$openedAt, $sessionEnd])
                                    ->orWhere(function ($subQ) use ($openedAt, $sessionEnd) {
                                        $subQ->whereNull('processed_at')
                                            ->whereBetween('created_at', [$openedAt, $sessionEnd]);
                                    });
                            });
                    });
            })
            ->sum('amount');

        // 8. Cash Bank Movements
        // Movement timestamp boundary check:
        // A movement is within session if tagged with session ID, OR if fallback transferred_at is between opened_at & sessionEnd
        $movementQuery = function (string $type) use ($session, $warehouseId, $openedAt, $sessionEnd) {
            return (float) CashBankMovement::query()
                ->where('type', $type)
                ->where(function ($q) use ($session, $warehouseId, $openedAt, $sessionEnd) {
                    $q->where('cash_register_session_id', $session->id)
                        ->orWhere(function ($fallbackQ) use ($warehouseId, $openedAt, $sessionEnd) {
                            $fallbackQ->whereNull('cash_register_session_id')
                                ->where('warehouse_id', $warehouseId)
                                ->where(function ($timeQ) use ($openedAt, $sessionEnd) {
                                    $timeQ->whereBetween('transferred_at', [$openedAt, $sessionEnd])
                                        ->orWhere(function ($subQ) use ($openedAt, $sessionEnd) {
                                            $subQ->whereBetween('created_at', [$openedAt, $sessionEnd])
                                                ->whereDate('transferred_at', '>=', $openedAt->toDateString())
                                                ->whereDate('transferred_at', '<=', $sessionEnd->toDateString());
                                        });
                                });
                        });
                })
                ->sum('amount');
        };

        $cashDeposits = $movementQuery(CashBankMovement::TYPE_DEPOSIT);
        $cashWithdrawals = $movementQuery(CashBankMovement::TYPE_WITHDRAWAL);
        $addCash = $movementQuery(CashBankMovement::TYPE_ADD_CASH);
        $removeCash = $movementQuery(CashBankMovement::TYPE_REMOVE_CASH);

        // Net Cash formula:
        // + Cash Sales (New Orders)
        // + Due Collections (Order Dues + Direct Customer Dues)
        // - Cash Purchases Outflow
        // - Expenses Outflow
        // + Supplier Refunds Inflow
        // - Customer Returns Outflow
        // - Cash Deposits to Bank (cash leaves till)
        // + Bank Withdrawals to Cash (cash enters till)
        // + Add Cash to Till
        // - Remove Cash from Till
        $netCash = $cashSalesNew
            + $cashOrderDues
            + $cashDirectDues
            - $cashPurchasePayments
            - $expenses
            + $cashSupplierRefunds
            - $customerCashRefunds
            - $cashDeposits
            + $cashWithdrawals
            + $addCash
            - $removeCash;

        $openingCash = (float) $session->opening_cash;
        $expectedCash = $openingCash + $netCash;

        return [
            'opening_cash' => $openingCash,
            'cash_sales' => $totalCashSalesInflow,
            'cash_sales_new' => $cashSalesNew,
            'cash_order_dues' => $cashOrderDues,
            'cash_direct_dues' => $cashDirectDues,
            'total_due_collected' => $totalDueCollected,
            'cash_purchase_payments' => $cashPurchasePayments,
            'expenses' => $expenses,
            'cash_supplier_refunds' => $cashSupplierRefunds,
            'customer_cash_refunds' => $customerCashRefunds,
            'cash_deposits' => $cashDeposits,
            'cash_withdrawals' => $cashWithdrawals,
            'add_cash' => $addCash,
            'remove_cash' => $removeCash,
            'net_cash' => $netCash,
            'expected_cash' => $expectedCash,
        ];
    }

    /**
     * Calculate available cash for a warehouse.
     * If an open session exists, returns expected till cash.
     * If no open session exists, returns store cash on hand setting.
     *
     * @return array{
     *     available: float,
     *     source: 'session'|'store',
     *     session: ?CashRegisterSession,
     *     breakdown: ?array
     * }
     */
    public function calculateAvailableCashForWarehouse(int $warehouseId, ?int $userId = null): array
    {
        $storeCash = (float) (Setting::getValue('store_cash_balance') ?? 0);
        $session = $this->getActiveSession($warehouseId, $userId);

        if (! $session) {
            return [
                'available' => max(0, $storeCash),
                'source' => 'store',
                'session' => null,
                'breakdown' => null,
            ];
        }

        $breakdown = $this->calculateSessionCashBreakdown($session);

        return [
            'available' => max(0, (float) $breakdown['expected_cash']),
            'source' => 'session',
            'session' => $session,
            'breakdown' => $breakdown,
        ];
    }
}
