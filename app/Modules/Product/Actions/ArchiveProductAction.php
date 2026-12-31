<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Models\Product;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Auth;

class ArchiveProductAction extends Action
{
    public function __construct(
        protected ProductRepositoryInterface $productRepository,
    ) {}

    public function authorize(): bool
    {
        if (! Auth::check()) {
            return false;
        }

        /** @var User $user */
        $user = Auth::user();

        return (method_exists($user, 'hasPermission') && $user->hasPermission('products.edit'))
            || (method_exists($user, 'can') && $user->can('update', Product::class));
    }

    public function run(Product|int $product): array
    {
        $productId = $product instanceof Product ? (int) $product->getKey() : (int) $product;

        return $this->transaction(function () use ($productId) {
            /** @var Product|null $lockedProduct */
            $lockedProduct = Product::query()->where('id', $productId)->lockForUpdate()->first();

            if (! $lockedProduct) {
                return [
                    'success' => false,
                    'message' => 'Product not found.',
                ];
            }

            $archived = $this->productRepository->archive($lockedProduct);

            return [
                'success' => $archived,
                'message' => $archived
                    ? "Product '{$lockedProduct->name}' has been archived and will not appear in new transactions."
                    : 'Failed to archive product.',
            ];
        });
    }

    public function htmlResponse($result = null)
    {
        $success = is_array($result) ? ($result['success'] ?? true) : (bool) $result;
        $message = is_array($result) ? ($result['message'] ?? 'Product archived successfully.') : 'Product archived successfully.';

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
        $message = is_array($result) ? ($result['message'] ?? 'Product archived successfully.') : 'Product archived successfully.';

        return response()->json([
            'success' => $success,
            'message' => $message,
        ], $success ? $status : 422);
    }
}
