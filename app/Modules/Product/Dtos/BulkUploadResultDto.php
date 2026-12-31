<?php

declare(strict_types=1);

namespace App\Modules\Product\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class BulkUploadResultDto extends Dto
{
    /**
     * @param  array<int, string>  $errors
     * @param  array<int, array>  $failedRows
     */
    public function __construct(
        public readonly int $totalRows,
        public readonly int $createdCount,
        public readonly int $skippedCount,
        public readonly array $errors = [],
        public readonly array $failedRows = [],
    ) {}

    public function isSuccessful(): bool
    {
        return $this->createdCount > 0 && empty($this->errors);
    }

    public function isPartial(): bool
    {
        return $this->createdCount > 0 && ! empty($this->errors);
    }

    public function isFailed(): bool
    {
        return $this->createdCount === 0;
    }

    public static function fromArray(array $data): static
    {
        return new static(
            totalRows: (int) ($data['total_rows'] ?? 0),
            createdCount: (int) ($data['created_count'] ?? 0),
            skippedCount: (int) ($data['skipped_count'] ?? 0),
            errors: (array) ($data['errors'] ?? []),
            failedRows: (array) ($data['failed_rows'] ?? []),
        );
    }
}
