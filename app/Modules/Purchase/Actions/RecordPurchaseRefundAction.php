<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Actions;

use App\Modules\Purchase\Dtos\RecordPurchaseRefundDto;
use App\Modules\Purchase\Models\PurchaseOrderRefund;
use App\Modules\Purchase\Models\PurchaseOrderReturn;
use App\Modules\Purchase\Services\PurchaseReturnService;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class RecordPurchaseRefundAction extends Action
{
    public function __construct(
        protected PurchaseReturnService $purchaseReturnService,
    ) {}

    public function run(PurchaseOrderReturn $returnRecord, RecordPurchaseRefundDto $dto): PurchaseOrderRefund
    {
        return $this->transaction(function () use ($returnRecord, $dto) {
            return $this->purchaseReturnService->recordRefund($returnRecord, $dto->toArray());
        });
    }

    public function htmlResponse($data = null): RedirectResponse
    {
        return redirect()
            ->route('purchase-orders.show', $data->purchase_order_id)
            ->with('success', 'Supplier refund recorded successfully.');
    }

    public function jsonResponse($data = null, $status = 201): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Supplier refund recorded successfully.',
            'data' => $data,
        ], $status);
    }
}
