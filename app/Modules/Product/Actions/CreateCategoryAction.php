<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Dtos\CreateCategoryDto;
use App\Modules\Product\Models\Category;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Str;

class CreateCategoryAction extends Action
{
    public function __construct(
        protected ProductRepositoryInterface $productRepository,
    ) {}

    public function run(CreateCategoryDto $dto): Category
    {
        return $this->transaction(function () use ($dto) {
            $data = $dto->toArray();
            if (empty($data['slug'])) {
                $data['slug'] = Str::slug($dto->name);
            }

            return $this->productRepository->createCategory($data);
        });
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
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
            ->with('success', 'Category created successfully.');
    }

    public function jsonResponse($category = null, $status = 201)
    {
        return response()->json([
            'message' => 'Category created successfully.',
            'data' => $category,
        ], $status);
    }
}
