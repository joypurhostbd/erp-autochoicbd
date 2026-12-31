<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Services\ProductDeletionGuard;
use App\Modules\Product\Services\ProductImageService;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class DeleteProductAction extends Action
{
    public function __construct(
        protected ProductRepositoryInterface $productRepository,
        protected ProductDeletionGuard $productDeletionGuard,
    ) {}

    public function authorize(): bool
    {
        if (! Auth::check()) {
            return false;
        }

        /** @var User $user */
        $user = Auth::user();

        return (method_exists($user, 'hasPermission') && $user->hasPermission('products.delete'))
            || (method_exists($user, 'can') && $user->can('delete', Product::class));
    }

    public function run(Product|int $product): array
    {
        $productId = $product instanceof Product ? (int) $product->getKey() : (int) $product;
        $filesToDelete = [];

        $result = $this->transaction(function () use ($productId, &$filesToDelete) {
            // Lock the product row for update to prevent concurrent transactions/modifications
            /** @var Product|null $lockedProduct */
            $lockedProduct = Product::query()->where('id', $productId)->lockForUpdate()->first();

            if (! $lockedProduct) {
                return [
                    'success' => false,
                    'is_blocked' => false,
                    'message' => 'Product not found or already removed.',
                ];
            }

            // Re-evaluate dependencies inside the transactional lock boundary
            if (! $this->productDeletionGuard->canDelete($lockedProduct)) {
                $reasons = $this->productDeletionGuard->blockingReasons($productId);
                $reasonText = implode(', ', $reasons);

                return [
                    'success' => false,
                    'is_blocked' => true,
                    'message' => "Cannot permanently delete '{$lockedProduct->name}' because it has historical activity: {$reasonText}. To preserve historical transaction records, this product must be archived instead.",
                ];
            }

            // Collect main product image path for post-commit cleanup (Option A)
            if (! empty($lockedProduct->image)) {
                $filesToDelete[] = $lockedProduct->image;
            }

            // Collect variant images if any
            if ($lockedProduct->variants()->exists()) {
                foreach ($lockedProduct->variants as $variant) {
                    if (! empty($variant->image)) {
                        $filesToDelete[] = $variant->image;
                    }
                }
            }

            // Collect product attribute images if any
            $imageValues = data_get($lockedProduct->attributes, 'product_attribute_images', []);
            if (is_array($imageValues)) {
                foreach ($imageValues as $path) {
                    if (is_string($path) && str_starts_with($path, 'products/attributes/')) {
                        $filesToDelete[] = $path;
                    }
                }
            }

            // Permanently delete product and child configurations, releasing SKU and barcode
            $deleted = $this->productRepository->forceDelete($lockedProduct);

            return [
                'success' => $deleted,
                'is_blocked' => false,
                'message' => $deleted
                    ? "Product '{$lockedProduct->name}' permanently deleted. SKU and barcode released."
                    : 'Failed to delete product.',
            ];
        });

        // Perform external file cleanup outside the database transaction after successful commit (Option A)
        if (($result['success'] ?? false) && ! empty($filesToDelete)) {
            $imageService = app(ProductImageService::class);
            foreach (array_unique($filesToDelete) as $file) {
                try {
                    $imageService->deleteProductImage($file);
                } catch (\Throwable $e) {
                    Log::warning("Failed to clean up product media file '{$file}': ".$e->getMessage());
                }
            }
        }

        return $result;
    }

    public function htmlResponse($result = null)
    {
        $success = is_array($result) ? ($result['success'] ?? true) : (bool) $result;
        $message = is_array($result) ? ($result['message'] ?? 'Product deleted successfully.') : 'Product deleted successfully.';

        if (! $success) {
            return redirect()
                ->route('products.index')
                ->with('error', $message);
        }

        return redirect()
            ->route('products.index')
            ->with('success', $message);
    }

    public function jsonResponse($result = null, $status = 200)
    {
        $success = is_array($result) ? ($result['success'] ?? true) : (bool) $result;
        $message = is_array($result) ? ($result['message'] ?? 'Product deleted successfully.') : 'Product deleted successfully.';

        return response()->json([
            'success' => $success,
            'message' => $message,
        ], $success ? $status : 422);
    }
}
