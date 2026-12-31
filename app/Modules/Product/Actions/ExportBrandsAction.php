<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Models\Brand;
use App\Modules\Product\Services\Concerns\HandlesCsvStreams;
use App\Services\QuerySearchService;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportBrandsAction extends Action
{
    use HandlesCsvStreams;

    public function run(Request $request): StreamedResponse
    {
        $query = Brand::query()
            ->when($request->search, fn ($q, $search) => app(QuerySearchService::class)->applyNameSearch($q, $search))
            ->when($request->is_active !== null && $request->is_active !== '', fn ($q) => $q->where('is_active', (bool) $request->is_active))
            ->orderBy('sort_order')
            ->orderBy('name');

        $brands = $query->get();

        $headers = [
            'ID',
            'Name',
            'Slug',
            'Description',
            'Sort Order',
            'Status',
        ];

        $rows = [];
        foreach ($brands as $brand) {
            $rows[] = [
                $brand->id,
                $brand->name,
                $brand->slug,
                $brand->description ?? '',
                $brand->sort_order,
                $brand->is_active ? 'Active' : 'Inactive',
            ];
        }

        $filename = 'brands_export_'.date('Y-m-d_His').'.csv';

        return $this->streamCsvDownload($filename, $headers, $rows);
    }

    public function htmlResponse($result = null): StreamedResponse
    {
        return $result;
    }
}
