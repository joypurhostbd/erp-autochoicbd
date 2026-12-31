<?php

declare(strict_types=1);

namespace App\Ship\Services;

use InvalidArgumentException;

class SsrfProtectionService
{
    /**
     * Validate whether a destination URL is safe from SSRF attacks.
     *
     * Rejects:
     * - Non-HTTP/HTTPS schemes
     * - Loopback addresses (127.0.0.1, localhost, ::1)
     * - Private RFC 1918 subnets (10.0.0.0/8, 172.16.0.0/12, 192.168.0.0/16)
     * - Link-local / Cloud metadata subnets (169.254.0.0/16, fe80::/10)
     * - IPv6 Unique Local (fc00::/7)
     * - Broadcast / 0.0.0.0
     *
     * @param  string  $url  The URL to validate
     * @param  bool  $allowPrivateForTesting  If true, bypasses private IP restriction (for test mocking)
     * @return bool True if the URL is safe
     *
     * @throws InvalidArgumentException When URL is malformed or targets unsafe network destinations
     */
    public function isSafeUrl(string $url, bool $allowPrivateForTesting = false): bool
    {
        if (empty($url) || ! filter_var($url, FILTER_VALIDATE_URL)) {
            throw new InvalidArgumentException('The provided URL is invalid or malformed.');
        }

        $parts = parse_url($url);
        if (! $parts || empty($parts['host'])) {
            throw new InvalidArgumentException('Unable to parse host from URL.');
        }

        $scheme = strtolower($parts['scheme'] ?? '');
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new InvalidArgumentException("Unsupported URL scheme '{$scheme}'. Only HTTP and HTTPS are permitted.");
        }

        $host = strtolower($parts['host']);

        // Check for localhost / loopback aliases
        if ($host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local') || $host === '127.0.0.1' || $host === '::1') {
            if (! $allowPrivateForTesting) {
                throw new InvalidArgumentException('Target host refers to a loopback or local address.');
            }
        }

        // Resolve host to IP address
        $ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);

        if ($ip === $host && ! filter_var($ip, FILTER_VALIDATE_IP)) {
            // DNS resolution failed or unresolved hostname in test environment
            if ($allowPrivateForTesting) {
                return true;
            }
            throw new InvalidArgumentException("Unable to resolve hostname '{$host}'.");
        }

        if (! $allowPrivateForTesting) {
            $isPublic = filter_var(
                $ip,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
            );

            if ($isPublic === false) {
                throw new InvalidArgumentException("Target IP '{$ip}' belongs to a private, reserved, or link-local network.");
            }
        }

        return true;
    }
}
