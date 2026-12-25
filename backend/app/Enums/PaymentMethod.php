<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case PhonePe = 'phonepe';
    case Upi = 'upi';
    case Cash = 'cash';
    case Cheque = 'cheque';
    case BankTransfer = 'bank_transfer';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::PhonePe => 'PhonePe',
            self::Upi => 'UPI / Other UPI Apps',
            self::Cash => 'Cash',
            self::Cheque => 'Cheque',
            self::BankTransfer => 'Bank Transfer',
            self::Other => 'Other',
        };
    }

    public function isUpiFamily(): bool
    {
        return $this === self::PhonePe || $this === self::Upi;
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $method) => [$method->value => $method->label()])
            ->all();
    }
}
