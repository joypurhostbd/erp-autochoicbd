<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Models\ProductWarranty;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Auth;

class CreateWarrantyReturnAction extends Action
{
    public function __construct(
        protected ProductRepositoryInterface $productRepository,
    ) {}

    public function run(array $data): ProductWarranty
    {
        return $this->transaction(function () use ($data) {
            return $this->productRepository->createWarranty([
                'tenant_id' => function_exists('tenant') ? tenant('id') : null,
                'product_id' => $data['product_id'],
                'sales_order_id' => $data['sales_order_id'] ?? null,
                'customer_name' => $data['customer_name'] ?? null,
                'customer_phone' => $data['customer_phone'] ?? null,
                'serial_number' => $data['serial_number'] ?? null,
                'issue_description' => $data['issue_description'] ?? null,
                'status' => ProductWarranty::STATUS_RETURNED,
                'return_date' => now(),
                'created_by' => Auth::id(),
            ]);
        });
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'sales_order_id' => ['nullable', 'integer'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:50'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'issue_description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function htmlResponse($warranty = null)
    {
        return redirect()->route('product-warranty.index')->with('success', 'Warranty return registered.');
    }

    public function jsonResponse($warranty = null, $status = 200)
    {
        return response()->json(['message' => 'Warranty registered.', 'data' => $warranty], 201);
    }
}
