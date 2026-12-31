<?php

declare(strict_types=1);

namespace App\Modules\Sales\Actions;

use App\Modules\Sales\Dtos\ReceiveSalesReturnDto;
use App\Modules\Sales\Models\SalesReturn;
use App\Modules\Sales\Services\SalesReturnService;
use App\Modules\Sales\UI\API\Resources\SalesReturnResource;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class ReceiveSalesReturnAction extends Action
{
    public function __construct(
        protected SalesReturnService $salesReturnService,
    ) {}

    public function run(SalesReturn $return, ReceiveSalesReturnDto $dto): SalesReturn
    {
        return $this->transaction(function () use ($return, $dto) {
            return $this->salesReturnService->markAsReceived($return, $dto->received_quantity, Auth::user());
        });
    }

    public function htmlResponse($return = null): RedirectResponse
    {
        /** @var SalesReturn $return */
        return redirect()->back()
            ->with('success', 'Product items marked as received at warehouse.');
    }

    public function jsonResponse($return = null, $status = 200): JsonResponse
    {
        /** @var SalesReturn $return */
        return response()->json([
            'success' => true,
            'message' => 'Product items marked as received at warehouse.',
            'data' => new SalesReturnResource($return->load(['salesOrder', 'items', 'customer'])),
        ], $status);
    }
}
