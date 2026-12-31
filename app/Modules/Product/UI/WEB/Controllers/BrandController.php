<?php

namespace App\Modules\Product\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Product\Actions\BulkUploadBrandsAction;
use App\Modules\Product\Actions\ExportBrandsAction;
use App\Modules\Product\Models\Brand;
use App\Modules\Product\Services\BrandBulkUploadService;
use App\Services\QuerySearchService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BrandController extends Controller
{
    public function index(Request $request)
    {
        if ($request->query('export') === 'csv' || $request->has('export')) {
            return ExportBrandsAction::make()->asController($request);
        }

        $query = Brand::query()
            ->when($request->search, fn ($q, $search) => app(QuerySearchService::class)->applyNameSearch($q, $search))
            ->when($request->is_active !== null && $request->is_active !== '', fn ($q) => $q->where('is_active', (bool) $active))
            ->orderBy('sort_order')
            ->orderBy('name');

        $brands = $query->paginate(20);

        $totalBrands = Brand::count();
        $activeBrands = Brand::query()->where('is_active', true)->count();
        $inactiveBrands = Brand::query()->where('is_active', false)->count();

        return view('brands.index', compact('brands', 'totalBrands', 'activeBrands', 'inactiveBrands'));
    }

    public function export(Request $request): StreamedResponse
    {
        return ExportBrandsAction::make()->asController($request);
    }

    public function bulkUploadTemplate(BrandBulkUploadService $bulkUploadService): StreamedResponse
    {
        return $bulkUploadService->generateTemplateStream();
    }

    public function bulkUpload(Request $request)
    {
        return BulkUploadBrandsAction::make()->asController($request);
    }

    public function create()
    {
        return view('brands.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:brands,slug',
            'description' => 'nullable|string',
            'sort_order' => 'nullable|integer',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->has('is_active') ? (bool) $request->input('is_active') : true;
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        Brand::query()->create($validated);

        return redirect()->route('brands.index')->with('success', 'Brand created successfully!');
    }

    public function edit($id)
    {
        $brand = Brand::findOrFail($id);

        return view('brands.edit', compact('brand'));
    }

    public function update(Request $request, $id)
    {
        $brand = Brand::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('brands')->ignore($brand->id)],
            'description' => 'nullable|string',
            'sort_order' => 'nullable|integer',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->has('is_active') ? (bool) $request->input('is_active') : false;
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        $brand->update($validated);

        return redirect()->route('brands.index')->with('success', 'Brand updated successfully!');
    }

    public function destroy($id)
    {
        $brand = Brand::findOrFail($id);

        $brand->delete();

        return redirect()->route('brands.index')->with('success', 'Brand deleted successfully!');
    }
}
