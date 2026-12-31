<?php

declare(strict_types=1);

namespace App\Ship\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Phase 19: Security Hardening — File Upload Validation Middleware
 *
 * Validates file uploads for security.
 */
class ValidateFileUpload
{
    /**
     * Maximum file size in KB (default 10MB).
     */
    protected int $maxSize = 10240;

    /**
     * Allowed MIME types.
     */
    protected array $allowedTypes = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
        'application/pdf',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'text/csv',
    ];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->hasFile('file') || $request->hasFile('image') || $request->hasFile('attachment')) {
            $file = $request->file('file') ?? $request->file('image') ?? $request->file('attachment');

            if ($file) {
                // Check file size
                if ($file->getSize() > $this->maxSize * 1024) {
                    return response()->json([
                        'success' => false,
                        'message' => 'File size exceeds maximum allowed size of '.($this->maxSize / 1024).'MB.',
                        'code' => 'FILE_TOO_LARGE',
                    ], 422);
                }

                // Check MIME type
                if (! in_array($file->getMimeType(), $this->allowedTypes)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'File type not allowed.',
                        'code' => 'INVALID_FILE_TYPE',
                    ], 422);
                }

                // Check for executable content
                $content = file_get_contents($file->getRealPath());
                if ($this->containsExecutable($content)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'File contains executable content.',
                        'code' => 'EXECUTABLE_FILE',
                    ], 422);
                }
            }
        }

        return $next($request);
    }

    /**
     * Check if content contains executable signatures.
     */
    protected function containsExecutable(string $content): bool
    {
        $signatures = [
            "\x4d\x5a",  // MZ (DOS/Windows executable)
            "\x7f\x45\x4c\x46",  // ELF (Linux executable)
            "\xfe\xed\xfa",  // Mach-O (macOS executable)
            '<?php',  // PHP
            '<script',  // JavaScript
        ];

        foreach ($signatures as $signature) {
            if (str_starts_with($content, $signature)) {
                return true;
            }
        }

        return false;
    }
}
