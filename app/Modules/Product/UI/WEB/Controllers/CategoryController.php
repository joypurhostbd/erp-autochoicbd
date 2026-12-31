<?php

namespace App\Modules\Product\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Product\Actions\BulkUploadCategoriesAction;
use App\Modules\Product\Actions\ExportCategoriesAction;
use App\Modules\Product\Models\Category;
use App\Modules\Product\Services\CategoryBulkUploadService;
use App\Services\QuerySearchService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        if ($request->query('export') === 'csv' || $request->has('export')) {
            return ExportCategoriesAction::make()->asController($request);
        }

        $query = Category::with('parent')
            ->withCount(['products', 'children'])
            ->when($request->search, fn ($q, $search) => app(QuerySearchService::class)->applyNameSearch($q, $search))
            ->when($request->filled('parent_id'), function ($q) use ($request) {
                if ($request->parent_id === '0') {
                    return $q->whereNull('parent_id');
                }

                return $q->where('parent_id', $request->parent_id);
            })
            ->when($request->is_active !== null, fn ($q, $active) => $q->where('is_active', $active))
            ->orderBy('sort_order');

        $categories = $query->paginate(20);
        $parentCategories = Category::whereNull('parent_id')->where('is_active', true)->orderBy('name')->get();

        // Summary statistics
        $totalCategories = Category::count();
        $activeCategories = Category::query()->where('is_active', true)->count();
        $rootCategories = Category::whereNull('parent_id')->count();
        $subCategories = Category::whereNotNull('parent_id')->count();

        return view('categories.index', compact('categories', 'parentCategories', 'totalCategories', 'activeCategories', 'rootCategories', 'subCategories'));
    }

    public function export(Request $request): StreamedResponse
    {
        return ExportCategoriesAction::make()->asController($request);
    }

    public function bulkUploadTemplate(CategoryBulkUploadService $bulkUploadService): StreamedResponse
    {
        return $bulkUploadService->generateTemplateStream();
    }

    public function bulkUpload(Request $request)
    {
        return BulkUploadCategoriesAction::make()->asController($request);
    }

    public function create()
    {
        $parentCategories = Category::whereNull('parent_id')->where('is_active', true)->orderBy('name')->get();

        return view('categories.create', compact('parentCategories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'parent_id' => 'nullable|exists:categories,id',
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:categories,slug',
            'description' => 'nullable|string',
            'sort_order' => 'nullable|integer',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->has('is_active') ? (bool) $request->input('is_active') : true;
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        Category::query()->create($validated);

        return redirect()->route('categories.index')->with('success', 'Category created successfully!');
    }

    public function show($id)
    {
        $category = Category::with('parent', 'children', 'products')->findOrFail($id);

        return view('categories.show', compact('category'));
    }

    public function edit($id)
    {
        $category = Category::findOrFail($id);
        $parentCategories = Category::whereNull('parent_id')->where('is_active', true)->where('id', '!=', $id)->orderBy('name')->get();

        return view('categories.edit', compact('category', 'parentCategories'));
    }

    public function update(Request $request, $id)
    {
        $category = Category::findOrFail($id);

        $validated = $request->validate([
            'parent_id' => 'nullable|exists:categories,id',
            'name' => 'required|string|max:255',
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('categories')->ignore($category->id)],
            'description' => 'nullable|string',
            'sort_order' => 'nullable|integer',
            'is_active' => 'boolean',
        ]);

        // Prevent setting itself as parent
        if ($validated['parent_id'] == $id) {
            return back()->withErrors(['parent_id' => 'A category cannot be its own parent.'])->withInput();
        }

        $validated['is_active'] = $request->has('is_active') ? (bool) $request->input('is_active') : false;
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        $category->update($validated);

        return redirect()->route('categories.index')->with('success', 'Category updated successfully!');
    }

    public function destroy($id)
    {
        $category = Category::findOrFail($id);

        // Check if category has children
        if ($category->children()->count() > 0) {
            return redirect()->route('categories.index')->withErrors(['error' => 'Cannot delete category with subcategories. Please delete subcategories first.']);
        }

        // Check if category has products
        if ($category->products()->count() > 0) {
            return redirect()->route('categories.index')->withErrors(['error' => 'Cannot delete category with products. Please reassign or delete products first.']);
        }

        $category->delete();

        return redirect()->route('categories.index')->with('success', 'Category deleted successfully!');
    }
}
