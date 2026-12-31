<?php

declare(strict_types=1);

namespace App\Modules\Sales\Actions;

use App\Modules\Sales\Contracts\SalesRepositoryInterface;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

class SearchSalesOrdersAction extends Action
{
    public function __construct(
        protected SalesRepositoryInterface $salesRepository,
    ) {}

    public function run(Request $request): LengthAwarePaginator
    {
        $perPage = (int) $request->get('per_page', 25);

        return $this->salesRepository->searchOrders($request->all(), min($perPage, 100));
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'customer_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'string'],
            'payment_status' => ['nullable', 'string'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function htmlResponse($orders = null)
    {
        return view('sales-orders.index', compact('orders'));
    }

    public function jsonResponse($orders = null, $status = 200)
    {
        return response()->json($orders);
    }
}
