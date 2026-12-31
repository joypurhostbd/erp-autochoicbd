<?php

declare(strict_types=1);

namespace App\Modules\Product\Services\Concerns;

use Symfony\Component\HttpFoundation\StreamedResponse;

trait HandlesCsvStreams
{
    /**
     * Detect CSV delimiter (comma, semicolon, tab).
     */
    public function detectDelimiter(string $filePath): string
    {
        $file = @fopen($filePath, 'r');
        if (! $file) {
            return ',';
        }

        $firstLine = fgets($file);
        fclose($file);

        if (! $firstLine) {
            return ',';
        }

        $delimiters = [',', ';', "\t"];
        $counts = [];

        foreach ($delimiters as $delim) {
            $counts[$delim] = count(str_getcsv($firstLine, $delim));
        }

        arsort($counts);

        return array_key_first($counts) ?: ',';
    }

    /**
     * Normalize header cell string by stripping BOM and control characters.
     */
    public function normalizeHeaderCell(?string $cell): string
    {
        $s = (string) $cell;
        $s = preg_replace('/^\xEF\xBB\xBF/', '', $s); // Strip UTF-8 BOM
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', (string) $s);

        return trim(strtolower((string) $s));
    }

    /**
     * Check if a row from SplFileObject or CSV parser is empty or only whitespace.
     */
    public function isEmptyRow(mixed $row): bool
    {
        if (empty($row)) {
            return true;
        }

        if (is_array($row)) {
            return trim(implode('', $row)) === '';
        }

        return trim((string) $row) === '';
    }

    /**
     * Parse flexible boolean values (1, 0, yes, no, true, false, on, off, active, inactive).
     */
    public function parseBoolean(mixed $value, bool $default = true): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if ($value === null || $value === '') {
            return $default;
        }

        $v = strtolower(trim((string) $value));

        if (in_array($v, ['1', 'yes', 'true', 'on', 'active'], true)) {
            return true;
        }

        if (in_array($v, ['0', 'no', 'false', 'off', 'inactive'], true)) {
            return false;
        }

        return $default;
    }

    /**
     * Sanitize cell value to prevent CSV injection in spreadsheet software.
     */
    public function sanitizeCsvCell(mixed $value): string
    {
        $str = (string) ($value ?? '');

        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@'], true)) {
            return "'".$str;
        }

        return $str;
    }

    /**
     * Stream a downloadable CSV response with UTF-8 BOM for Excel compatibility.
     *
     * @param  array<int, string>  $headers
     * @param  iterable<array<int, mixed>>  $rows
     */
    public function streamCsvDownload(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        $callback = function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM for Excel
            fputcsv($out, $headers);

            foreach ($rows as $row) {
                $sanitizedRow = array_map(fn ($cell) => $this->sanitizeCsvCell($cell), (array) $row);
                fputcsv($out, $sanitizedRow);
            }

            fclose($out);
        };

        return response()->streamDownload($callback, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ]);
    }
}
