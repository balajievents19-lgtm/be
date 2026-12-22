<?php

namespace App\Support;

use App\Models\Service;

class PublicInternalLink
{
    /**
     * Replace unpublished internal service links with the services index.
     */
    public static function sanitize(?string $url): ?string
    {
        if (! filled($url)) {
            return $url;
        }

        $path = parse_url($url, PHP_URL_PATH) ?: $url;

        if (! is_string($path) || ! preg_match('#^/services/([^/]+)/?$#', $path, $matches)) {
            return $url;
        }

        $exists = Service::query()
            ->active()
            ->where('slug', $matches[1])
            ->exists();

        return $exists ? $url : '/services';
    }
}
