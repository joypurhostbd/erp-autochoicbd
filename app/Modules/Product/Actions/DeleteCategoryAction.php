<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Models\Category;
use App\Ship\Abstracts\Actions\Action;

class DeleteCategoryAction extends Action
{
    public function __construct(
        protected ProductRepositoryInterface $productRepository,
    ) {}

    public function run(Category $category): bool
    {
        return $this->transaction(function () use ($category) {
            return $this->productRepository->deleteCategory($category);
        });
    }

    public function htmlResponse($data = null)
    {
        return redirect()
            ->route('categories.index')
            ->with('success', 'Category deleted successfully.');
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json(['message' => 'Category deleted successfully.']);
    }
}
