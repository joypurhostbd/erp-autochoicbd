<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Actions;

use App\Modules\Purchase\Contracts\PurchaseRepositoryInterface;
use App\Modules\Purchase\Dtos\ApprovePurchaseOrderDto;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

class ApprovePurchaseOrderAction extends Action
{
    public function __construct(
        protected PurchaseRepositoryInterface $purchaseRepository,
    ) {}

    public function run(PurchaseOrder $order, ApprovePurchaseOrderDto $dto): PurchaseOrder
    {
        return $this->transaction(function () use ($order, $dto) {
            // Validate order can be approved
            if ($order->status !== 'pending') {
                throw new RuntimeException("Only pending orders can be approved. Current status: {$order->status}");
            }

            // Update order status
            $order = $this->purchaseRepository->updateOrder($order, [
                'status' => 'approved',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
                'approval_notes' => $dto->approvalNotes,
            ]);

            return $order;
        });
    }

    public function rules(): array
    {
        return [
            'approvalNotes' => ['nullable', 'string', 'max:500'],
            'approval_notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function htmlResponse($order = null)
    {
        $id = $order instanceof PurchaseOrder ? $order->id : $order;

        return redirect()
            ->route('purchase-orders.show', $id)
            ->with('success', 'Purchase Order approved successfully.');
    }

    public function jsonResponse($order = null, $status = 200)
    {
        return response()->json([
            'message' => 'Purchase Order approved successfully.',
            'data' => $order,
        ], $status);
    }
}
