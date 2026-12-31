<?php

namespace App\Modules\Product\UI\API\Controllers;

use App\Modules\Product\Models\Category;
use App\Ship\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends BaseController
{
    /**
     * Display a listing of categories.
     */
    public function index(Request $request)
    {
        $query = Category::with('parent', 'children')
            ->when($request->search, fn ($q, $search) => $q->where('name', 'like', "%{$search}%"))
            ->when($request->parent_id !== null, fn ($q, $parentId) => $q->where('parent_id', $parentId))
            ->when($request->is_active !== null, fn ($q, $active) => $q->where('is_active', $active))
            ->orderBy('sort_order');

        if ($request->per_page) {
            $categories = $query->paginate($request->per_page);

            return $this->sendPaginatedResponse($categories, 'Categories retrieved successfully');
        }

        $categories = $query->get();

        return $this->sendResponse($categories, 'Categories retrieved successfully');
    }

    /**
     * Store a newly created category.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'parent_id' => 'nullable|exists:categories,id',
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:categories,slug',
            'description' => 'nullable|string',
            'image' => 'nullable|string',
            'sort_order' => 'nullable|integer',
            'is_active' => 'boolean',
        ]);

        $category = Category::query()->create($validated);

        return $this->sendResponse($category->load('parent', 'children'), 'Category created successfully', 201);
    }

    /**
     * Display the specified category.
     */
    public function show($id)
    {
        $category = Category::with('parent', 'children', 'products')->findOrFail($id);

        return $this->sendResponse($category, 'Category retrieved successfully');
    }

    /**
     * Update the specified category.
     */
    public function update(Request $request, $id)
    {
        $category = Category::findOrFail($id);

        $validated = $request->validate([
            'parent_id' => 'nullable|exists:categories,id',
            'name' => 'sometimes|required|string|max:255',
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('categories')->ignore($category->id)],
            'description' => 'nullable|string',
            'image' => 'nullable|string',
            'sort_order' => 'nullable|integer',
            'is_active' => 'boolean',
        ]);

        $category->update($validated);

        return $this->sendResponse($category->load('parent', 'children'), 'Category updated successfully');
    }

    /**
     * Remove the specified category.
     */
    public function destroy($id)
    {
        $category = Category::findOrFail($id);
        $category->delete();

        return $this->sendResponse([], 'Category deleted successfully');
    }
}
