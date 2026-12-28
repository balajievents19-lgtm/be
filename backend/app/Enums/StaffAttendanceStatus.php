<?php

namespace App\Enums;

enum StaffAttendanceStatus: string
{
    case Present = 'present';
    case HalfDay = 'half_day';
    case Absent = 'absent';

    public function label(): string
    {
        return match ($this) {
            self::Present => 'Present',
            self::HalfDay => 'Half day',
            self::Absent => 'Absent',
        };
    }

    public function days(): string
    {
        return match ($this) {
            self::Present => '1.00',
            self::HalfDay => '0.50',
            self::Absent => '0.00',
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
