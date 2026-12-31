<?php

declare(strict_types=1);

namespace App\Ship\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class UploadedFileDto extends Dto
{
    public function __construct(
        public readonly string $filename,
        public readonly string $originalName,
        public readonly string $relativePath,
        public readonly string $fullUrl,
        public readonly string $mimeType,
        public readonly int $sizeInBytes,
        public readonly string $disk
    ) {}
}
