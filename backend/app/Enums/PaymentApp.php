<?php

namespace App\Enums;

enum PaymentApp: string
{
    case PhonePe = 'phonepe';
    case GooglePay = 'google_pay';
    case Paytm = 'paytm';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::PhonePe => 'PhonePe',
            self::GooglePay => 'Google Pay',
            self::Paytm => 'Paytm',
            self::Other => 'Other UPI App',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $app) => [$app->value => $app->label()])
            ->all();
    }
}
