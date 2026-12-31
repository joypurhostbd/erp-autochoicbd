<?php

declare(strict_types=1);

namespace App\Modules\Sales\Actions;

use App\Modules\Sales\Dtos\ApproveSalesReturnDto;
use App\Modules\Sales\Models\SalesReturn;
use App\Modules\Sales\Services\SalesReturnService;
use App\Modules\Sales\UI\API\Resources\SalesReturnResource;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class ApproveSalesReturnAction extends Action
{
    public function __construct(
        protected SalesReturnService $salesReturnService,
    ) {}

    public function run(SalesReturn $return, ApproveSalesReturnDto $dto): SalesReturn
    {
        return $this->transaction(function () use ($return, $dto) {
            return $this->salesReturnService->approveReturn($return, $dto->approvalNotes, $dto->overrideRestockingFee, Auth::user());
        });
    }

    public function htmlResponse($return = null): RedirectResponse
    {
        /** @var SalesReturn $return */
        return redirect()->route('returns.show', $return->id)
            ->with('success', "Return #{$return->return_number} approved successfully.");
    }

    public function jsonResponse($return = null, $status = 200): JsonResponse
    {
        /** @var SalesReturn $return */
        return response()->json([
            'success' => true,
            'message' => "Return #{$return->return_number} approved successfully.",
            'data' => new SalesReturnResource($return->load(['salesOrder', 'items', 'customer'])),
        ], $status);
    }
}
