<?php

namespace App\Support;

final class PackagePrice
{
    public const ENQUIRE_LABEL = 'Enquire for Pricing';

    public static function isConsistent(?string $label, mixed $amount): bool
    {
        $label = trim((string) $label);
        $hasAmount = $amount !== null && $amount !== '';

        if ($label === '' || ! $hasAmount) {
            return false;
        }

        $labelDigits = preg_replace('/\D+/', '', $label) ?? '';
        $amountDigits = preg_replace('/\D+/', '', (string) (int) round((float) $amount)) ?? '';

        return $labelDigits !== '' && $amountDigits !== '' && str_contains($labelDigits, $amountDigits);
    }

    public static function publicLabel(?string $label, mixed $amount): string
    {
        return self::isConsistent($label, $amount)
            ? trim((string) $label)
            : self::ENQUIRE_LABEL;
    }
}
