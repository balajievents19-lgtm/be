<?php

namespace App\Support\Analytics;

final class UserAgentParser
{
    /**
     * @return array{device_type: string, browser: string, operating_system: string}
     */
    public static function parse(?string $userAgent): array
    {
        $ua = trim((string) $userAgent);

        return [
            'device_type' => self::deviceType($ua),
            'browser' => self::browser($ua),
            'operating_system' => self::operatingSystem($ua),
        ];
    }

    private static function deviceType(string $ua): string
    {
        if ($ua === '') {
            return 'Unknown';
        }

        if (preg_match('/iPad|Tablet|PlayBook|Silk|(Android(?!.*Mobile))/i', $ua) === 1) {
            return 'Tablet';
        }

        if (preg_match('/Mobile|Android|iPhone|iPod|webOS|BlackBerry|IEMobile|Opera Mini/i', $ua) === 1) {
            return 'Mobile';
        }

        return 'Desktop';
    }

    private static function browser(string $ua): string
    {
        if ($ua === '') {
            return 'Unknown';
        }

        return match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/') || str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Chrome/') || str_contains($ua, 'CriOS/') => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari',
            default => 'Other',
        };
    }

    private static function operatingSystem(string $ua): string
    {
        if ($ua === '') {
            return 'Unknown';
        }

        return match (true) {
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') || str_contains($ua, 'iPod') => 'iOS',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Mac OS X') || str_contains($ua, 'Macintosh') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Other',
        };
    }
}
