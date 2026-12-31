<?php

namespace App\Modules\Product\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Product\Models\CompositeProduct;
use App\Modules\Product\Models\CompositeProductItem;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class CompositeProductController extends Controller
{
    public function index()
    {
        $compositeProducts = CompositeProduct::query()->with([
            'product' => fn ($q) => $q->withTrashed(),
            'items.product' => fn ($q) => $q->withTrashed(),
            'items.variant',
        ])
            ->orderBy('name')
            ->get();

        return view('composite-products.index', compact('compositeProducts'));
    }

    public function create(Request $request)
    {
        $baseProducts = $this->baseProductOptions();
        $componentProducts = $this->componentProductOptions();
        $variantsByProduct = $this->variantsMapForProducts($componentProducts);
        $prefillProductId = $request->integer('product_id') ?: old('product_id');

        return view('composite-products.create', compact(
            'baseProducts',
            'componentProducts',
            'variantsByProduct',
            'prefillProductId'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'nullable|numeric|min:0',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.variant_id' => 'nullable|exists:product_variants,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.price_override' => 'nullable|numeric|min:0',
        ]);

        $validated['use_component_prices'] = $request->boolean('use_component_prices');
        $validated['is_active'] = $request->boolean('is_active');

        $this->validateCompositeItems($validated['product_id'], $validated['items']);

        try {
            return app('db')->transaction(function () use ($validated) {
                $product = Product::query()->findOrFail($validated['product_id']);

                if ($product->compositeProduct()->exists()) {
                    throw ValidationException::withMessages([
                        'product_id' => 'This product is already configured as a composite product.',
                    ]);
                }

                $product->update([
                    'product_type' => Product::TYPE_COMPOSITE,
                    'is_composite' => true,
                ]);

                $composite = CompositeProduct::query()->create([
                    'tenant_id' => tenant('id'),
                    'product_id' => $validated['product_id'],
                    'name' => $validated['name'],
                    'description' => $validated['description'] ?? null,
                    'price' => $validated['price'] ?? 0,
                    'use_component_prices' => $validated['use_component_prices'],
                    'is_active' => $validated['is_active'],
                ]);

                foreach ($validated['items'] as $index => $itemData) {
                    CompositeProductItem::query()->create([
                        'composite_product_id' => $composite->id,
                        'product_id' => $itemData['product_id'],
                        'variant_id' => $itemData['variant_id'] ?? null,
                        'quantity' => $itemData['quantity'],
                        'price_override' => $itemData['price_override'] ?? null,
                        'sort_order' => $index,
                    ]);
                }

                $this->syncBundlePriceToProduct($composite->fresh(['items.product', 'items.variant']));

                return redirect()
                    ->route('composite-products.index')
                    ->with('success', 'Composite product created successfully.');
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to create composite product: '.$e->getMessage())->withInput();
        }
    }

    public function show(CompositeProduct $compositeProduct)
    {
        $compositeProduct->load(['product', 'items.product', 'items.variant']);

        return view('composite-products.show', compact('compositeProduct'));
    }

    public function edit(CompositeProduct $compositeProduct)
    {
        $compositeProduct->load(['product', 'items.product', 'items.variant']);
        $componentProducts = $this->componentProductOptions($compositeProduct);
        $variantsByProduct = $this->variantsMapForProducts($componentProducts);

        return view('composite-products.edit', compact('compositeProduct', 'componentProducts', 'variantsByProduct'));
    }

    public function update(Request $request, CompositeProduct $compositeProduct)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'nullable|numeric|min:0',
            'items' => 'required|array|min:1',
            'items.*.id' => 'nullable|exists:composite_product_items,id',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.variant_id' => 'nullable|exists:product_variants,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.price_override' => 'nullable|numeric|min:0',
        ]);

        $validated['use_component_prices'] = $request->boolean('use_component_prices');
        $validated['is_active'] = $request->boolean('is_active');

        $this->validateCompositeItems($compositeProduct->product_id, $validated['items']);

        try {
            return app('db')->transaction(function () use ($compositeProduct, $validated) {
                $compositeProduct->update([
                    'name' => $validated['name'],
                    'description' => $validated['description'] ?? null,
                    'price' => $validated['price'] ?? 0,
                    'use_component_prices' => $validated['use_component_prices'],
                    'is_active' => $validated['is_active'],
                ]);

                $existingIds = [];
                foreach ($validated['items'] as $index => $itemData) {
                    if (! empty($itemData['id'])) {
                        $item = CompositeProductItem::query()->where('composite_product_id', $compositeProduct->id)
                            ->where('id', $itemData['id'])
                            ->first();

                        if ($item) {
                            $item->update([
                                'product_id' => $itemData['product_id'],
                                'variant_id' => $itemData['variant_id'] ?? null,
                                'quantity' => $itemData['quantity'],
                                'price_override' => $itemData['price_override'] ?? null,
                                'sort_order' => $index,
                            ]);
                            $existingIds[] = $item->id;

                            continue;
                        }
                    }

                    $item = CompositeProductItem::query()->create([
                        'composite_product_id' => $compositeProduct->id,
                        'product_id' => $itemData['product_id'],
                        'variant_id' => $itemData['variant_id'] ?? null,
                        'quantity' => $itemData['quantity'],
                        'price_override' => $itemData['price_override'] ?? null,
                        'sort_order' => $index,
                    ]);
                    $existingIds[] = $item->id;
                }

                CompositeProductItem::query()->where('composite_product_id', $compositeProduct->id)
                    ->whereNotIn('id', $existingIds)
                    ->delete();

                $this->syncBundlePriceToProduct($compositeProduct->fresh(['items.product', 'items.variant']));

                return redirect()
                    ->route('composite-products.index')
                    ->with('success', 'Composite product updated successfully.');
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to update composite product: '.$e->getMessage())->withInput();
        }
    }

    public function destroy(CompositeProduct $compositeProduct)
    {
        try {
            $product = $compositeProduct->product;
            $compositeProduct->items()->delete();
            $compositeProduct->delete();

            $product->update([
                'product_type' => Product::TYPE_SIMPLE,
                'is_composite' => false,
            ]);

            return redirect()
                ->route('composite-products.index')
                ->with('success', 'Composite product deleted successfully.');
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to delete composite product: '.$e->getMessage());
        }
    }

    /**
     * Products that can be selected as the bundle's base product.
     */
    private function baseProductOptions(): Collection
    {
        return Product::query()
            ->where('is_active', true)
            ->where('product_type', '!=', Product::TYPE_COMPOSITE)
            ->where('is_composite', false)
            ->whereDoesntHave('compositeProduct')
            ->orderBy('name')
            ->get();
    }

    /**
     * Products that can be added as bundle components.
     */
    private function componentProductOptions(?CompositeProduct $compositeProduct = null): Collection
    {
        $excludeBaseId = $compositeProduct?->product_id;
        $existingIds = $compositeProduct
            ? $compositeProduct->items->pluck('product_id')->unique()->all()
            : [];

        return Product::query()
            ->with(['variants' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')])
            ->where(function ($q) use ($existingIds) {
                $q->where(function ($inner) {
                    $inner->where('is_active', true)
                        ->where('product_type', '!=', Product::TYPE_COMPOSITE)
                        ->where('is_composite', false);
                });

                if ($existingIds !== []) {
                    $q->orWhereIn('id', $existingIds);
                }
            })
            ->when($excludeBaseId, fn ($q) => $q->where('id', '!=', $excludeBaseId))
            ->orderBy('name')
            ->get();
    }

    /**
     * @return array<int, list<array{id: int, label: string, price: float}>>
     */
    private function variantsMapForProducts(Collection $products): array
    {
        $map = [];

        foreach ($products as $product) {
            if (! $product->isVariable()) {
                $map[$product->id] = [];

                continue;
            }

            $map[$product->id] = $product->variantsForOrderForms();
        }

        return $map;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function validateCompositeItems(int $baseProductId, array $items): void
    {
        $errors = [];

        foreach ($items as $index => $itemData) {
            $productId = (int) $itemData['product_id'];

            if ($productId === $baseProductId) {
                $errors["items.{$index}.product_id"] = 'The bundle base product cannot be added as its own component.';
            }

            $component = Product::query()->find($productId);
            if (! $component) {
                continue;
            }

            if ($component->isComposite()) {
                $errors["items.{$index}.product_id"] = 'Composite products cannot be used as components.';
            }

            $variantId = isset($itemData['variant_id']) && $itemData['variant_id'] !== ''
                ? (int) $itemData['variant_id']
                : null;

            if ($component->isVariable()) {
                if (! $variantId) {
                    $errors["items.{$index}.variant_id"] = 'Select a variant for this variable product.';
                } elseif (! ProductVariant::query()->where('id', $variantId)->where('product_id', $productId)->exists()) {
                    $errors["items.{$index}.variant_id"] = 'The selected variant does not belong to this product.';
                }
            } elseif ($variantId) {
                $errors["items.{$index}.variant_id"] = 'Variants are only allowed for variable products.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function syncBundlePriceToProduct(CompositeProduct $composite): void
    {
        $composite->loadMissing('product');
        if (! $composite->product) {
            return;
        }

        $composite->product->update([
            'selling_price' => $composite->final_price,
        ]);
    }
}
