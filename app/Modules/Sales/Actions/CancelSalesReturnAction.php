<?php

declare(strict_types=1);

namespace App\Modules\Sales\Actions;

use App\Modules\Sales\Dtos\CancelSalesReturnDto;
use App\Modules\Sales\Models\SalesReturn;
use App\Modules\Sales\Services\SalesReturnService;
use App\Modules\Sales\UI\API\Resources\SalesReturnResource;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class CancelSalesReturnAction extends Action
{
    public function __construct(
        protected SalesReturnService $salesReturnService,
    ) {}

    public function run(SalesReturn $return, CancelSalesReturnDto $dto): SalesReturn
    {
        return $this->transaction(function () use ($return, $dto) {
            return $this->salesReturnService->cancelAndReverseReturn($return, $dto->reason, Auth::user());
        });
    }

    public function htmlResponse($return = null): RedirectResponse
    {
        /** @var SalesReturn $return */
        return redirect()->back()
            ->with('success', "Return #{$return->return_number} cancelled successfully.");
    }

    public function jsonResponse($return = null, $status = 200): JsonResponse
    {
        /** @var SalesReturn $return */
        return response()->json([
            'success' => true,
            'message' => "Return #{$return->return_number} cancelled successfully.",
            'data' => new SalesReturnResource($return->load(['salesOrder', 'items', 'customer'])),
        ], $status);
    }
}
