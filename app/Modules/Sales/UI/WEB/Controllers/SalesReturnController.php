<?php

declare(strict_types=1);

namespace App\Modules\Sales\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Sales\Actions\ApproveSalesReturnAction;
use App\Modules\Sales\Actions\CancelSalesReturnAction;
use App\Modules\Sales\Actions\ExchangeSalesReturnAction;
use App\Modules\Sales\Actions\ProcessSalesReturnAction;
use App\Modules\Sales\Actions\QcSalesReturnAction;
use App\Modules\Sales\Actions\ReceiveSalesReturnAction;
use App\Modules\Sales\Actions\RefundSalesReturnAction;
use App\Modules\Sales\Actions\ReverseSalesReturnRefundAction;
use App\Modules\Sales\Contracts\SalesRepositoryInterface;
use App\Modules\Sales\Models\SalesReturn;
use App\Modules\Sales\Models\SalesReturnRefund;
use App\Modules\Sales\Requests\ApproveSalesReturnRequest;
use App\Modules\Sales\Requests\CancelSalesReturnRequest;
use App\Modules\Sales\Requests\ExchangeSalesReturnRequest;
use App\Modules\Sales\Requests\QcSalesReturnRequest;
use App\Modules\Sales\Requests\ReceiveSalesReturnRequest;
use App\Modules\Sales\Requests\RefundSalesReturnRequest;
use App\Modules\Sales\Requests\ReturnSaleRequest;
use Illuminate\Http\Request;

class SalesReturnController extends Controller
{
    public function __construct(
        protected SalesRepositoryInterface $salesRepository,
        protected ProductRepositoryInterface $productRepository,
        protected ProcessSalesReturnAction $processSalesReturn,
        protected ApproveSalesReturnAction $approveSalesReturn,
        protected ReceiveSalesReturnAction $receiveSalesReturn,
        protected QcSalesReturnAction $qcSalesReturn,
        protected RefundSalesReturnAction $refundSalesReturn,
        protected CancelSalesReturnAction $cancelSalesReturn,
        protected ExchangeSalesReturnAction $exchangeSalesReturn,
    ) {}

    public function index(Request $request)
    {
        $data = $this->salesRepository->getReturnIndexData($request->all());

        return view('returns.index', array_merge($data, [
            'search' => (string) $request->get('search', ''),
            'status' => (string) $request->get('status', 'all'),
            'warehouseId' => (string) $request->get('warehouse_id', 'all'),
            'returnMode' => (string) $request->get('return_mode', 'all'),
            'isStockPosted' => (string) $request->get('is_stock_posted', 'all'),
            'dateFrom' => $request->get('date_from'),
            'dateTo' => $request->get('date_to'),
        ]));
    }

    public function create(Request $request)
    {
        $options = $this->salesRepository->getReturnCreationOptions();

        return view('returns.create', [
            'orderId' => $request->get('order_id'),
            'warehouses' => $options['warehouses'],
            'banks' => $options['banks'],
        ]);
    }

    public function searchOrder(Request $request)
    {
        $search = trim((string) $request->get('search', ''));
        if ($search === '') {
            return response()->json(['success' => false, 'message' => 'Please provide search query.'], 422);
        }

        try {
            $order = $this->salesRepository->getOrderForReturnForm($search);
            if (! $order) {
                return response()->json(['success' => false, 'message' => 'No completed sales order found matching query.'], 404);
            }

            return response()->json(['success' => true, 'data' => $order]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function store(ReturnSaleRequest $request)
    {
        try {
            return $this->processSalesReturn->asController($request);
        } catch (\Throwable $e) {
            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show($id)
    {
        $salesReturn = $this->salesRepository->getReturnDetail($id);
        if (! $salesReturn) {
            abort(404);
        }

        $options = $this->salesRepository->getReturnCreationOptions();

        $salesOrder = $salesReturn->salesOrder;
        $orderPaid = $salesOrder ? (float) $salesOrder->paid_amount : 0.0;
        $orderDue = $salesOrder ? (float) $salesOrder->due_amount : 0.0;
        $orderTotal = $salesOrder ? (float) $salesOrder->total_amount : 0.0;

        $alreadyCashBankRefunded = 0.0;
        if ($salesOrder) {
            $alreadyCashBankRefunded += $this->salesRepository->sumCashBankRefundsForOrder($salesOrder->id);
            $alreadyCashBankRefunded += $this->salesRepository->sumOrderRefunds($salesOrder->id);
        }

        $maxCashBankRefundable = max(0.0, round($orderPaid - $alreadyCashBankRefunded, 2));

        return view('returns.show', [
            'salesReturn' => $salesReturn,
            'banks' => $options['banks'],
            'products' => $this->productRepository->listActive(),
            'orderTotal' => $orderTotal,
            'orderPaid' => $orderPaid,
            'orderDue' => $orderDue,
            'maxCashBankRefundable' => $maxCashBankRefundable,
        ]);
    }

    public function approve(ApproveSalesReturnRequest $request, SalesReturn $return)
    {
        try {
            return $this->approveSalesReturn->asController($request);
        } catch (\Throwable $e) {
            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function receive(ReceiveSalesReturnRequest $request, SalesReturn $return)
    {
        try {
            return $this->receiveSalesReturn->asController($request);
        } catch (\Throwable $e) {
            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function qc(QcSalesReturnRequest $request, SalesReturn $return)
    {
        try {
            return $this->qcSalesReturn->asController($request);
        } catch (\Throwable $e) {
            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function refund(RefundSalesReturnRequest $request, SalesReturn $return)
    {
        try {
            return $this->refundSalesReturn->asController($request);
        } catch (\Throwable $e) {
            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function cancel(CancelSalesReturnRequest $request, SalesReturn $return)
    {
        try {
            return $this->cancelSalesReturn->asController($request);
        } catch (\Throwable $e) {
            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function exchange(ExchangeSalesReturnRequest $request, SalesReturn $return)
    {
        try {
            return $this->exchangeSalesReturn->asController($request);
        } catch (\Throwable $e) {
            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function printSlip($id)
    {
        $salesReturn = $this->salesRepository->getReturnDetail($id);
        if (! $salesReturn) {
            abort(404);
        }

        return view('returns.receipt-slip', compact('salesReturn'));
    }

    public function reverseRefund(
        Request $request,
        SalesReturn $return,
        SalesReturnRefund $refund,
        ReverseSalesReturnRefundAction $action
    ) {
        $this->authorize('reverseRefund', $return);

        $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        try {
            $updatedReturn = $action->run($return, $refund, (string) $request->input('reason'));

            if ($request->wantsJson() || $request->is('api/*')) {
                return $action->jsonResponse($updatedReturn);
            }

            return $action->htmlResponse($updatedReturn);
        } catch (\Throwable $e) {
            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
