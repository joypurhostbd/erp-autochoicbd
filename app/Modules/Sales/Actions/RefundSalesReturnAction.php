<?php

declare(strict_types=1);

namespace App\Modules\Sales\Actions;

use App\Modules\Sales\Dtos\RefundSalesReturnDto;
use App\Modules\Sales\Models\SalesReturn;
use App\Modules\Sales\Services\SalesReturnService;
use App\Modules\Sales\UI\API\Resources\SalesReturnResource;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class RefundSalesReturnAction extends Action
{
    public function __construct(
        protected SalesReturnService $salesReturnService,
    ) {}

    public function run(SalesReturn $return, RefundSalesReturnDto $dto): SalesReturn
    {
        return $this->transaction(function () use ($return, $dto) {
            return $this->salesReturnService->executeSplitRefund($return, $dto->refund_splits, Auth::user());
        });
    }

    public function htmlResponse($return = null): RedirectResponse
    {
        /** @var SalesReturn $return */
        return redirect()->back()
            ->with('success', 'Refund processed successfully.');
    }

    public function jsonResponse($return = null, $status = 200): JsonResponse
    {
        /** @var SalesReturn $return */
        return response()->json([
            'success' => true,
            'message' => 'Refund processed successfully.',
            'data' => new SalesReturnResource($return->load(['salesOrder', 'items', 'customer', 'refunds'])),
        ], $status);
    }
}
