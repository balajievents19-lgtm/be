<?php

namespace App\Support\RoomAllocation;

use App\Enums\RoomReceiptStatus;
use App\Enums\RoomWhatsAppStatus;
use App\Models\RoomAllocation;
use App\Models\RoomAllocationReceipt;
use App\Models\User;
use App\Support\Brand;

final class RoomAllocationReceiptService
{
    public function issue(RoomAllocation $allocation, User $actor, bool $supersedePrevious): RoomAllocationReceipt
    {
        $allocation->loadMissing(['rooms.hotel', 'rooms.room', 'guest.event']);

        if ($supersedePrevious) {
            $this->supersedeCurrent($allocation);
        }

        $version = (int) $allocation->receipts()->max('version') + 1;
        $message = $this->messageText($allocation);

        return RoomAllocationReceipt::query()->create([
            'allocation_id' => $allocation->id,
            'version' => max(1, $version),
            'status' => RoomReceiptStatus::Current,
            'message_text' => $message,
            'whatsapp_status' => RoomWhatsAppStatus::NotPrepared,
            'created_by' => $actor->id,
        ]);
    }

    public function supersedeCurrent(RoomAllocation $allocation): void
    {
        $allocation->receipts()
            ->where('status', RoomReceiptStatus::Current->value)
            ->update([
                'status' => RoomReceiptStatus::Superseded->value,
                'superseded_at' => now(),
            ]);
    }

    public function markWhatsAppOpened(RoomAllocationReceipt $receipt): RoomAllocationReceipt
    {
        if ($receipt->status !== RoomReceiptStatus::Current) {
            throw new RoomAllocationException('This receipt is outdated. Open WhatsApp from the current receipt.');
        }

        if ($receipt->whatsapp_status === RoomWhatsAppStatus::MarkedSent) {
            return $receipt;
        }

        $receipt->whatsapp_status = RoomWhatsAppStatus::Prepared;
        $receipt->whatsapp_opened_at = now();
        $receipt->save();

        return $receipt;
    }

    public function markSent(RoomAllocationReceipt $receipt, User $actor): RoomAllocationReceipt
    {
        if ($receipt->status !== RoomReceiptStatus::Current) {
            throw new RoomAllocationException('This receipt is outdated. Mark the current receipt as sent.');
        }

        $receipt->whatsapp_status = RoomWhatsAppStatus::MarkedSent;
        $receipt->marked_sent_at = now();
        $receipt->marked_sent_by = $actor->id;
        $receipt->save();

        return $receipt;
    }

    public function messageText(RoomAllocation $allocation): string
    {
        $allocation->loadMissing(['rooms.hotel', 'rooms.room', 'guest.event']);
        $guest = $allocation->guest;
        $event = $allocation->event ?? $guest?->event;
        $rooms = $allocation->rooms
            ->map(function ($line): string {
                $hotel = $line->hotel?->name ?? 'Hotel';
                $number = $line->room?->room_number ?? '?';

                return $hotel.' — Room '.$number.' ('.$line->persons_assigned.' guest'.($line->persons_assigned === 1 ? '' : 's').')';
            })
            ->implode("\n");

        $dates = $this->dateLine($allocation, $guest, $event);
        $family = trim((string) ($guest?->family_group_name ?? ''));
        $brand = Brand::name();

        $lines = [
            $brand.' — Room allocation details',
            '',
            'Event: '.($event?->name ?? ''),
            'Guest: '.($guest?->name ?? ''),
        ];
        if ($family !== '') {
            $lines[] = 'Family/group: '.$family;
        }
        $lines[] = 'Persons allocated: '.(int) $allocation->total_persons;
        if ($dates !== '') {
            $lines[] = $dates;
        }
        $lines[] = 'Allocation reference: '.$allocation->allocation_reference;
        $lines[] = 'Rooms:';
        $lines[] = $rooms !== '' ? $rooms : '—';
        $lines[] = '';
        $lines[] = 'Please show this guest name and allocation reference at hotel reception to collect the room key.';
        $lines[] = 'This is a room allocation note, not a payment receipt.';

        return implode("\n", $lines);
    }

    private function dateLine(RoomAllocation $allocation, $guest, $event): string
    {
        $from = $allocation->stay_from ?? $guest?->arrival_date ?? $event?->arrival_date;
        $to = $allocation->stay_to ?? $guest?->departure_date ?? $event?->departure_date;
        if ($from === null && $to === null) {
            return '';
        }

        $fromText = $from?->format('d M Y') ?? '—';
        $toText = $to?->format('d M Y') ?? '—';

        return 'Stay: '.$fromText.' to '.$toText;
    }
}
