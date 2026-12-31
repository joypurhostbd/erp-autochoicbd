<?php

declare(strict_types=1);

namespace App\Ship\Services;

use App\Ship\Dtos\UploadedFileDto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class FileUploadService
{
    /**
     * Upload an incoming file safely to specified disk directory.
     *
     * @param  string  $directory  Target storage directory
     * @param  string  $disk  Target storage disk (e.g. 'public', 'local', 's3')
     * @param  array  $allowedMimes  Array of allowed MIME types (e.g. ['image/jpeg', 'image/png', 'application/pdf'])
     */
    public function upload(
        UploadedFile $file,
        string $directory = 'uploads',
        ?string $disk = null,
        array $allowedMimes = []
    ): UploadedFileDto {
        $effectiveDisk = $disk ?: config('filesystems.tenant_disk', 'public');

        if (! empty($allowedMimes)) {
            $mime = $file->getMimeType();
            if (! in_array($mime, $allowedMimes, true)) {
                throw new InvalidArgumentException("File MIME type [{$mime}] is not allowed.");
            }
        }

        // Sanitize directory path
        $cleanDir = trim(str_replace(['..', '\\'], ['', '/'], $directory), '/');

        // Generate secure random filename
        $originalName = $file->getClientOriginalName();
        $extension = $file->getClientOriginalExtension();
        $randomHash = Str::random(40);
        $filename = "{$randomHash}.{$extension}";

        $relativePath = $file->storeAs($cleanDir, $filename, $effectiveDisk);

        $fullUrl = tenant_storage_url($relativePath) ?? Storage::disk($effectiveDisk)->url($relativePath);
        $sizeInBytes = $file->getSize();
        $mimeType = $file->getMimeType() ?: 'application/octet-stream';

        return new UploadedFileDto(
            filename: $filename,
            originalName: $originalName,
            relativePath: $relativePath,
            fullUrl: $fullUrl,
            mimeType: $mimeType,
            sizeInBytes: $sizeInBytes,
            disk: $effectiveDisk
        );
    }
}
