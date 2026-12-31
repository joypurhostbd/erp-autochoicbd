<?php

namespace App\Modules\Banking\UI\API\Controllers;

use App\Modules\Sales\Actions\ProcessSalesPaymentAction;
use App\Modules\Sales\Actions\ProcessSalesRefundAction;
use App\Modules\Sales\Dtos\ProcessSalesPaymentDto;
use App\Modules\Sales\Dtos\ProcessSalesRefundDto;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Ship\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentController extends BaseController
{
    /**
     * Display a listing of payments.
     */
    public function index(Request $request)
    {
        $query = Payment::with(['salesOrder.customer', 'salesOrder.warehouse'])
            ->when($request->search, function ($q, $search) {
                return $q->where('payment_number', 'like', "%{$search}%")
                    ->orWhere('transaction_id', 'like', "%{$search}%")
                    ->orWhereHas('salesOrder', fn ($sq) => $sq->where('order_number', 'like', "%{$search}%"));
            })
            ->when($request->sales_order_id, fn ($q, $id) => $q->where('sales_order_id', $id))
            ->when($request->payment_method, fn ($q, $method) => $q->where('payment_method', $method))
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->when($request->date_from, fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($request->date_to, fn ($q, $date) => $q->whereDate('created_at', '<=', $date))
            ->orderBy('created_at', 'desc');

        if ($request->per_page) {
            $payments = $query->paginate($request->per_page);

            return $this->sendPaginatedResponse($payments, 'Payments retrieved successfully');
        }

        $payments = $query->limit(100)->get();

        return $this->sendResponse($payments, 'Payments retrieved successfully');
    }

    /**
     * Store a newly created payment.
     */
    public function store(Request $request)
    {
        $order = SalesOrder::with('customer')->findOrFail($request->sales_order_id);
        $dto = ProcessSalesPaymentDto::fromRequest($request);

        return ProcessSalesPaymentAction::make()->run($order, $dto);
    }

    /**
     * Display the specified payment.
     */
    public function show($id)
    {
        $payment = Payment::with(['salesOrder.customer', 'salesOrder.warehouse', 'salesOrder.items'])->findOrFail($id);

        return $this->sendResponse($payment, 'Payment retrieved successfully');
    }

    /**
     * Update payment status (for gateway callbacks).
     */
    public function updateStatus(Request $request, $id)
    {
        $payment = Payment::findOrFail($id);

        $validated = $request->validate([
            'status' => ['required', Rule::in([
                Payment::STATUS_PENDING,
                Payment::STATUS_PROCESSING,
                Payment::STATUS_COMPLETED,
                Payment::STATUS_FAILED,
                Payment::STATUS_REFUNDED,
                Payment::STATUS_CANCELLED,
            ])],
            'transaction_id' => 'nullable|string',
            'gateway_response' => 'nullable|array',
        ]);

        $oldStatus = $payment->status;
        $payment->update($validated);

        if ($validated['status'] === Payment::STATUS_COMPLETED && $oldStatus !== Payment::STATUS_COMPLETED) {
            $salesOrder = $payment->salesOrder;
            $salesOrder->increment('paid_amount', $payment->amount);
            $salesOrder->calculateTotals();
        }

        return $this->sendResponse(
            $payment->load(['salesOrder']),
            'Payment status updated successfully'
        );
    }

    /**
     * Process refund for payment.
     */
    public function refund(Request $request, $id)
    {
        $order = SalesOrder::with(['payments', 'customer', 'warehouse'])->findOrFail(
            Payment::findOrFail($id)->sales_order_id
        );

        $dto = ProcessSalesRefundDto::fromRequest($request);

        return ProcessSalesRefundAction::make()->run($order, $dto);
    }
}
