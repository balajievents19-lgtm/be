<?php

namespace App\Enums;

enum RoomWhatsAppStatus: string
{
    case NotPrepared = 'not_prepared';
    case Prepared = 'prepared';
    case MarkedSent = 'marked_sent';

    public function label(): string
    {
        return match ($this) {
            self::NotPrepared => 'Not Prepared',
            self::Prepared => 'Prepared / WhatsApp Opened',
            self::MarkedSent => 'Manually Marked Sent',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::NotPrepared => 'gray',
            self::Prepared => 'info',
            self::MarkedSent => 'success',
        };
    }
}
