<?php

namespace App\Support\RoomAllocation;

use App\Models\RoomEvent;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class RoomGuestExportService
{
    public function csv(RoomEvent $event): StreamedResponse
    {
        $filename = 'room-guests-'.$event->id.'.csv';

        return response()->streamDownload(function () use ($event): void {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                'name',
                'mobile',
                'address',
                'family_group_name',
                'guest_reference_id',
                'guest_type',
                'male_count',
                'female_count',
                'total_persons',
                'sharing_preference',
                'arrival_date',
                'departure_date',
                'allocation_status',
                'id_proof_type',
                'id_proof_last4',
                'id_checked',
                'checked_in_at',
                'checked_out_at',
            ]);

            $event->guests()->orderBy('name')->each(function ($guest) use ($handle): void {
                fputcsv($handle, [
                    $guest->name,
                    $guest->mobile,
                    $guest->address,
                    $guest->family_group_name,
                    $guest->guest_reference_id,
                    $guest->guest_type?->value,
                    $guest->male_count,
                    $guest->female_count,
                    $guest->total_persons,
                    $guest->sharing_preference?->value,
                    optional($guest->arrival_date)?->toDateString(),
                    optional($guest->departure_date)?->toDateString(),
                    $guest->allocation_status?->value,
                    $guest->id_proof_type,
                    $guest->id_proof_last4,
                    $guest->id_checked ? '1' : '0',
                    \App\Support\Analytics\AnalyticsClock::csvDateTime($guest->checked_in_at),
                    \App\Support\Analytics\AnalyticsClock::csvDateTime($guest->checked_out_at),
                ]);
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
