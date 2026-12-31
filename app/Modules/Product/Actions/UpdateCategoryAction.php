<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Dtos\UpdateCategoryDto;
use App\Modules\Product\Models\Category;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Str;

class UpdateCategoryAction extends Action
{
    public function __construct(
        protected ProductRepositoryInterface $productRepository,
    ) {}

    public function run(Category $category, UpdateCategoryDto $dto): Category
    {
        return $this->transaction(function () use ($category, $dto) {
            $data = $dto->onlyChanged();
            if (isset($data['name']) && empty($data['slug'])) {
                $data['slug'] = Str::slug($data['name']);
            }

            return $this->productRepository->updateCategory($category, $data);
        });
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'parent_id' => ['nullable', 'integer'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function htmlResponse($category = null)
    {
        return redirect()
            ->route('categories.index')
            ->with('success', 'Category updated successfully.');
    }

    public function jsonResponse($category = null, $status = 200)
    {
        return response()->json([
            'message' => 'Category updated successfully.',
            'data' => $category,
        ]);
    }
}
