<?php

namespace App\Modules\Product\UI\API\Controllers;

use App\Modules\Product\Actions\ArchiveProductAction;
use App\Modules\Product\Actions\DeleteProductAction;
use App\Modules\Product\Models\Product;
use App\Services\QuerySearchService;
use App\Ship\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends BaseController
{
    /**
     * Display a listing of products.
     */
    public function index(Request $request)
    {
        $query = Product::with('category')
            ->when($request->search, fn ($q, $search) => app(QuerySearchService::class)->applyProductSearch($q, $search, false, false))
            ->when($request->category_id, fn ($q, $id) => $q->where('category_id', $id))
            ->when($request->is_active !== null, fn ($q, $active) => $q->where('is_active', $active));

        if ($request->per_page) {
            $products = $query->paginate($request->per_page);

            return $this->sendPaginatedResponse($products, 'Products retrieved successfully');
        }

        $products = $query->get();

        return $this->sendResponse($products, 'Products retrieved successfully');
    }

    /**
     * Store a newly created product.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => 'nullable|exists:categories,id',
            'brand_id' => 'nullable|exists:brands,id',
            'name' => 'required|string|max:255',
            'sku' => 'required|string|max:255|unique:products,sku',
            'barcode' => 'nullable|string|max:255|unique:products,barcode',
            'description' => 'nullable|string',
            'cost_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'unit' => 'nullable|string|max:50',
            'stock_quantity' => 'nullable|numeric|min:0',
            'min_stock_level' => 'nullable|numeric|min:0',
            'image' => 'nullable|string',
            'is_active' => 'boolean',
            'track_inventory' => 'boolean',
            'inventory_method' => ['nullable', Rule::in(['fifo', 'lifo', 'average'])],
            'attributes' => 'nullable|array',
        ]);

        $product = Product::query()->create($validated);

        return $this->sendResponse($product->load(['category', 'brand']), 'Product created successfully', 201);
    }

    /**
     * Display the specified product.
     */
    public function show($id)
    {
        $product = Product::with(['category', 'variants.attributeValues.attribute'])->findOrFail($id);

        $data = $product->toArray();
        $data['image'] = tenant_storage_url($product->image);

        // Include variants if it's a variable product
        if ($product->is_variable) {
            $data['variants'] = $product->variants()->where('is_active', true)
                ->with(['attributeValues.attribute', 'warehouse'])
                ->orderBy('sort_order')
                ->get()
                ->map(function ($variant) {
                    return [
                        'id' => $variant->id,
                        'name' => $variant->name ?: $variant->display_name,
                        'sku' => $variant->sku,
                        'barcode' => $variant->barcode,
                        'price' => $variant->price,
                        'cost' => $variant->cost,
                        'stock_quantity' => $variant->stock_quantity,
                        'warehouse_id' => $variant->warehouse_id,
                        'image' => tenant_storage_url($variant->image),
                        'attributes' => $variant->attributeValues->map(function ($value) {
                            return [
                                'attribute_id' => $value->attribute_id,
                                'attribute_name' => $value->attribute->name,
                                'value' => $value->value,
                                'display_value' => $value->display_value ?: $value->value,
                                'color_code' => $value->color_code,
                            ];
                        }),
                    ];
                });
        }

        // Include composite items if it's a composite product
        if ($product->is_composite && $product->compositeProduct) {
            $data['composite_items'] = $product->compositeProduct->items()
                ->with(['product', 'variant'])
                ->get()
                ->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'product_id' => $item->product_id,
                        'product_name' => $item->product->name,
                        'variant_id' => $item->variant_id,
                        'variant_name' => $item->variant ? $item->variant->name : null,
                        'quantity' => $item->quantity,
                        'price_override' => $item->price_override,
                        'item_price' => $item->item_price,
                    ];
                });
            $data['composite_price'] = $product->compositeProduct->final_price;
            $data['use_component_prices'] = $product->compositeProduct->use_component_prices;
        }

        return $this->sendResponse($data, 'Product retrieved successfully');
    }

    /**
     * Update the specified product.
     */
    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'category_id' => 'nullable|exists:categories,id',
            'brand_id' => 'nullable|exists:brands,id',
            'name' => 'sometimes|required|string|max:255',
            'sku' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('products')->ignore($product->id)],
            'barcode' => ['nullable', 'string', 'max:255', Rule::unique('products')->ignore($product->id)],
            'description' => 'nullable|string',
            'cost_price' => 'sometimes|required|numeric|min:0',
            'selling_price' => 'sometimes|required|numeric|min:0',
            'unit' => 'nullable|string|max:50',
            'stock_quantity' => 'nullable|numeric|min:0',
            'min_stock_level' => 'nullable|numeric|min:0',
            'image' => 'nullable|string',
            'is_active' => 'boolean',
            'track_inventory' => 'boolean',
            'inventory_method' => ['nullable', Rule::in(['fifo', 'lifo', 'average'])],
            'attributes' => 'nullable|array',
        ]);

        $product->update($validated);

        return $this->sendResponse($product->load(['category', 'brand']), 'Product updated successfully');
    }

    /**
     * Remove the specified product using the centralized deletion policy.
     */
    public function destroy($id)
    {
        $product = Product::findOrFail($id);
        $result = app(DeleteProductAction::class)->run($product);

        if (! $result['success']) {
            return $this->sendError($result['message'], [], 422);
        }

        return $this->sendResponse([], $result['message']);
    }

    /**
     * Archive the specified product.
     */
    public function archive($id)
    {
        $product = Product::findOrFail($id);
        $result = app(ArchiveProductAction::class)->run($product);

        if (! $result['success']) {
            return $this->sendError($result['message'], [], 422);
        }

        return $this->sendResponse($product->fresh(), $result['message']);
    }
}
