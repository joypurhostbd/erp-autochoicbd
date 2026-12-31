<?php

declare(strict_types=1);

namespace App\Modules\Product\Services;

use App\Modules\Product\Dtos\BulkUploadResultDto;
use App\Modules\Product\Models\Brand;
use App\Modules\Product\Services\Concerns\HandlesCsvStreams;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;
use SplFileObject;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BrandBulkUploadService
{
    use HandlesCsvStreams;

    /**
     * Process brand bulk upload from an uploaded CSV/TXT file.
     */
    public function processUpload(UploadedFile $file): BulkUploadResultDto
    {
        $realPath = $file->getRealPath();
        if (! $realPath || ! file_exists($realPath)) {
            throw new InvalidArgumentException('Uploaded file could not be read.');
        }

        $delimiter = $this->detectDelimiter($realPath);
        $fileObject = new SplFileObject($realPath, 'r');
        $fileObject->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY | SplFileObject::DROP_NEW_LINE);
        $fileObject->setCsvControl($delimiter);

        $headers = [];
        $headerMap = [];

        $created = 0;
        $skipped = 0;
        $errors = [];
        $failedRows = [];
        $seenNamesInFile = [];
        $rowNumber = 0;
        $isFirstRow = true;

        foreach ($fileObject as $row) {
            if ($this->isEmptyRow($row)) {
                continue;
            }

            $rowNumber++;

            if ($isFirstRow) {
                $isFirstRow = false;
                $headers = array_map([$this, 'normalizeHeaderCell'], $row);
                $headerMap = array_flip($headers);

                if (! isset($headerMap['name'])) {
                    $found = implode(', ', array_slice(array_keys($headerMap), 0, 8));
                    throw new InvalidArgumentException("CSV must have a 'name' column. Found headers: ".($found ?: '(none)'));
                }

                continue;
            }

            $data = [];
            foreach ($headers as $idx => $col) {
                $data[$col] = isset($row[$idx]) ? trim((string) $row[$idx]) : '';
            }

            $name = $data['name'] ?? '';

            if ($name === '') {
                $errMsg = "Row {$rowNumber}: 'name' is required.";
                $errors[] = $errMsg;
                $failedRows[] = ['row' => $rowNumber, 'error' => $errMsg];
                $skipped++;

                continue;
            }

            $nameLower = strtolower($name);
            if (isset($seenNamesInFile[$nameLower])) {
                $errMsg = "Row {$rowNumber} ('{$name}'): Duplicate brand name in this upload file.";
                $errors[] = $errMsg;
                $failedRows[] = ['row' => $rowNumber, 'name' => $name, 'error' => $errMsg];
                $skipped++;

                continue;
            }
            $seenNamesInFile[$nameLower] = true;

            $slug = ! empty($data['slug']) ? Str::slug($data['slug']) : Str::slug($name);
            $description = ! empty($data['description']) ? $data['description'] : null;
            $sortOrder = isset($data['sort_order']) && $data['sort_order'] !== '' ? (int) $data['sort_order'] : 0;
            $isActive = $this->parseBoolean($data['is_active'] ?? '1');

            try {
                DB::transaction(function () use (
                    $name,
                    $slug,
                    $description,
                    $sortOrder,
                    $isActive,
                    &$created
                ) {
                    $existing = Brand::query()
                        ->where(function ($q) use ($name, $slug) {
                            $q->where('name', $name)->orWhere('slug', $slug);
                        })
                        ->first();

                    if ($existing) {
                        $existing->update([
                            'description' => $description ?? $existing->description,
                            'sort_order' => $sortOrder,
                            'is_active' => $isActive,
                        ]);
                    } else {
                        $uniqueSlug = $slug;
                        $counter = 1;
                        while (Brand::where('slug', $uniqueSlug)->exists()) {
                            $uniqueSlug = "{$slug}-{$counter}";
                            $counter++;
                        }

                        Brand::create([
                            'tenant_id' => tenant('id'),
                            'name' => $name,
                            'slug' => $uniqueSlug,
                            'description' => $description,
                            'sort_order' => $sortOrder,
                            'is_active' => $isActive,
                        ]);
                    }

                    $created++;
                });
            } catch (\Throwable $e) {
                Log::error("Bulk brand upload row {$rowNumber} failed: ".$e->getMessage(), ['exception' => $e]);
                $errMsg = "Row {$rowNumber} ('{$name}'): ".$e->getMessage();
                $errors[] = $errMsg;
                $failedRows[] = ['row' => $rowNumber, 'name' => $name, 'error' => $errMsg];
                $skipped++;
            }
        }

        if ($isFirstRow) {
            throw new InvalidArgumentException('The CSV file is empty or missing headers.');
        }

        return new BulkUploadResultDto(
            totalRows: max(0, $rowNumber - 1),
            createdCount: $created,
            skippedCount: $skipped,
            errors: $errors,
            failedRows: $failedRows,
        );
    }

    /**
     * Generate standard CSV template stream download for brands.
     */
    public function generateTemplateStream(): StreamedResponse
    {
        $headers = [
            'name',
            'slug',
            'description',
            'sort_order',
            'is_active',
        ];

        $example1 = [
            'Apple',
            'apple',
            'Consumer electronics and software',
            '1',
            '1',
        ];

        $example2 = [
            'Samsung',
            'samsung',
            'Global electronics manufacturer',
            '2',
            '1',
        ];

        $example3 = [
            'Sony',
            'sony',
            'Gaming, audio, and camera technology',
            '3',
            '1',
        ];

        return $this->streamCsvDownload(
            'brands_bulk_upload_template.csv',
            $headers,
            [$example1, $example2, $example3]
        );
    }
}
