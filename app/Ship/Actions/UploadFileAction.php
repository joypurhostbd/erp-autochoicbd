<?php

declare(strict_types=1);

namespace App\Ship\Actions;

use App\Ship\Abstracts\Actions\Action;
use App\Ship\Dtos\UploadedFileDto;
use App\Ship\Services\FileUploadService;
use Illuminate\Http\UploadedFile;

class UploadFileAction extends Action
{
    public function __construct(
        protected FileUploadService $fileUploadService
    ) {}

    /**
     * Execute file upload.
     */
    public function run(
        UploadedFile $file,
        string $directory = 'uploads',
        ?string $disk = null,
        array $allowedMimes = []
    ): UploadedFileDto {
        return $this->fileUploadService->upload($file, $directory, $disk, $allowedMimes);
    }
}
