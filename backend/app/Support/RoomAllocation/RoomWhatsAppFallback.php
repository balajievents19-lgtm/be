<?php

namespace App\Support\RoomAllocation;

use App\Models\RoomAllocation;
use App\Models\RoomEventGuest;

final class RoomWhatsAppFallback
{
    public function allocationUrl(RoomAllocation $allocation): ?string
    {
        $allocation->loadMissing(['guest']);
        $receipt = $allocation->currentReceipt();
        $message = $receipt?->message_text ?: app(RoomAllocationReceiptService::class)->messageText($allocation);

        return $this->url($allocation->guest?->mobile, $message);
    }

    public function checkInUrl(RoomEventGuest $guest): ?string
    {
        $guest->loadMissing('event');
        $message = implode("\n", [
            'Balaji Royal Events — check-in update',
            'Event: '.($guest->event?->name ?? ''),
            'Guest: '.$guest->name,
            'Check-in recorded at: '.optional($guest->checked_in_at)?->format('d M Y H:i'),
            'Please collect your room key at hotel reception.',
        ]);

        return $this->url($guest->mobile, $message);
    }

    public function missingIdReminderUrl(RoomEventGuest $guest): ?string
    {
        $guest->loadMissing('event');
        $message = implode("\n", [
            'Balaji Royal Events — ID proof reminder',
            'Event: '.($guest->event?->name ?? ''),
            'Guest: '.$guest->name,
            'Please share your ID proof type and the last 4 characters with reception. Do not send a full ID number over WhatsApp.',
        ]);

        return $this->url($guest->mobile, $message);
    }

    public function url(?string $mobile, string $message): ?string
    {
        $digits = RoomPhone::whatsappDigits($mobile);
        if ($digits === null) {
            return null;
        }

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($message);
    }
}
