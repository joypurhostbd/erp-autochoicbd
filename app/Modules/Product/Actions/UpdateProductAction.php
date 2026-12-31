<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Dtos\UpdateProductDto;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Services\ProductImageService;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\UploadedFile;

class UpdateProductAction extends Action
{
    public function __construct(
        protected ProductRepositoryInterface $productRepository,
    ) {}

    public function run(Product $product, UpdateProductDto $dto): Product
    {
        $oldImage = $product->image;
        $newImageStored = ! empty($dto->image) && $dto->image !== $oldImage;

        try {
            return $this->transaction(function () use ($product, $dto, $oldImage) {
                $data = $dto->onlyChanged();

                if (isset($data['attributes']) && is_array($data['attributes'])) {
                    $existingAttributes = is_array($product->attributes) ? $product->attributes : [];
                    $merged = array_replace_recursive($existingAttributes, $data['attributes']);
                    if (array_key_exists('product_attribute_images', $data['attributes'])) {
                        $merged['product_attribute_images'] = $data['attributes']['product_attribute_images'];
                    }
                    if (array_key_exists('product_attribute_values', $data['attributes'])) {
                        $merged['product_attribute_values'] = $data['attributes']['product_attribute_values'];
                    }
                    $data['attributes'] = $merged;
                }

                unset($data['remove_image']);

                if ($dto->remove_image) {
                    $data['image'] = null;
                    if (! empty($oldImage)) {
                        app(ProductImageService::class)->deleteProductImage($oldImage);
                    }
                } elseif (array_key_exists('image', $data) && $data['image'] !== null) {
                    if (! empty($oldImage) && $data['image'] !== $oldImage) {
                        app(ProductImageService::class)->deleteProductImage($oldImage);
                    }
                }

                return $this->productRepository->update($product, $data);
            });
        } catch (\Throwable $e) {
            if ($newImageStored) {
                app(ProductImageService::class)->deleteProductImage($dto->image);
            }
            throw $e;
        }
    }

    public function rules(): array
    {
        $hasImageFile = request()->file('image') instanceof UploadedFile;

        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'sku' => ['sometimes', 'string', 'max:100'],
            'barcode' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer'],
            'brand_id' => ['nullable', 'integer'],
            'brand' => ['nullable'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'selling_price' => ['nullable', 'numeric', 'min:0'],
            'wholesale_selling_price' => ['nullable', 'numeric', 'min:0'],
            'stock_quantity' => ['nullable', 'numeric'],
            'min_stock_level' => ['nullable', 'numeric', 'min:0'],
            'warehouse_id' => ['nullable', 'integer'],
            'unit' => ['nullable', 'string', 'max:50'],
            'image' => $hasImageFile
                ? [
                    'nullable',
                    'file',
                    'image',
                    'mimes:jpeg,png,jpg,webp,gif',
                    'max:10240',
                    function (string $attribute, mixed $value, \Closure $fail): void {
                        if ($value instanceof UploadedFile) {
                            $isOverFreeLimit = $value->getSize() > ProductImageService::FREE_TIER_SIZE_LIMIT_BYTES;
                            $hasOptimizerOptIn = request()->boolean('optimize_with_credit') || request()->boolean('use_ai_studio');

                            if ($isOverFreeLimit && ! $hasOptimizerOptIn) {
                                $fail('The product image exceeds 150 KB. Please upload an image under 150 KB for free, or enable Auto-Optimization / AI Studio.');
                            }
                        }
                    },
                ]
                : ['nullable', 'string', 'max:500'],
            'use_ai_studio' => ['nullable'],
            'optimize_with_credit' => ['nullable'],
            'studio_background' => ['nullable', 'string', 'in:white,transparent,black'],
            'ai_preview_token' => ['nullable', 'string', 'max:64'],
            'remove_image' => ['nullable', 'boolean'],
            'attribute_images' => ['nullable', 'array'],
            'attribute_images.*' => ['nullable', 'file', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:5120'],
            'remove_attribute_images' => ['nullable', 'array'],
            'attribute_values' => ['nullable', 'array'],
            'is_active' => ['nullable'],
            'track_inventory' => ['nullable'],
            'manage_stock' => ['nullable'],
            'track_batch' => ['nullable'],
            'track_manufacturing_date' => ['nullable'],
            'default_manufacturing_date' => ['nullable', 'string'],
            'track_expiry_date' => ['nullable'],
            'auto_calculate_expiry' => ['nullable'],
            'batch_number_prefix' => ['nullable', 'string', 'max:50'],
            'batch_number_format' => ['nullable', 'string', 'max:50'],
            'default_expiry_days' => ['nullable', 'integer', 'min:1'],
            'expiry_warning_days' => ['nullable', 'integer', 'min:1'],
            'default_expiry_date' => ['nullable', 'string'],
            'require_batch_on_purchase' => ['nullable'],
            'require_batch_on_sale' => ['nullable'],
            'initial_batch_number' => ['nullable', 'string', 'max:100'],
            'batches' => ['nullable', 'array'],
            'inventory_method' => ['nullable', 'string', 'max:50'],
            'product_type' => ['nullable', 'string', 'max:50'],
            'is_variable' => ['nullable'],
            'is_composite' => ['nullable'],
            'is_service' => ['nullable'],
            'description' => ['nullable', 'string'],
            'custom_field' => ['nullable', 'string', 'max:255'],
            'warranty' => ['nullable', 'string', 'max:255'],
            'attributes' => ['nullable', 'array'],
        ];
    }

    public function htmlResponse($product = null)
    {
        return redirect()
            ->route('products.show', $product)
            ->with('success', 'Product updated successfully.');
    }

    public function jsonResponse($product = null, $status = 200)
    {
        return response()->json([
            'message' => 'Product updated successfully.',
            'data' => $product->loadMissing(['category']),
        ]);
    }
}
