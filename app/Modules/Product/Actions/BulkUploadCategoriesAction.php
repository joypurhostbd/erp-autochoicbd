<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Dtos\BulkUploadResultDto;
use App\Modules\Product\Requests\BulkUploadCategoryRequest;
use App\Modules\Product\Services\CategoryBulkUploadService;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

class BulkUploadCategoriesAction extends Action
{
    public function __construct(
        protected CategoryBulkUploadService $bulkUploadService,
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
        return (new BulkUploadCategoryRequest)->rules();
    }

    public function htmlResponse($result = null): RedirectResponse
    {
        if (! $result instanceof BulkUploadResultDto) {
            return redirect()->route('categories.index')->with('error', 'Category upload failed.');
        }

        if ($result->isSuccessful()) {
            return redirect()
                ->route('categories.index')
                ->with('success', "{$result->createdCount} category(ies) imported successfully.");
        }

        if ($result->isPartial()) {
            return redirect()
                ->route('categories.index')
                ->with('warning', "{$result->createdCount} category(ies) processed. {$result->skippedCount} row(s) had errors.")
                ->with('bulk_errors', $result->errors);
        }

        return redirect()
            ->route('categories.index')
            ->with('error', 'No categories were created.')
            ->with('bulk_errors', $result->errors);
    }

    public function jsonResponse($result = null, $status = 200): JsonResponse
    {
        if (! $result instanceof BulkUploadResultDto) {
            return response()->json(['message' => 'Category upload failed.'], 400);
        }

        $httpStatus = $result->isFailed() ? 422 : 200;

        return response()->json([
            'message' => $result->isSuccessful()
                ? "{$result->createdCount} category(ies) imported successfully."
                : ($result->isPartial()
                    ? "{$result->createdCount} created, {$result->skippedCount} failed."
                    : 'Category upload failed with errors.'),
            'data' => [
                'total_rows' => $result->totalRows,
                'created_count' => $result->createdCount,
                'skipped_count' => $result->skippedCount,
                'errors' => $result->errors,
            ],
        ], $httpStatus);
    }
}
