<?php

namespace App\Support;

use App\Models\OfficeLocation;
use App\Models\Setting;

final class PublicNap
{
    public const CITY_LOCATION = 'Jhunjhunu, Rajasthan, India';

    public static function publicAddress(?string $settingsAddress = null, ?string $officeAddress = null): string
    {
        $settingsAddress ??= Setting::query()->value('address');
        $officeAddress ??= OfficeLocation::query()
            ->where('is_primary', true)
            ->value('address');

        $settings = self::normalize($settingsAddress);
        $office = self::normalize($officeAddress);

        if ($settings !== '' && $office !== '' && $settings !== $office) {
            return self::CITY_LOCATION;
        }

        $resolved = trim((string) ($settingsAddress ?: $officeAddress ?: ''));

        return $resolved !== '' ? $resolved : self::CITY_LOCATION;
    }

    public static function streetAddressForSchema(?string $settingsAddress = null, ?string $officeAddress = null): ?string
    {
        $public = self::publicAddress($settingsAddress, $officeAddress);

        return $public === self::CITY_LOCATION ? null : $public;
    }

    private static function normalize(?string $value): string
    {
        $value = strtolower(trim((string) $value));
        $value = preg_replace('/\s+/', ' ', $value) ?? $value;
        $value = str_replace([',', '.', '(', ')'], '', $value);

        return trim($value);
    }
}
