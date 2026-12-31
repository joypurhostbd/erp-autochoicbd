<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Services\Backup\Drivers;

use App\Modules\SuperAdmin\Contracts\StorageDriverInterface;
use App\Modules\SuperAdmin\Models\BackupDestination;
use Throwable;

class CurlFtpStorageDriver implements StorageDriverInterface
{
    protected function buildFtpUrl(BackupDestination $destination, string $remotePath): string
    {
        $scheme = $destination->ssl ? 'ftps' : 'ftp';
        $host = (string) $destination->host;
        $port = $destination->port ?: 21;
        $cleanPath = '/'.ltrim($remotePath, '/');

        return "{$scheme}://{$host}:{$port}{$cleanPath}";
    }

    protected function buildRemotePath(BackupDestination $destination, string $fileName, ?string $subDirectory = null): string
    {
        $root = '/'.trim((string) ($destination->root_path ?: '/'), '/');
        if ($root === '/') {
            $root = '';
        }

        if ($subDirectory) {
            $root .= '/'.trim($subDirectory, '/');
        }

        return $root.'/'.ltrim($fileName, '/');
    }

    public function upload(string $localFilePath, BackupDestination $destination, string $remoteFileName, ?string $subDirectory = null): array
    {
        $start = microtime(true);
        $remotePath = $this->buildRemotePath($destination, $remoteFileName, $subDirectory);
        $url = $this->buildFtpUrl($destination, $remotePath);

        $fp = @fopen($localFilePath, 'rb');
        if (! $fp) {
            return [
                'success' => false,
                'remote_path' => '',
                'latency_ms' => 0,
                'message' => "Cannot open local file: {$localFilePath}",
            ];
        }

        $fileSize = filesize($localFilePath);
        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_USERPWD => "{$destination->username}:{$destination->decrypted_password}",
            CURLOPT_UPLOAD => true,
            CURLOPT_INFILE => $fp,
            CURLOPT_INFILESIZE => $fileSize,
            CURLOPT_FTP_CREATE_MISSING_DIRS => true,
            CURLOPT_CONNECTTIMEOUT => min(20, $destination->timeout ?: 30),
            CURLOPT_TIMEOUT => max(300, $destination->timeout ?: 3600),
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
        ]);

        if ($destination->passive) {
            curl_setopt($ch, CURLOPT_FTP_USE_EPSV, true);
        }

        if ($destination->ssl) {
            curl_setopt($ch, CURLOPT_USE_SSL, CURLUSESSL_TRY);
            curl_setopt($ch, CURLOPT_FTP_SSL, CURLFTPSSL_TRY);
        }

        $result = curl_exec($ch);
        $error = curl_error($ch);
        $errno = curl_errno($ch);
        @curl_close($ch);
        fclose($fp);

        $latency = (int) ((microtime(true) - $start) * 1000);

        if ($result === false || $errno !== 0) {
            return [
                'success' => false,
                'remote_path' => '',
                'latency_ms' => $latency,
                'message' => "FTP upload failed (code {$errno}): {$error}",
            ];
        }

        return [
            'success' => true,
            'remote_path' => $remotePath,
            'latency_ms' => $latency,
            'message' => "Successfully uploaded to FTP destination ({$latency}ms).",
        ];
    }

    public function testConnection(BackupDestination $destination): array
    {
        $start = microtime(true);
        $probeFileName = '.probe_'.uniqid().'.tmp';
        $remotePath = $this->buildRemotePath($destination, $probeFileName);
        $url = $this->buildFtpUrl($destination, $remotePath);

        $tempFile = tempnam(sys_get_temp_dir(), 'ftp_probe_');
        if ($tempFile === false) {
            return [
                'success' => false,
                'latency_ms' => 0,
                'message' => 'Failed to create local temporary probe file.',
            ];
        }

        file_put_contents($tempFile, 'joypurhost-ftp-probe-test');
        $stream = fopen($tempFile, 'rb');
        $ch = null;

        try {
            if (! $stream) {
                throw new \RuntimeException('Failed to open local temporary probe file for reading.');
            }

            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $url,
                CURLOPT_USERPWD => "{$destination->username}:{$destination->decrypted_password}",
                CURLOPT_UPLOAD => true,
                CURLOPT_INFILE => $stream,
                CURLOPT_INFILESIZE => filesize($tempFile),
                CURLOPT_FTP_CREATE_MISSING_DIRS => true,
                CURLOPT_CONNECTTIMEOUT => min(15, $destination->timeout ?: 15),
                CURLOPT_TIMEOUT => 30,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false,
            ]);

            if ($destination->passive) {
                curl_setopt($ch, CURLOPT_FTP_USE_EPSV, true);
            }

            if ($destination->ssl) {
                curl_setopt($ch, CURLOPT_USE_SSL, CURLUSESSL_TRY);
                curl_setopt($ch, CURLOPT_FTP_SSL, CURLFTPSSL_TRY);
            }

            $result = curl_exec($ch);
            $error = curl_error($ch);
            $errno = curl_errno($ch);
            $latency = (int) ((microtime(true) - $start) * 1000);

            if ($result === false || $errno !== 0) {
                return [
                    'success' => false,
                    'latency_ms' => $latency,
                    'message' => "FTP Handshake failed ({$errno}): {$error}",
                ];
            }

            // Clean up probe file
            $this->delete($destination, $remotePath);

            return [
                'success' => true,
                'latency_ms' => $latency,
                'message' => "FTP connection successful & directory writable ({$latency}ms).",
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'latency_ms' => (int) ((microtime(true) - $start) * 1000),
                'message' => 'FTP error: '.$e->getMessage(),
            ];
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
            if ($ch) {
                @curl_close($ch);
            }
            if (file_exists($tempFile)) {
                @unlink($tempFile);
            }
        }
    }

    public function delete(BackupDestination $destination, string $remotePath): bool
    {
        $cleanPath = '/'.ltrim(str_replace('\\', '/', $remotePath), '/');
        $url = $this->buildFtpUrl($destination, '/');

        $ch = curl_init();
        $options = [
            CURLOPT_URL => $url,
            CURLOPT_USERPWD => "{$destination->username}:{$destination->decrypted_password}",
            CURLOPT_QUOTE => ["DELE {$cleanPath}"],
            CURLOPT_NOBODY => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => min(15, $destination->timeout ?: 15),
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
        ];

        if ($destination->passive) {
            $options[CURLOPT_FTP_USE_EPSV] = true;
        }

        if ($destination->ssl) {
            $options[CURLOPT_USE_SSL] = CURLUSESSL_TRY;
            $options[CURLOPT_FTP_SSL] = CURLFTPSSL_TRY;
        }

        curl_setopt_array($ch, $options);

        $result = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        @curl_close($ch);

        // Success if transfer succeeded or FTP returned 250 (deleted) or 550 (already deleted / not found)
        return $result !== false || in_array($httpCode, [200, 250, 550], true);
    }

    public function downloadToLocal(BackupDestination $destination, string $remotePath, string $targetLocalPath): bool
    {
        $url = $this->buildFtpUrl($destination, $remotePath);
        $fp = @fopen($targetLocalPath, 'wb');
        if (! $fp) {
            return false;
        }

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_USERPWD => "{$destination->username}:{$destination->decrypted_password}",
            CURLOPT_FILE => $fp,
            CURLOPT_CONNECTTIMEOUT => 20,
            CURLOPT_TIMEOUT => max(300, $destination->timeout ?: 3600),
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
        ]);

        if ($destination->passive) {
            curl_setopt($ch, CURLOPT_FTP_USE_EPSV, true);
        }

        if ($destination->ssl) {
            curl_setopt($ch, CURLOPT_USE_SSL, CURLUSESSL_TRY);
            curl_setopt($ch, CURLOPT_FTP_SSL, CURLFTPSSL_TRY);
        }

        $result = curl_exec($ch);
        @curl_close($ch);
        fclose($fp);

        return $result !== false;
    }
}
