<?php

namespace App\Enums;

enum PaymentRecordStatus: string
{
    case Recorded = 'recorded';
    case PendingClearance = 'pending_clearance';
    case Cleared = 'cleared';
    case Bounced = 'bounced';
    case Cancelled = 'cancelled';
    case Reversed = 'reversed';

    public function label(): string
    {
        return match ($this) {
            self::Recorded => 'Recorded',
            self::PendingClearance => 'Pending Clearance',
            self::Cleared => 'Cleared',
            self::Bounced => 'Bounced',
            self::Cancelled => 'Cancelled',
            self::Reversed => 'Reversed',
        };
    }

    public function countsAsSettled(): bool
    {
        return $this === self::Recorded || $this === self::Cleared;
    }
}
