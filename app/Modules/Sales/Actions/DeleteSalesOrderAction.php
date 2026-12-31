<?php

declare(strict_types=1);

namespace App\Modules\Sales\Actions;

use App\Modules\Sales\Contracts\SalesRepositoryInterface;
use App\Modules\Sales\Models\SalesOrder;
use App\Ship\Abstracts\Actions\Action;

class DeleteSalesOrderAction extends Action
{
    public function __construct(
        protected SalesRepositoryInterface $salesRepository,
    ) {}

    public function authorize(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        $order = request()->route('order') ?? request()->route('sales_order');
        if (! $order instanceof SalesOrder) {
            $order = SalesOrder::find($order ?? request()->route('id'));
        }

        if (! $order) {
            return true;
        }

        return $user->can('delete', $order);
    }

    public function run(SalesOrder $order): bool
    {
        return $this->transaction(function () use ($order) {
            return $this->salesRepository->deleteOrder($order);
        });
    }

    public function htmlResponse($data = null)
    {
        return redirect()
            ->route('sales.index')
            ->with('success', 'Sale order deleted successfully.');
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json(['message' => 'Sale order deleted successfully.']);
    }
}
