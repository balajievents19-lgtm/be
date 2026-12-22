<?php

namespace App\Support\RoomAllocation;

use App\Enums\RoomAllocationRecordStatus;
use App\Enums\RoomSharingPreference;
use App\Models\RoomAllocation;
use App\Models\RoomAllocationRoom;
use App\Models\RoomEventGuest;
use App\Models\RoomHotelRoom;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

final class RoomOccupancyService
{
    /**
     * @return Collection<int, RoomAllocationRoom>
     */
    public function overlappingLines(
        int $roomId,
        ?string $from,
        ?string $to,
        ?int $ignoreAllocationId = null,
    ): Collection {
        return RoomAllocationRoom::query()
            ->where('room_id', $roomId)
            ->whereHas('allocation', function ($query) use ($from, $to, $ignoreAllocationId): void {
                $query->where('status', RoomAllocationRecordStatus::Active->value)
                    ->when($ignoreAllocationId, fn ($q) => $q->where('id', '!=', $ignoreAllocationId));

                $this->applyDateOverlap($query, $from, $to);
            })
            ->with(['allocation.guest'])
            ->get();
    }

    /**
     * @return list<array{guest: RoomEventGuest, male: int, female: int, sharing: RoomSharingPreference, persons: int}>
     */
    public function occupants(int $roomId, ?string $from, ?string $to, ?int $ignoreAllocationId = null): array
    {
        $rows = [];
        foreach ($this->overlappingLines($roomId, $from, $to, $ignoreAllocationId) as $line) {
            $allocation = $line->allocation;
            $guest = $allocation?->guest;
            if ($guest === null) {
                continue;
            }
            $sharing = $guest->sharing_preference instanceof RoomSharingPreference
                ? $guest->sharing_preference
                : RoomSharingPreference::OwnFamily;
            $rows[] = [
                'guest' => $guest,
                'male' => (int) $line->male_count,
                'female' => (int) $line->female_count,
                'sharing' => $sharing,
                'persons' => (int) $line->persons_assigned,
            ];
        }

        return $rows;
    }

    public function occupiedPersons(int $roomId, ?string $from, ?string $to, ?int $ignoreAllocationId = null): int
    {
        return (int) collect($this->occupants($roomId, $from, $to, $ignoreAllocationId))
            ->sum(fn (array $row): int => $row['persons']);
    }

    public function allocatedRoomCountForEventHotel(int $eventId, int $hotelId, ?int $ignoreAllocationId = null): int
    {
        return (int) RoomAllocationRoom::query()
            ->where('hotel_id', $hotelId)
            ->whereHas('allocation', function ($query) use ($eventId, $ignoreAllocationId): void {
                $query->where('event_id', $eventId)
                    ->where('status', RoomAllocationRecordStatus::Active->value)
                    ->when($ignoreAllocationId, fn ($q) => $q->where('id', '!=', $ignoreAllocationId));
            })
            ->distinct()
            ->count('room_id');
    }

    public function datesOverlap(?string $aFrom, ?string $aTo, ?string $bFrom, ?string $bTo): bool
    {
        $aStart = $this->start($aFrom);
        $aEnd = $this->end($aTo);
        $bStart = $this->start($bFrom);
        $bEnd = $this->end($bTo);

        return $aStart <= $bEnd && $bStart <= $aEnd;
    }

    /**
     * @param  Builder<RoomAllocation>  $query
     */
    private function applyDateOverlap($query, ?string $from, ?string $to): void
    {
        $start = $this->start($from)->toDateString();
        $end = $this->end($to)->toDateString();

        $query->where(function ($inner) use ($start, $end): void {
            $inner->where(function ($row) use ($start, $end): void {
                $row->whereDate('stay_from', '<=', $end)
                    ->whereDate('stay_to', '>=', $start);
            })->orWhere(function ($row): void {
                $row->whereNull('stay_from')->whereNull('stay_to');
            })->orWhere(function ($row) use ($start): void {
                $row->whereNull('stay_from')->whereDate('stay_to', '>=', $start);
            })->orWhere(function ($row) use ($end): void {
                $row->whereNull('stay_to')->whereDate('stay_from', '<=', $end);
            });
        });
    }

    private function start(?string $date): Carbon
    {
        return $date ? Carbon::parse($date)->startOfDay() : Carbon::parse('1970-01-01')->startOfDay();
    }

    private function end(?string $date): Carbon
    {
        return $date ? Carbon::parse($date)->startOfDay() : Carbon::parse('2999-12-31')->startOfDay();
    }

    public function remainingCapacity(RoomHotelRoom $room, ?string $from, ?string $to, ?int $ignoreAllocationId = null): int
    {
        $used = $this->occupiedPersons($room->id, $from, $to, $ignoreAllocationId);

        return max(0, $room->totalCapacity() - $used);
    }
}
