<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Models\Category;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Database\Eloquent\Collection;

class ListCategoriesAction extends Action
{
    public function __construct(
        protected ProductRepositoryInterface $productRepository,
    ) {}

    public function run(): Collection
    {
        return $this->productRepository->listCategories(false);
    }

    public function htmlResponse($categories = null)
    {
        $parentCategories = Category::whereNull('parent_id')->where('is_active', true)->orderBy('name')->get();
        $totalCategories = Category::count();
        $activeCategories = Category::query()->where('is_active', true)->count();
        $rootCategories = Category::whereNull('parent_id')->count();
        $subCategories = Category::whereNotNull('parent_id')->count();

        return view('categories.index', compact('categories', 'parentCategories', 'totalCategories', 'activeCategories', 'rootCategories', 'subCategories'));
    }

    public function jsonResponse($categories = null, $status = 200)
    {
        return response()->json(['data' => $categories]);
    }
}
