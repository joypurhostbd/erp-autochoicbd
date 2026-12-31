<?php

declare(strict_types=1);

namespace App\Modules\Sales\Actions;

use App\Modules\Inventory\Contracts\InventoryRepositoryInterface;
use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Sales\Contracts\SalesRepositoryInterface;
use App\Modules\Sales\Dtos\VoidSaleDto;
use App\Modules\Sales\Events\SaleVoidedEvent;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Services\SalesOrderVoidService;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;

class VoidSaleAction extends Action
{
    public function __construct(
        protected SalesRepositoryInterface $salesRepository,
        protected InventoryRepositoryInterface $inventoryRepository,
        protected ProductRepositoryInterface $productRepository,
    ) {}

    public function run(SalesOrder $order, VoidSaleDto $dto): SalesOrder
    {
        return $this->transaction(function () use ($order, $dto) {
            // Validate sale can be voided (must be completed)
            if ($order->status !== SalesOrder::STATUS_COMPLETED) {
                abort(422, 'Only completed sales can be voided.');
            }

            app(SalesOrderVoidService::class)->void($order, (string) ($dto->reason ?? ''), Auth::id());

            $order = $order->fresh();

            // Dispatch event
            Event::dispatch(new SaleVoidedEvent($order));

            return $order;
        });
    }

    public function rules(): array
    {
        return [
            'reason' => ['nullable', 'string', 'max:255'],
            'pin' => ['nullable', 'string', 'max:10'],
        ];
    }

    public function htmlResponse($order = null)
    {
        return redirect()
            ->route('sales.show', $order)
            ->with('success', 'Sale voided successfully. Stock has been restored.');
    }

    public function jsonResponse($order = null, $status = 200)
    {
        return response()->json([
            'message' => 'Sale voided successfully. Stock has been restored.',
            'data' => $order,
        ]);
    }
}
