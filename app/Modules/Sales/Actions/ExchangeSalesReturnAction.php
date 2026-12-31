<?php

declare(strict_types=1);

namespace App\Modules\Sales\Actions;

use App\Modules\Sales\Dtos\ExchangeSalesReturnDto;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesReturn;
use App\Modules\Sales\Services\SalesReturnService;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class ExchangeSalesReturnAction extends Action
{
    public function __construct(
        protected SalesReturnService $salesReturnService,
    ) {}

    public function run(SalesReturn $return, ExchangeSalesReturnDto $dto): SalesOrder
    {
        return $this->transaction(function () use ($return, $dto) {
            $paymentData = [
                'method' => $dto->payment_method,
                'amount' => $dto->paid_amount,
                'bank_id' => $dto->bank_id,
                'reference_no' => $dto->reference_no,
            ];

            return $this->salesReturnService->processExchangeReplacement($return, $dto->replacement_items, Auth::user(), $paymentData);
        });
    }

    public function htmlResponse($replacementOrder = null): RedirectResponse
    {
        /** @var SalesOrder $replacementOrder */
        return redirect()->back()
            ->with('success', "Replacement Sales Order #{$replacementOrder->order_number} created successfully.");
    }

    public function jsonResponse($replacementOrder = null, $status = 201): JsonResponse
    {
        /** @var SalesOrder $replacementOrder */
        return response()->json([
            'success' => true,
            'message' => "Replacement Sales Order #{$replacementOrder->order_number} created successfully.",
            'data' => [
                'id' => $replacementOrder->id,
                'order_number' => $replacementOrder->order_number,
                'total_amount' => (float) $replacementOrder->total_amount,
            ],
        ], $status);
    }
}
