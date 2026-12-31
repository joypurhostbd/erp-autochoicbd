<?php

declare(strict_types=1);

namespace App\Modules\Sales\Actions;

use App\Modules\Sales\Models\SalesReturn;
use App\Modules\Sales\Models\SalesReturnRefund;
use App\Modules\Sales\Services\SalesReturnService;
use App\Modules\Sales\UI\API\Resources\SalesReturnResource;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class ReverseSalesReturnRefundAction extends Action
{
    public function __construct(
        protected SalesReturnService $salesReturnService,
    ) {}

    public function run(SalesReturn $return, SalesReturnRefund $refund, string $reason): SalesReturn
    {
        return $this->salesReturnService->reverseRefund($refund, $reason, Auth::user());
    }

    public function htmlResponse($return = null): RedirectResponse
    {
        /** @var SalesReturn $return */
        return redirect()->back()
            ->with('success', "Refund transaction reversed successfully. Return #{$return->return_number} is ready for re-settlement.");
    }

    public function jsonResponse($return = null, $status = 200): JsonResponse
    {
        /** @var SalesReturn $return */
        return response()->json([
            'success' => true,
            'message' => "Refund transaction reversed successfully. Return #{$return->return_number} is ready for re-settlement.",
            'data' => new SalesReturnResource($return->load(['salesOrder', 'items', 'customer', 'refunds'])),
        ], $status);
    }
}
