<?php

namespace App\Enums;

enum RoomGuestType: string
{
    case Family = 'family';
    case Single = 'single';
    case Group = 'group';

    public function label(): string
    {
        return match ($this) {
            self::Family => 'Family',
            self::Single => 'Single Person',
            self::Group => 'Group',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $type) => [$type->value => $type->label()])
            ->all();
    }
}
