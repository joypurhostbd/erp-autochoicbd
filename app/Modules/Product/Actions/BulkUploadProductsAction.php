<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Dtos\BulkUploadResultDto;
use App\Modules\Product\Requests\BulkUploadProductRequest;
use App\Modules\Product\Services\ProductBulkUploadService;
use App\Modules\SuperAdmin\Services\ResourceLimitService;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

class BulkUploadProductsAction extends Action
{
    public function __construct(
        protected ProductBulkUploadService $bulkUploadService,
    ) {}

    public function run(Request $request): BulkUploadResultDto
    {
        if (class_exists(ResourceLimitService::class)) {
            $limitError = ResourceLimitService::getLimitError('products');
            if ($limitError) {
                throw new RuntimeException($limitError);
            }
        }

        $file = $request->file('file');
        if (! $file) {
            throw new RuntimeException('No upload file provided.');
        }

        return $this->bulkUploadService->processUpload($file);
    }

    public function rules(): array
    {
        return (new BulkUploadProductRequest)->rules();
    }

    public function htmlResponse($result = null): RedirectResponse
    {
        if (! $result instanceof BulkUploadResultDto) {
            return redirect()->route('products.bulk-upload.form')->with('error', 'Upload failed.');
        }

        if ($result->isSuccessful()) {
            return redirect()
                ->route('products.index')
                ->with('success', "{$result->createdCount} product(s) created successfully.");
        }

        if ($result->isPartial()) {
            return redirect()
                ->route('products.index')
                ->with('warning', "{$result->createdCount} product(s) created. {$result->skippedCount} row(s) had errors.")
                ->with('bulk_errors', $result->errors);
        }

        return redirect()
            ->route('products.bulk-upload.form')
            ->with('error', 'No products were created.')
            ->with('bulk_errors', $result->errors);
    }

    public function jsonResponse($result = null, $status = 200): JsonResponse
    {
        if (! $result instanceof BulkUploadResultDto) {
            return response()->json(['message' => 'Upload failed.'], 400);
        }

        $httpStatus = $result->isFailed() ? 422 : 200;

        return response()->json([
            'message' => $result->isSuccessful()
                ? "{$result->createdCount} product(s) uploaded successfully."
                : ($result->isPartial()
                    ? "{$result->createdCount} created, {$result->skippedCount} failed."
                    : 'Upload failed with errors.'),
            'data' => [
                'total_rows' => $result->totalRows,
                'created_count' => $result->createdCount,
                'skipped_count' => $result->skippedCount,
                'errors' => $result->errors,
            ],
        ], $httpStatus);
    }
}
