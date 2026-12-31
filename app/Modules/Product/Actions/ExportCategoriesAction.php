<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Models\Category;
use App\Modules\Product\Services\Concerns\HandlesCsvStreams;
use App\Services\QuerySearchService;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportCategoriesAction extends Action
{
    use HandlesCsvStreams;

    public function run(Request $request): StreamedResponse
    {
        $query = Category::with('parent')
            ->withCount('products')
            ->when($request->search, fn ($q, $search) => app(QuerySearchService::class)->applyNameSearch($q, $search))
            ->when($request->filled('parent_id'), function ($q) use ($request) {
                if ($request->parent_id === '0') {
                    return $q->whereNull('parent_id');
                }

                return $q->where('parent_id', $request->parent_id);
            })
            ->when($request->is_active !== null && $request->is_active !== '', fn ($q) => $q->where('is_active', (bool) $request->is_active))
            ->orderBy('sort_order')
            ->orderBy('name');

        $categories = $query->get();

        $headers = [
            'ID',
            'Name',
            'Slug',
            'Parent Category',
            'Description',
            'Sort Order',
            'Status',
            'Products Count',
        ];

        $rows = [];
        foreach ($categories as $category) {
            $rows[] = [
                $category->id,
                $category->name,
                $category->slug,
                $category->parent?->name ?? '',
                $category->description ?? '',
                $category->sort_order,
                $category->is_active ? 'Active' : 'Inactive',
                $category->products_count ?? 0,
            ];
        }

        $filename = 'categories_export_'.date('Y-m-d_His').'.csv';

        return $this->streamCsvDownload($filename, $headers, $rows);
    }

    public function htmlResponse($result = null): StreamedResponse
    {
        return $result;
    }
}
