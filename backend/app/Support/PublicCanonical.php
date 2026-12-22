<?php

namespace App\Support;

class PublicCanonical
{
    /**
     * Keep canonical URLs on the official public host and current path.
     */
    public static function official(?string $stored, string $fallbackPath, string $siteUrl): string
    {
        $siteUrl = rtrim($siteUrl, '/');
        $fallback = $fallbackPath === '/'
            ? $siteUrl
            : $siteUrl.'/'.ltrim($fallbackPath, '/');

        if (! filled($stored)) {
            return $fallback;
        }

        $stored = trim($stored);

        if (str_starts_with($stored, '/')) {
            $relative = '/'.ltrim($stored, '/');

            return $relative === '/' ? $siteUrl : $siteUrl.$relative;
        }

        $host = parse_url($stored, PHP_URL_HOST);
        $siteHost = parse_url($siteUrl, PHP_URL_HOST);
        $path = parse_url($stored, PHP_URL_PATH) ?: '';

        if (! is_string($host) || ! is_string($siteHost) || strcasecmp($host, $siteHost) !== 0) {
            return $fallback;
        }

        $normalizedPath = '/'.ltrim($path, '/');
        $normalizedFallback = '/'.ltrim($fallbackPath, '/');

        if ($normalizedFallback !== '/' && rtrim($normalizedPath, '/') !== rtrim($normalizedFallback, '/')) {
            return $fallback;
        }

        return rtrim($stored, '/') ?: $fallback;
    }
}
