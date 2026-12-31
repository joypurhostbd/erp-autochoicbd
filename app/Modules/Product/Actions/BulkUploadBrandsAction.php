<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Dtos\BulkUploadResultDto;
use App\Modules\Product\Requests\BulkUploadBrandRequest;
use App\Modules\Product\Services\BrandBulkUploadService;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

class BulkUploadBrandsAction extends Action
{
    public function __construct(
        protected BrandBulkUploadService $bulkUploadService,
    ) {}

    public function run(Request $request): BulkUploadResultDto
    {
        $file = $request->file('file');
        if (! $file) {
            throw new RuntimeException('No upload file provided.');
        }

        return $this->bulkUploadService->processUpload($file);
    }

    public function rules(): array
    {
        return (new BulkUploadBrandRequest)->rules();
    }

    public function htmlResponse($result = null): RedirectResponse
    {
        if (! $result instanceof BulkUploadResultDto) {
            return redirect()->route('brands.index')->with('error', 'Brand upload failed.');
        }

        if ($result->isSuccessful()) {
            return redirect()
                ->route('brands.index')
                ->with('success', "{$result->createdCount} brand(s) imported successfully.");
        }

        if ($result->isPartial()) {
            return redirect()
                ->route('brands.index')
                ->with('warning', "{$result->createdCount} brand(s) processed. {$result->skippedCount} row(s) had errors.")
                ->with('bulk_errors', $result->errors);
        }

        return redirect()
            ->route('brands.index')
            ->with('error', 'No brands were created.')
            ->with('bulk_errors', $result->errors);
    }

    public function jsonResponse($result = null, $status = 200): JsonResponse
    {
        if (! $result instanceof BulkUploadResultDto) {
            return response()->json(['message' => 'Brand upload failed.'], 400);
        }

        $httpStatus = $result->isFailed() ? 422 : 200;

        return response()->json([
            'message' => $result->isSuccessful()
                ? "{$result->createdCount} brand(s) imported successfully."
                : ($result->isPartial()
                    ? "{$result->createdCount} created, {$result->skippedCount} failed."
                    : 'Brand upload failed with errors.'),
            'data' => [
                'total_rows' => $result->totalRows,
                'created_count' => $result->createdCount,
                'skipped_count' => $result->skippedCount,
                'errors' => $result->errors,
            ],
        ], $httpStatus);
    }
}
