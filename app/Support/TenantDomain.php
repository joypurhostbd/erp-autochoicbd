<?php

namespace App\Support;

class TenantDomain
{
    public static function normalizeForStorage(string $input): string
    {
        $domain = strtolower(trim($input));
        $domain = preg_replace('#^https?://#i', '', $domain) ?? $domain;
        $domain = explode('/', $domain)[0];
        $domain = explode('?', $domain)[0];
        $domain = explode('#', $domain)[0];
        $domain = rtrim($domain, '.');

        if (preg_match('#:\d+$#', $domain)
            && ! str_contains($domain, 'localhost')
            && ! str_contains($domain, '127.0.0.1')) {
            $domain = preg_replace('#:\d+$#', '', $domain) ?? $domain;
        }

        return self::ensureFqdn($domain);
    }

    public static function ensureFqdn(string $domain): string
    {
        if ($domain === '' || str_contains($domain, '.')) {
            return $domain;
        }

        $central = strtolower(trim((string) config('app.central_domain', '')));
        if ($central !== '' && $central !== 'localhost') {
            return $domain.'.'.$central;
        }

        return $domain;
    }

    public static function normalizeHost(string $host): string
    {
        return strtolower(trim($host));
    }

    /**
     * @return list<string>
     */
    public static function lookupCandidates(string $host): array
    {
        $host = self::normalizeHost($host);
        $candidates = [$host];

        if (str_starts_with($host, 'www.')) {
            $candidates[] = substr($host, 4);
        } else {
            $candidates[] = 'www.'.$host;
        }

        $central = strtolower(trim((string) config('app.central_domain', '')));
        if ($central !== '' && str_ends_with($host, '.'.$central)) {
            $subdomain = substr($host, 0, -strlen('.'.$central));
            if ($subdomain !== '' && ! str_contains($subdomain, '.')) {
                $candidates[] = $subdomain;
            }
        }

        return array_values(array_unique(array_filter($candidates)));
    }

    /**
     * @return list<string>
     */
    public static function centralDomainsFromEnv(): array
    {
        if (filter_var(env('TENANCY_STANDALONE_MODE', false), FILTER_VALIDATE_BOOLEAN)) {
            return [];
        }

        $raw = trim((string) env('CENTRAL_DOMAINS', ''));
        if ($raw !== '') {
            return array_values(array_unique(array_filter(array_map(
                static fn (string $domain) => strtolower(trim($domain)),
                explode(',', $raw)
            ))));
        }

        $defaults = ['127.0.0.1', 'localhost', '127.0.0.1:8000', 'localhost:8000'];
        $central = strtolower(trim((string) env('CENTRAL_DOMAIN', '')));
        $appHost = strtolower(trim((string) parse_url((string) env('APP_URL', ''), PHP_URL_HOST)));

        $domains = array_filter(array_merge($defaults, [$central, $appHost]));

        if ($central !== '') {
            $domains[] = 'www.'.$central;
        }
        if ($appHost !== '' && $appHost !== $central) {
            $domains[] = 'www.'.$appHost;
        }

        return array_values(array_unique($domains));
    }
}
