<?php

declare(strict_types=1);

namespace App\Ship\Storage\Services;

use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

class FileSecurityValidator
{
    /**
     * Dangerous file extensions forbidden under all circumstances.
     */
    protected const FORBIDDEN_EXTENSIONS = [
        'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar',
        'sh', 'bash', 'zsh', 'exe', 'bat', 'cmd', 'com', 'msi', 'vbs',
        'py', 'pl', 'cgi', 'jar', 'jsp', 'asp', 'aspx', 'scr', 'bin',
    ];

    /**
     * Inspect file binary header (magic bytes) to ascertain true underlying file format.
     */
    public function detectMagicMime(string $binary): string
    {
        $len = strlen($binary);

        if ($len >= 3 && str_starts_with($binary, "\xFF\xD8\xFF")) {
            return 'image/jpeg';
        }

        if ($len >= 8 && str_starts_with($binary, "\x89PNG\r\n\x1a\n")) {
            return 'image/png';
        }

        if ($len >= 6 && (str_starts_with($binary, 'GIF87a') || str_starts_with($binary, 'GIF89a'))) {
            return 'image/gif';
        }

        if ($len >= 12 && str_starts_with($binary, 'RIFF') && substr($binary, 8, 4) === 'WEBP') {
            return 'image/webp';
        }

        if ($len >= 4 && str_starts_with($binary, '%PDF')) {
            return 'application/pdf';
        }

        if ($len >= 4 && str_starts_with($binary, "PK\x03\x04")) {
            return 'application/zip';
        }

        // Plain text or CSV if all ASCII/UTF-8 and no null bytes in sample
        $sample = substr($binary, 0, 1024);
        if (! str_contains($sample, "\0")) {
            return 'text/plain';
        }

        return 'application/octet-stream';
    }

    /**
     * Check if content contains hidden executable scripts or polyglot payloads.
     */
    public function isExecutableOrScript(string $content, string $filename = ''): bool
    {
        // 1. Check dangerous extensions
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (in_array($ext, self::FORBIDDEN_EXTENSIONS, true)) {
            return true;
        }

        // 2. Binary executable signatures (MZ, ELF, Mach-O)
        if (str_starts_with($content, "\x4d\x5a") || str_starts_with($content, "\x7f\x45\x4c\x46") || str_starts_with($content, "\xfe\xed\xfa")) {
            return true;
        }

        // 3. Polyglot PHP code injection anywhere in file
        if (stripos($content, '<?php') !== false || stripos($content, '<?=') !== false || stripos($content, '<%') !== false) {
            return true;
        }

        // 4. PHAR deserialization stub
        if (stripos($content, '__HALT_COMPILER()') !== false) {
            return true;
        }

        // 5. Embedded malicious JavaScript (e.g. in SVG or XML)
        if (stripos($content, '<script') !== false || stripos($content, 'javascript:') !== false) {
            return true;
        }

        return false;
    }

    /**
     * Assert that an uploaded file satisfies magic-byte validation and does not contain malware payloads.
     *
     * @throws InvalidArgumentException
     */
    public function assertSafeFile(UploadedFile $file, array $allowedMimes = []): void
    {
        $filename = $file->getClientOriginalName();
        $ext = strtolower($file->getClientOriginalExtension());

        if (in_array($ext, self::FORBIDDEN_EXTENSIONS, true)) {
            throw new InvalidArgumentException("File extension .{$ext} is forbidden for security compliance.");
        }

        $content = file_get_contents($file->getRealPath());
        if ($content === false) {
            throw new InvalidArgumentException('Cannot read uploaded file contents.');
        }

        if ($this->isExecutableOrScript($content, $filename)) {
            throw new InvalidArgumentException('Security violation: File contains unauthorized script or executable signatures.');
        }

        $detectedMime = $this->detectMagicMime($content);

        if (! empty($allowedMimes)) {
            // Normalize zip vs openxml
            $isMatch = in_array($detectedMime, $allowedMimes, true)
                || (in_array('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $allowedMimes, true) && $detectedMime === 'application/zip')
                || (in_array('text/csv', $allowedMimes, true) && $detectedMime === 'text/plain');

            if (! $isMatch) {
                throw new InvalidArgumentException("File header binary verification failed. Detected MIME [{$detectedMime}] does not match allowed types.");
            }
        }
    }
}
