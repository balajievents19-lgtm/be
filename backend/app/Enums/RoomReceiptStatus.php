<?php

namespace App\Enums;

enum RoomReceiptStatus: string
{
    case Current = 'current';
    case Superseded = 'superseded';

    public function label(): string
    {
        return match ($this) {
            self::Current => 'Current',
            self::Superseded => 'Outdated',
        };
    }
}
