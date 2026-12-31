<?php

declare(strict_types=1);

namespace App\Modules\Sales\Actions;

use App\Modules\Sales\Dtos\ReturnSaleDto;
use App\Modules\Sales\Events\SaleReturnedEvent;
use App\Modules\Sales\Models\SalesReturn;
use App\Modules\Sales\Services\SalesReturnService;
use App\Modules\Sales\UI\API\Resources\SalesReturnResource;
use App\Ship\Abstracts\Actions\Action;
use App\Ship\Services\OutboxService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class ProcessSalesReturnAction extends Action
{
    public function __construct(
        protected SalesReturnService $salesReturnService,
        protected OutboxService $outboxService,
    ) {}

    public function run(ReturnSaleDto $dto): SalesReturn
    {
        $return = $this->transaction(function () use ($dto) {
            $return = $this->salesReturnService->createReturnRequest($dto->toArray(), Auth::user());

            // Transactional outbox record — committed atomically with the return.
            $this->outboxService->record('SaleReturned', [
                'return_id' => $return->id,
                'return_number' => $return->return_number,
                'sales_order_id' => $return->sales_order_id ?? null,
                'total_amount' => $return->net_return_amount ?? null,
                'customer_id' => $return->customer_id ?? null,
            ], 'SalesReturn', (string) $return->id);

            return $return;
        });

        event(new SaleReturnedEvent($return));

        return $return;
    }

    public function htmlResponse($data = null): RedirectResponse
    {
        /** @var SalesReturn $data */
        return redirect()->route('returns.show', $data->id)
            ->with('success', "Return Request #{$data->return_number} created successfully.");
    }

    public function jsonResponse($data = null, $status = 201): JsonResponse
    {
        /** @var SalesReturn $data */
        return response()->json([
            'success' => true,
            'message' => "Return Request #{$data->return_number} created successfully.",
            'data' => new SalesReturnResource($data->load(['salesOrder', 'items', 'customer'])),
        ], $status);
    }
}
