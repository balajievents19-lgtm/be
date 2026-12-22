<?php

namespace App\Support\RoomAllocation;

final class RoomPhone
{
    /**
     * Digits for wa.me. Indian 10-digit numbers become 91XXXXXXXXXX.
     * Numbers that already include a country code are kept. Returns null when empty/invalid.
     */
    public static function whatsappDigits(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        $hasPlus = str_starts_with($trimmed, '+');
        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';

        if ($digits === '') {
            return null;
        }

        if (strlen($digits) === 10) {
            return '91'.$digits;
        }

        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            return '91'.substr($digits, 1);
        }

        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            return $digits;
        }

        if ($hasPlus && strlen($digits) >= 8 && strlen($digits) <= 15) {
            return $digits;
        }

        if (strlen($digits) >= 11 && strlen($digits) <= 15) {
            return $digits;
        }

        return null;
    }

    public static function display(?string $value): string
    {
        return trim((string) $value);
    }
}
