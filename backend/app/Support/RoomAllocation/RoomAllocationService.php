<?php

namespace App\Support\RoomAllocation;

use App\Enums\RoomAllocationRecordStatus;
use App\Enums\RoomGuestAllocationStatus;
use App\Enums\RoomSharingPreference;
use App\Models\RoomAllocation;
use App\Models\RoomAllocationAudit;
use App\Models\RoomAllocationRoom;
use App\Models\RoomEvent;
use App\Models\RoomEventGuest;
use App\Models\RoomEventHotel;
use App\Models\RoomHotelRoom;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RoomAllocationService
{
    public function __construct(
        private readonly RoomOccupancyService $occupancy,
        private readonly RoomSharingGuard $sharing,
        private readonly RoomAllocationNumberGenerator $numbers,
        private readonly RoomAllocationReceiptService $receipts,
        private readonly RoomAllocationAccess $access,
    ) {}

    /**
     * @param  list<array{room_id:int, persons:int, extra_beds?:int, male_count?:int, female_count?:int}>  $rooms
     */
    public function allocate(RoomEventGuest $guest, array $payload, User $actor): RoomAllocation
    {
        if (! $this->access->canAllocate($actor, $guest->event)) {
            throw new RoomAllocationException('You are not allowed to allocate rooms for this event.');
        }

        try {
            return DB::transaction(function () use ($guest, $payload, $actor): RoomAllocation {
                $guest = RoomEventGuest::query()->lockForUpdate()->findOrFail($guest->id);
                $event = RoomEvent::query()->lockForUpdate()->findOrFail($guest->event_id);

                $rooms = $payload['rooms'] ?? [];
                if (! is_array($rooms) || $rooms === []) {
                    throw new RoomAllocationException('Select at least one room, or clear the allocation separately.');
                }

                $stayFrom = $this->dateOrNull($payload['stay_from'] ?? $guest->arrival_date ?? $event->arrival_date);
                $stayTo = $this->dateOrNull($payload['stay_to'] ?? $guest->departure_date ?? $event->departure_date);
                $this->assertStayOrder($stayFrom, $stayTo);

                $sharingConfirmed = (bool) ($payload['sharing_confirmed'] ?? false);
                $managerApproved = (bool) ($payload['manager_approved'] ?? false);
                $approvalReason = trim((string) ($payload['approval_reason'] ?? ''));
                $changeReason = trim((string) ($payload['change_reason'] ?? ''));

                if ($managerApproved && ! $this->access->canApproveSharing($actor)) {
                    throw new RoomAllocationException('Only an authorized manager can approve sharing exceptions.');
                }

                $existing = RoomAllocation::query()
                    ->where('guest_id', $guest->id)
                    ->where('status', RoomAllocationRecordStatus::Active->value)
                    ->lockForUpdate()
                    ->first();

                $normalizedRooms = $this->normalizeRooms($rooms, $guest);
                $this->assertGuestCapacity($guest, $normalizedRooms);
                $this->assertRoomsAndQuota($event, $normalizedRooms, $stayFrom, $stayTo, $existing?->id, $guest, $sharingConfirmed, $managerApproved, $actor);

                $allocation = $existing ?? new RoomAllocation([
                    'allocation_reference' => $this->numbers->next(),
                    'event_id' => $event->id,
                    'guest_id' => $guest->id,
                    'created_by' => $actor->id,
                ]);

                $before = $existing ? $this->snapshot($existing) : null;

                $needsApproval = $guest->sharing_preference === RoomSharingPreference::ManagerApproval
                    || $this->anyRoomNeedsApproval($normalizedRooms, $stayFrom, $stayTo, $existing?->id, $guest);

                if ($needsApproval && ! $managerApproved) {
                    throw new RoomAllocationException('An authorized manager must approve this allocation before it can be saved.');
                }

                $allocation->fill([
                    'stay_from' => $stayFrom,
                    'stay_to' => $stayTo,
                    'total_persons' => collect($normalizedRooms)->sum('persons'),
                    'status' => RoomAllocationRecordStatus::Active,
                    'sharing_confirmed' => $sharingConfirmed,
                    'manager_approval_required' => $needsApproval,
                    'manager_approved_at' => $managerApproved ? now() : null,
                    'manager_approved_by' => $managerApproved ? $actor->id : null,
                    'approval_reason' => $managerApproved ? ($approvalReason !== '' ? $approvalReason : null) : null,
                    'change_reason' => $changeReason !== '' ? $changeReason : $allocation->change_reason,
                    'updated_by' => $actor->id,
                ]);
                $allocation->save();

                $allocation->rooms()->delete();
                foreach ($normalizedRooms as $line) {
                    $allocation->rooms()->create([
                        'hotel_id' => $line['hotel_id'],
                        'room_id' => $line['room_id'],
                        'persons_assigned' => $line['persons'],
                        'extra_beds' => $line['extra_beds'],
                        'male_count' => $line['male_count'],
                        'female_count' => $line['female_count'],
                    ]);
                }

                $this->revalidateAfterWrite($allocation->fresh(['rooms.room', 'guest']), $guest, $actor, $sharingConfirmed, $managerApproved);

                $this->refreshGuestStatus($guest->fresh());
                $this->receipts->issue($allocation->fresh(['rooms.hotel', 'rooms.room', 'guest.event']), $actor, $before !== null);

                RoomAllocationAudit::query()->create([
                    'event_id' => $event->id,
                    'guest_id' => $guest->id,
                    'allocation_id' => $allocation->id,
                    'user_id' => $actor->id,
                    'action' => $before === null ? 'created' : 'updated',
                    'payload' => [
                        'before' => $before,
                        'after' => $this->snapshot($allocation->fresh(['rooms'])),
                    ],
                    'reason' => $changeReason !== '' ? $changeReason : ($approvalReason !== '' ? $approvalReason : null),
                ]);

                return $allocation->fresh(['rooms.hotel', 'rooms.room', 'guest', 'receipts']);
            });
        } catch (RoomAllocationException $exception) {
            throw ValidationException::withMessages([
                'allocation' => $exception->getMessage(),
            ]);
        }
    }

    public function clear(RoomEventGuest $guest, User $actor, ?string $reason = null): void
    {
        if (! $this->access->canAllocate($actor, $guest->event)) {
            throw ValidationException::withMessages([
                'allocation' => 'You are not allowed to change allocations for this event.',
            ]);
        }

        DB::transaction(function () use ($guest, $actor, $reason): void {
            $guest = RoomEventGuest::query()->lockForUpdate()->findOrFail($guest->id);
            $existing = RoomAllocation::query()
                ->where('guest_id', $guest->id)
                ->where('status', RoomAllocationRecordStatus::Active->value)
                ->lockForUpdate()
                ->first();

            if ($existing === null) {
                return;
            }

            $before = $this->snapshot($existing);
            $this->receipts->supersedeCurrent($existing);
            $existing->status = RoomAllocationRecordStatus::Superseded;
            $existing->change_reason = $reason;
            $existing->updated_by = $actor->id;
            $existing->save();

            RoomAllocationAudit::query()->create([
                'event_id' => $guest->event_id,
                'guest_id' => $guest->id,
                'allocation_id' => $existing->id,
                'user_id' => $actor->id,
                'action' => 'cleared',
                'payload' => ['before' => $before],
                'reason' => $reason,
            ]);

            $this->refreshGuestStatus($guest->fresh());
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function suggestions(RoomEventGuest $guest, int $hotelId, ?string $from, ?string $to): array
    {
        $needed = $guest->unallocatedPersons();
        if ($needed === 0) {
            $needed = (int) $guest->total_persons;
        }

        $assignment = RoomEventHotel::query()
            ->where('event_id', $guest->event_id)
            ->where('hotel_id', $hotelId)
            ->first();

        if ($assignment === null) {
            return [];
        }

        $quotaLeft = max(0, (int) $assignment->rooms_reserved - $this->occupancy->allocatedRoomCountForEventHotel($guest->event_id, $hotelId, $guest->activeAllocation()?->id));

        $rooms = RoomHotelRoom::query()
            ->where('hotel_id', $hotelId)
            ->where('is_active', true)
            ->orderBy('room_number')
            ->get();

        $out = [];
        foreach ($rooms as $room) {
            $remaining = $this->occupancy->remainingCapacity($room, $from, $to, $guest->activeAllocation()?->id);
            $occupants = $this->occupancy->occupants($room->id, $from, $to, $guest->activeAllocation()?->id);
            $shareOk = $occupants === [];
            if (! $shareOk && $guest->sharing_preference !== RoomSharingPreference::NoSharing) {
                $shareOk = true;
            }
            $out[] = [
                'room_id' => $room->id,
                'room_number' => $room->room_number,
                'floor' => $room->floor,
                'room_type' => $room->room_type,
                'bed_capacity' => $room->bed_capacity,
                'extra_bed_capacity' => $room->extra_bed_capacity,
                'remaining_capacity' => $remaining,
                'quota_remaining' => $quotaLeft,
                'occupied' => $occupants !== [],
                'suggested' => $remaining >= min($needed, $room->totalCapacity()) && $shareOk,
            ];
        }

        usort($out, function (array $a, array $b) use ($needed): int {
            $aScore = ((int) $a['suggested']) * 10 + (int) ($a['remaining_capacity'] >= $needed);
            $bScore = ((int) $b['suggested']) * 10 + (int) ($b['remaining_capacity'] >= $needed);

            return $bScore <=> $aScore;
        });

        return $out;
    }

    /**
     * @param  list<array<string, mixed>>  $rooms
     * @return list<array{room_id:int, hotel_id:int, persons:int, extra_beds:int, male_count:int, female_count:int, room: RoomHotelRoom}>
     */
    private function normalizeRooms(array $rooms, RoomEventGuest $guest): array
    {
        $normalized = [];
        $seen = [];
        foreach ($rooms as $row) {
            $roomId = (int) ($row['room_id'] ?? 0);
            if ($roomId < 1 || isset($seen[$roomId])) {
                throw new RoomAllocationException('Each room may only be added once on this allocation.');
            }
            $seen[$roomId] = true;
            $room = RoomHotelRoom::query()->lockForUpdate()->find($roomId);
            if ($room === null || ! $room->is_active) {
                throw new RoomAllocationException('One of the selected rooms is missing or inactive.');
            }
            $persons = max(0, (int) ($row['persons'] ?? $row['persons_assigned'] ?? 0));
            if ($persons < 1) {
                throw new RoomAllocationException('Enter the number of persons assigned to room '.$room->room_number.'.');
            }
            $male = (int) ($row['male_count'] ?? 0);
            $female = (int) ($row['female_count'] ?? 0);
            if ($male + $female === 0) {
                [$male, $female] = $this->splitGender($guest, $persons);
            }
            if ($male + $female !== $persons) {
                throw new RoomAllocationException('Male and female counts for room '.$room->room_number.' must add up to the persons assigned.');
            }
            $extra = (int) ($row['extra_beds'] ?? 0);
            $overflow = max(0, $persons - (int) $room->bed_capacity);
            if ($extra < $overflow) {
                $extra = $overflow;
            }
            if ($extra > (int) $room->extra_bed_capacity) {
                throw new RoomAllocationException('Room '.$room->room_number.' does not allow that many extra beds.');
            }
            if ($persons > $room->totalCapacity()) {
                throw new RoomAllocationException('Room '.$room->room_number.' capacity is '.$room->totalCapacity().' including extra beds.');
            }
            $normalized[] = [
                'room_id' => $room->id,
                'hotel_id' => (int) $room->hotel_id,
                'persons' => $persons,
                'extra_beds' => $extra,
                'male_count' => $male,
                'female_count' => $female,
                'room' => $room,
            ];
        }

        return $normalized;
    }

    /**
     * @param  list<array{room_id:int, hotel_id:int, persons:int, extra_beds:int, male_count:int, female_count:int, room: RoomHotelRoom}>  $rooms
     */
    private function assertGuestCapacity(RoomEventGuest $guest, array $rooms): void
    {
        $assigned = collect($rooms)->sum('persons');
        if ($assigned > (int) $guest->total_persons) {
            throw new RoomAllocationException('Assigned persons ('.$assigned.') exceed the guest/group total of '.$guest->total_persons.'.');
        }
    }

    /**
     * @param  list<array{room_id:int, hotel_id:int, persons:int, extra_beds:int, male_count:int, female_count:int, room: RoomHotelRoom}>  $rooms
     */
    private function assertRoomsAndQuota(
        RoomEvent $event,
        array $rooms,
        ?string $from,
        ?string $to,
        ?int $ignoreAllocationId,
        RoomEventGuest $guest,
        bool $sharingConfirmed,
        bool $managerApproved,
        User $actor,
    ): void {
        $newRoomIdsByHotel = [];
        foreach ($rooms as $line) {
            $assignment = RoomEventHotel::query()
                ->where('event_id', $event->id)
                ->where('hotel_id', $line['hotel_id'])
                ->lockForUpdate()
                ->first();
            if ($assignment === null) {
                throw new RoomAllocationException('Hotel is not attached to this event. Record the event room quota first.');
            }

            $occupants = $this->occupancy->occupants($line['room_id'], $from, $to, $ignoreAllocationId);
            $used = collect($occupants)->sum('persons');
            if ($used + $line['persons'] > $line['room']->totalCapacity()) {
                throw new RoomAllocationException('Room '.$line['room']->room_number.' does not have enough remaining capacity for the selected dates.');
            }

            $this->sharing->assertCompatible(
                $guest,
                $line['male_count'],
                $line['female_count'],
                $occupants,
                $sharingConfirmed,
                $managerApproved,
                $actor,
                $this->access,
            );

            $newRoomIdsByHotel[$line['hotel_id']][$line['room_id']] = true;
        }

        foreach ($newRoomIdsByHotel as $hotelId => $roomIds) {
            $assignment = RoomEventHotel::query()
                ->where('event_id', $event->id)
                ->where('hotel_id', $hotelId)
                ->first();
            $already = $this->occupancy->allocatedRoomCountForEventHotel($event->id, $hotelId, $ignoreAllocationId);
            $existingIds = RoomAllocationRoom::query()
                ->where('hotel_id', $hotelId)
                ->whereHas('allocation', function ($query) use ($event, $ignoreAllocationId): void {
                    $query->where('event_id', $event->id)
                        ->where('status', RoomAllocationRecordStatus::Active->value)
                        ->when($ignoreAllocationId, fn ($q) => $q->where('id', '!=', $ignoreAllocationId));
                })
                ->pluck('room_id')
                ->all();
            $newCount = 0;
            foreach (array_keys($roomIds) as $roomId) {
                if (! in_array($roomId, $existingIds, true)) {
                    $newCount++;
                }
            }
            if ($already + $newCount > (int) $assignment->rooms_reserved) {
                throw new RoomAllocationException(
                    'Event room quota for this hotel is '.$assignment->rooms_reserved.'. '.$already.' room(s) are already allocated.'
                );
            }
        }
    }

    private function revalidateAfterWrite(
        RoomAllocation $allocation,
        RoomEventGuest $guest,
        User $actor,
        bool $sharingConfirmed,
        bool $managerApproved,
    ): void {
        foreach ($allocation->rooms as $line) {
            $room = $line->room;
            if ($room === null) {
                throw new RoomAllocationException('A room on this allocation is no longer available.');
            }
            $occupants = $this->occupancy->occupants(
                (int) $line->room_id,
                $allocation->stay_from?->toDateString(),
                $allocation->stay_to?->toDateString(),
                $allocation->id,
            );
            $used = collect($occupants)->sum('persons') + (int) $line->persons_assigned;
            if ($used > $room->totalCapacity()) {
                throw new RoomAllocationException('Room '.$room->room_number.' was taken concurrently. Refresh and try again.');
            }
            $this->sharing->assertCompatible(
                $guest,
                (int) $line->male_count,
                (int) $line->female_count,
                $occupants,
                $sharingConfirmed,
                $managerApproved,
                $actor,
                $this->access,
            );
        }
    }

    /**
     * @param  list<array{room_id:int, hotel_id:int, persons:int, extra_beds:int, male_count:int, female_count:int, room: RoomHotelRoom}>  $rooms
     */
    private function anyRoomNeedsApproval(array $rooms, ?string $from, ?string $to, ?int $ignoreAllocationId, RoomEventGuest $guest): bool
    {
        if ($guest->sharing_preference === RoomSharingPreference::ManagerApproval) {
            return true;
        }
        foreach ($rooms as $line) {
            foreach ($this->occupancy->occupants($line['room_id'], $from, $to, $ignoreAllocationId) as $occupant) {
                if ($occupant['sharing'] === RoomSharingPreference::ManagerApproval) {
                    return true;
                }
            }
        }

        return false;
    }

    public function refreshGuestStatus(RoomEventGuest $guest): void
    {
        $allocated = (int) RoomAllocationRoom::query()
            ->whereHas('allocation', function ($query) use ($guest): void {
                $query->where('guest_id', $guest->id)
                    ->where('status', RoomAllocationRecordStatus::Active->value);
            })
            ->sum('persons_assigned');

        $total = (int) $guest->total_persons;
        $status = RoomGuestAllocationStatus::NotAllocated;
        if ($allocated <= 0) {
            $status = RoomGuestAllocationStatus::NotAllocated;
        } elseif ($allocated >= $total) {
            $status = RoomGuestAllocationStatus::FullyAllocated;
        } else {
            $status = RoomGuestAllocationStatus::PartiallyAllocated;
        }

        $guest->allocation_status = $status;
        $guest->save();
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(RoomAllocation $allocation): array
    {
        $allocation->loadMissing('rooms');

        return [
            'id' => $allocation->id,
            'reference' => $allocation->allocation_reference,
            'stay_from' => $allocation->stay_from?->toDateString(),
            'stay_to' => $allocation->stay_to?->toDateString(),
            'rooms' => $allocation->rooms->map(fn (RoomAllocationRoom $line): array => [
                'room_id' => $line->room_id,
                'hotel_id' => $line->hotel_id,
                'persons' => $line->persons_assigned,
                'extra_beds' => $line->extra_beds,
            ])->all(),
        ];
    }

    /**
     * @return array{0:int,1:int}
     */
    private function splitGender(RoomEventGuest $guest, int $persons): array
    {
        $male = min($persons, (int) $guest->male_count);
        $female = min($persons - $male, (int) $guest->female_count);
        if ($male + $female < $persons) {
            $rest = $persons - $male - $female;
            if ((int) $guest->male_count >= (int) $guest->female_count) {
                $male += $rest;
            } else {
                $female += $rest;
            }
        }

        return [$male, $female];
    }

    private function dateOrNull(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        return (string) $value;
    }

    private function assertStayOrder(?string $from, ?string $to): void
    {
        if ($from && $to && $from > $to) {
            throw new RoomAllocationException('Departure date must be on or after the arrival date.');
        }
    }
}
