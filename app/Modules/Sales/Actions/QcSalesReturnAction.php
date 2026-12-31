<?php

declare(strict_types=1);

namespace App\Modules\Sales\Actions;

use App\Modules\Sales\Dtos\QcSalesReturnDto;
use App\Modules\Sales\Events\SaleReturnedEvent;
use App\Modules\Sales\Models\SalesReturn;
use App\Modules\Sales\Services\SalesReturnService;
use App\Modules\Sales\UI\API\Resources\SalesReturnResource;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class QcSalesReturnAction extends Action
{
    public function __construct(
        protected SalesReturnService $salesReturnService,
    ) {}

    public function run(SalesReturn $return, QcSalesReturnDto $dto): SalesReturn
    {
        $processed = $this->transaction(function () use ($return, $dto) {
            return $this->salesReturnService->processQcAndDisposition($return, $dto->qc_items, Auth::user());
        });

        // Stock restoration has been committed; notify the cross-module boundary.
        event(new SaleReturnedEvent($processed));

        return $processed;
    }

    public function htmlResponse($return = null): RedirectResponse
    {
        /** @var SalesReturn $return */
        return redirect()->back()
            ->with('success', 'QC Inspection completed & stock posted successfully.');
    }

    public function jsonResponse($return = null, $status = 200): JsonResponse
    {
        /** @var SalesReturn $return */
        return response()->json([
            'success' => true,
            'message' => 'QC Inspection completed & stock posted successfully.',
            'data' => new SalesReturnResource($return->load(['salesOrder', 'items', 'customer'])),
        ], $status);
    }
}
