<?php

namespace App\Enums;

enum RoomGuestAllocationStatus: string
{
    case NotAllocated = 'not_allocated';
    case PartiallyAllocated = 'partial';
    case FullyAllocated = 'full';

    public function label(): string
    {
        return match ($this) {
            self::NotAllocated => 'Not Allocated',
            self::PartiallyAllocated => 'Partially Allocated',
            self::FullyAllocated => 'Fully Allocated',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::NotAllocated => 'gray',
            self::PartiallyAllocated => 'warning',
            self::FullyAllocated => 'success',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $status) => [$status->value => $status->label()])
            ->all();
    }
}
