<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Services\Backup\Drivers;

use App\Modules\SuperAdmin\Contracts\StorageDriverInterface;
use App\Modules\SuperAdmin\Models\BackupDestination;
use Throwable;

class CurlSftpStorageDriver implements StorageDriverInterface
{
    protected function buildSftpUrl(BackupDestination $destination, string $remotePath): string
    {
        $host = (string) $destination->host;
        $port = $destination->port ?: 22;
        $cleanPath = '/'.ltrim($remotePath, '/');

        return "sftp://{$host}:{$port}{$cleanPath}";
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

    /**
     * Configure authentication on cURL handle (Password or SSH Key).
     */
    protected function configureAuth($ch, BackupDestination $destination, ?string &$tempKeyFile = null): void
    {
        $username = (string) $destination->username;
        $password = (string) ($destination->decrypted_password ?? '');
        $privateKey = (string) ($destination->decrypted_private_key ?? '');
        $passphrase = (string) ($destination->decrypted_passphrase ?? '');

        if (! empty($privateKey)) {
            // Write private key to a temporary secure file for cURL libssh2
            $tempKeyFile = tempnam(sys_get_temp_dir(), 'sftp_key_');
            file_put_contents($tempKeyFile, $privateKey);
            @chmod($tempKeyFile, 0600);

            curl_setopt($ch, CURLOPT_SSH_AUTH_TYPES, CURLSSH_AUTH_PUBLICKEY | CURLSSH_AUTH_PASSWORD);
            curl_setopt($ch, CURLOPT_USERPWD, "{$username}:");
            curl_setopt($ch, CURLOPT_SSH_PRIVATE_KEYFILE, $tempKeyFile);
            if (! empty($passphrase)) {
                curl_setopt($ch, CURLOPT_KEYPASSWD, $passphrase);
            }
        } else {
            curl_setopt($ch, CURLOPT_SSH_AUTH_TYPES, CURLSSH_AUTH_PASSWORD);
            curl_setopt($ch, CURLOPT_USERPWD, "{$username}:{$password}");
        }
    }

    public function upload(string $localFilePath, BackupDestination $destination, string $remoteFileName, ?string $subDirectory = null): array
    {
        $start = microtime(true);
        $remotePath = $this->buildRemotePath($destination, $remoteFileName, $subDirectory);
        $url = $this->buildSftpUrl($destination, $remotePath);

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
        $tempKeyFile = null;

        $this->configureAuth($ch, $destination, $tempKeyFile);

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_UPLOAD => true,
            CURLOPT_INFILE => $fp,
            CURLOPT_INFILESIZE => $fileSize,
            CURLOPT_FTP_CREATE_MISSING_DIRS => true,
            CURLOPT_CONNECTTIMEOUT => min(20, $destination->timeout ?: 30),
            CURLOPT_TIMEOUT => max(300, $destination->timeout ?: 3600),
        ]);

        $result = curl_exec($ch);
        $error = curl_error($ch);
        $errno = curl_errno($ch);
        @curl_close($ch);
        fclose($fp);

        if ($tempKeyFile && file_exists($tempKeyFile)) {
            @unlink($tempKeyFile);
        }

        $latency = (int) ((microtime(true) - $start) * 1000);

        if ($result === false || $errno !== 0) {
            return [
                'success' => false,
                'remote_path' => '',
                'latency_ms' => $latency,
                'message' => "SFTP upload failed (code {$errno}): {$error}",
            ];
        }

        return [
            'success' => true,
            'remote_path' => $remotePath,
            'latency_ms' => $latency,
            'message' => "Successfully uploaded to SFTP destination ({$latency}ms).",
        ];
    }

    public function testConnection(BackupDestination $destination): array
    {
        $start = microtime(true);
        $probeFileName = '.probe_'.uniqid().'.tmp';
        $remotePath = $this->buildRemotePath($destination, $probeFileName);
        $url = $this->buildSftpUrl($destination, $remotePath);

        $tempFile = tempnam(sys_get_temp_dir(), 'sftp_probe_');
        if ($tempFile === false) {
            return [
                'success' => false,
                'latency_ms' => 0,
                'message' => 'Failed to create local temporary probe file.',
            ];
        }

        file_put_contents($tempFile, 'joypurhost-sftp-probe-test');
        $stream = fopen($tempFile, 'rb');
        $ch = null;
        $tempKeyFile = null;

        try {
            if (! $stream) {
                throw new \RuntimeException('Failed to open local temporary probe file for reading.');
            }

            $ch = curl_init();
            $this->configureAuth($ch, $destination, $tempKeyFile);

            curl_setopt_array($ch, [
                CURLOPT_URL => $url,
                CURLOPT_UPLOAD => true,
                CURLOPT_INFILE => $stream,
                CURLOPT_INFILESIZE => filesize($tempFile),
                CURLOPT_FTP_CREATE_MISSING_DIRS => true,
                CURLOPT_CONNECTTIMEOUT => min(15, $destination->timeout ?: 15),
                CURLOPT_TIMEOUT => 30,
            ]);

            $result = curl_exec($ch);
            $error = curl_error($ch);
            $errno = curl_errno($ch);
            $latency = (int) ((microtime(true) - $start) * 1000);

            if ($result === false || $errno !== 0) {
                return [
                    'success' => false,
                    'latency_ms' => $latency,
                    'message' => "SSH/SFTP Handshake failed ({$errno}): {$error}",
                ];
            }

            // Clean up probe file
            $this->delete($destination, $remotePath);

            return [
                'success' => true,
                'latency_ms' => $latency,
                'message' => "SSH/SFTP connection verified & remote directory writable ({$latency}ms).",
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'latency_ms' => (int) ((microtime(true) - $start) * 1000),
                'message' => 'SFTP error: '.$e->getMessage(),
            ];
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
            if ($ch) {
                @curl_close($ch);
            }
            if ($tempKeyFile && file_exists($tempKeyFile)) {
                @unlink($tempKeyFile);
            }
            if (file_exists($tempFile)) {
                @unlink($tempFile);
            }
        }
    }

    public function delete(BackupDestination $destination, string $remotePath): bool
    {
        $cleanPath = '/'.ltrim(str_replace('\\', '/', $remotePath), '/');
        $url = $this->buildSftpUrl($destination, '/');

        $ch = curl_init();
        $tempKeyFile = null;
        $this->configureAuth($ch, $destination, $tempKeyFile);

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_QUOTE => ["rm {$cleanPath}"],
            CURLOPT_NOBODY => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => min(15, $destination->timeout ?: 15),
            CURLOPT_TIMEOUT => 30,
        ]);

        $result = curl_exec($ch);
        @curl_close($ch);

        if ($tempKeyFile && file_exists($tempKeyFile)) {
            @unlink($tempKeyFile);
        }

        return $result !== false;
    }

    public function downloadToLocal(BackupDestination $destination, string $remotePath, string $targetLocalPath): bool
    {
        $url = $this->buildSftpUrl($destination, $remotePath);
        $fp = @fopen($targetLocalPath, 'wb');
        if (! $fp) {
            return false;
        }

        $ch = curl_init();
        $tempKeyFile = null;
        $this->configureAuth($ch, $destination, $tempKeyFile);

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_FILE => $fp,
            CURLOPT_CONNECTTIMEOUT => 20,
            CURLOPT_TIMEOUT => max(300, $destination->timeout ?: 3600),
        ]);

        $result = curl_exec($ch);
        @curl_close($ch);
        fclose($fp);

        if ($tempKeyFile && file_exists($tempKeyFile)) {
            @unlink($tempKeyFile);
        }

        return $result !== false;
    }
}
