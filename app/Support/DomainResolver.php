<?php

namespace App\Support;

class DomainResolver
{
    public static function normalize(?string $domain): string
    {
        $domain = strtolower(trim((string) $domain));

        if ($domain === '') {
            return '';
        }

        $candidate = str_contains($domain, '://') ? $domain : '//' . $domain;
        $host = parse_url($candidate, PHP_URL_HOST);

        if (!is_string($host) || $host === '') {
            return '';
        }

        return preg_replace('/^www\./i', '', rtrim($host, '.'));
    }

    public static function mainDomain(): string
    {
        return self::normalize(config('domains.main_site'));
    }

    public static function mainDomains(): array
    {
        $domains = array_merge(
            [config('domains.main_site')],
            preg_split('/\s*,\s*/', (string) config('domains.main_site_aliases'), -1, PREG_SPLIT_NO_EMPTY)
        );

        return array_values(array_unique(array_filter(array_map([self::class, 'normalize'], $domains))));
    }

    public static function isMainDomain(?string $domain): bool
    {
        $domain = self::normalize($domain);

        return $domain !== '' && in_array($domain, self::mainDomains(), true);
    }

    public static function siteDomain(?string $requestHost): string
    {
        $domain = self::normalize($requestHost);

        return self::isMainDomain($domain) ? self::mainDomain() : $domain;
    }
}
