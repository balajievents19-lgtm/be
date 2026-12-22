<?php

namespace App\Support\RoomAllocation;

final class WhatsAppHandoff
{
    public static function url(?string $mobile, string $message): ?string
    {
        $digits = RoomPhone::whatsappDigits($mobile);
        if ($digits === null) {
            return null;
        }

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($message);
    }
}
