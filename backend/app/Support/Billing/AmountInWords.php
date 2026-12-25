<?php

namespace App\Support\Billing;

use App\Support\Estimates\EstimateMoney;

final class AmountInWords
{
    /** @var list<string> */
    private const ONES = [
        '', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine',
        'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen',
        'Seventeen', 'Eighteen', 'Nineteen',
    ];

    /** @var list<string> */
    private const TENS = [
        '', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety',
    ];

    public static function rupees(string|int|float $amount): string
    {
        $normalized = EstimateMoney::of($amount);
        [$rupees, $paise] = array_pad(explode('.', $normalized, 2), 2, '00');
        $rupeeWords = self::indian((int) $rupees);
        $paiseValue = (int) $paise;

        $words = 'Rupees '.($rupeeWords !== '' ? $rupeeWords : 'Zero');
        if ($paiseValue > 0) {
            $words .= ' and '.self::indian($paiseValue).' Paise';
        }

        return $words.' Only';
    }

    private static function indian(int $number): string
    {
        if ($number === 0) {
            return '';
        }

        $parts = [];
        $crore = intdiv($number, 10000000);
        $number %= 10000000;
        $lakh = intdiv($number, 100000);
        $number %= 100000;
        $thousand = intdiv($number, 1000);
        $number %= 1000;
        $hundred = intdiv($number, 100);
        $rest = $number % 100;

        if ($crore > 0) {
            $parts[] = self::twoDigits($crore).' Crore';
        }
        if ($lakh > 0) {
            $parts[] = self::twoDigits($lakh).' Lakh';
        }
        if ($thousand > 0) {
            $parts[] = self::twoDigits($thousand).' Thousand';
        }
        if ($hundred > 0) {
            $parts[] = self::ONES[$hundred].' Hundred';
        }
        if ($rest > 0) {
            $parts[] = self::twoDigits($rest);
        }

        return implode(' ', $parts);
    }

    private static function twoDigits(int $number): string
    {
        if ($number < 20) {
            return self::ONES[$number];
        }

        $ten = intdiv($number, 10);
        $one = $number % 10;

        return trim(self::TENS[$ten].' '.self::ONES[$one]);
    }
}
