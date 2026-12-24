<?php

namespace App\Support\RoomAllocation;

use App\Models\RoomEvent;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class RoomAllocationReportService
{
    public function allocationsCsv(RoomEvent $event): StreamedResponse
    {
        $filename = 'room-allocations-'.$event->id.'.csv';

        return response()->streamDownload(function () use ($event): void {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                'allocation_reference',
                'guest_name',
                'family_group_name',
                'hotel',
                'room_number',
                'persons_assigned',
                'stay_from',
                'stay_to',
                'status',
                'checked_in_at',
                'checked_out_at',
            ]);

            $event->allocations()
                ->with(['guest', 'rooms.hotel', 'rooms.room'])
                ->orderBy('id')
                ->each(function ($allocation) use ($handle): void {
                    foreach ($allocation->rooms as $line) {
                        fputcsv($handle, [
                            $allocation->allocation_reference,
                            $allocation->guest?->name,
                            $allocation->guest?->family_group_name,
                            $line->hotel?->name,
                            $line->room?->room_number,
                            $line->persons_assigned,
                            optional($allocation->stay_from)?->toDateString(),
                            optional($allocation->stay_to)?->toDateString(),
                            $allocation->status?->value,
                            \App\Support\Analytics\AnalyticsClock::csvDateTime($allocation->guest?->checked_in_at),
                            \App\Support\Analytics\AnalyticsClock::csvDateTime($allocation->guest?->checked_out_at),
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
