<?php

namespace App\Modules\Banking\UI\API\Controllers;

use App\Modules\Accounting\Models\CashRegisterSession;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Sales\Models\SalesOrder;
use App\Ship\Http\Controllers\BaseController;
use Illuminate\Http\Request;

class CashRegisterController extends BaseController
{
    /**
     * Open a new cash register session.
     */
    public function open(Request $request)
    {
        $validated = $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'opening_cash' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
        ]);

        // Check if there's already an open session for this warehouse
        $existingSession = CashRegisterSession::query()->where('warehouse_id', $validated['warehouse_id'])
            ->where('status', CashRegisterSession::STATUS_OPEN)
            ->first();

        if ($existingSession) {
            return $this->sendError(
                'There is already an open cash register session for this warehouse',
                ['session' => $existingSession],
                409
            );
        }

        $session = CashRegisterSession::query()->create([
            'tenant_id' => tenant('id'),
            'warehouse_id' => $validated['warehouse_id'],
            'opening_cash' => $validated['opening_cash'],
            'notes' => $validated['notes'] ?? null,
        ]);

        return $this->sendResponse(
            $session->load(['warehouse', 'user']),
            'Cash register session opened successfully',
            201
        );
    }

    /**
     * Close a cash register session.
     */
    public function close(Request $request, $id)
    {
        $validated = $request->validate([
            'actual_cash' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
        ]);

        $session = CashRegisterSession::with(['warehouse', 'user'])->findOrFail($id);

        if ($session->status === CashRegisterSession::STATUS_CLOSED) {
            return $this->sendError('This cash register session is already closed', [], 403);
        }

        $session->close($validated['actual_cash'], $validated['notes'] ?? null);

        return $this->sendResponse(
            $session->load(['warehouse', 'user', 'closer']),
            'Cash register session closed successfully'
        );
    }

    /**
     * Get active cash register sessions.
     */
    public function active(Request $request)
    {
        $query = CashRegisterSession::with(['warehouse', 'user'])
            ->where('status', CashRegisterSession::STATUS_OPEN)
            ->when($request->warehouse_id, fn ($q, $id) => $q->where('warehouse_id', $id));

        $sessions = $query->get()->map(function ($session) {
            $expectedCash = $session->calculateExpectedCash();

            return [
                'id' => $session->id,
                'session_number' => $session->session_number,
                'warehouse' => [
                    'id' => $session->warehouse->id,
                    'name' => $session->warehouse->name,
                    'code' => $session->warehouse->code,
                ],
                'user' => [
                    'id' => $session->user->id ?? null,
                    'name' => $session->user->name ?? null,
                ],
                'opening_cash' => $session->opening_cash,
                'expected_cash' => $expectedCash,
                'opened_at' => $session->opened_at,
                'duration' => now()->diffForHumans($session->opened_at, true),
            ];
        });

        return $this->sendResponse($sessions, 'Active cash register sessions retrieved successfully');
    }

    /**
     * Get cash register session details.
     */
    public function show($id)
    {
        $session = CashRegisterSession::with([
            'warehouse',
            'user',
            'closer',
        ])->findOrFail($id);

        $expectedCash = $session->calculateExpectedCash();

        // Get sales orders for this session
        $salesOrders = SalesOrder::query()->where('warehouse_id', $session->warehouse_id)
            ->where('status', SalesOrder::STATUS_COMPLETED)
            ->whereBetween('created_at', [$session->opened_at, $session->closed_at ?? now()])
            ->get();

        $cashSales = $salesOrders->where('payment_method', 'cash')->sum('paid_amount');

        $sessionData = [
            'id' => $session->id,
            'session_number' => $session->session_number,
            'warehouse' => $session->warehouse,
            'user' => $session->user,
            'opening_cash' => $session->opening_cash,
            'expected_cash' => $expectedCash,
            'actual_cash' => $session->actual_cash,
            'cash_difference' => $session->cash_difference,
            'opened_at' => $session->opened_at,
            'closed_at' => $session->closed_at,
            'status' => $session->status,
            'notes' => $session->notes,
            'cash_sales' => $cashSales,
            'total_sales' => $salesOrders->sum('total_amount'),
            'total_orders' => $salesOrders->count(),
            'sales_orders' => $salesOrders->load(['customer', 'items']),
        ];

        return $this->sendResponse($sessionData, 'Cash register session retrieved successfully');
    }

    /**
     * List all cash register sessions.
     */
    public function index(Request $request)
    {
        $query = CashRegisterSession::with(['warehouse', 'user'])
            ->when($request->warehouse_id, fn ($q, $id) => $q->where('warehouse_id', $id))
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->when($request->date_from, fn ($q, $date) => $q->whereDate('opened_at', '>=', $date))
            ->when($request->date_to, fn ($q, $date) => $q->whereDate('opened_at', '<=', $date));

        if ($request->per_page) {
            $sessions = $query->orderBy('opened_at', 'desc')->paginate($request->per_page);

            return $this->sendPaginatedResponse($sessions, 'Cash register sessions retrieved successfully');
        }

        $sessions = $query->orderBy('opened_at', 'desc')->limit(50)->get();

        return $this->sendResponse($sessions, 'Cash register sessions retrieved successfully');
    }
}
