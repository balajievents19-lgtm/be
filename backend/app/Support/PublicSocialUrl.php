<?php

namespace App\Support;

final class PublicSocialUrl
{
    /**
     * @var list<string>
     */
    private const PLACEHOLDER_HOSTS = [
        'facebook.com',
        'linkedin.com',
        'x.com',
        'twitter.com',
        'youtube.com',
        'instagram.com',
    ];

    public static function sanitize(?string $href): ?string
    {
        $href = trim((string) $href);
        if ($href === '' || ! preg_match('#^https?://#i', $href)) {
            return null;
        }

        $host = strtolower((string) parse_url($href, PHP_URL_HOST));
        $host = preg_replace('/^www\./', '', $host) ?? $host;
        $path = trim((string) parse_url($href, PHP_URL_PATH), '/');

        if (in_array($host, self::PLACEHOLDER_HOSTS, true) && $path === '') {
            return null;
        }

        return $href;
    }
}
