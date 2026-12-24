<?php

namespace App\Support\RoomAllocation;

use App\Enums\RoomGuestAllocationStatus;
use App\Models\RoomEvent;
use App\Models\RoomEventGuest;
use App\Models\User;
use Illuminate\Validation\ValidationException;

final class RoomAutoAllocationService
{
    public function __construct(
        private readonly RoomAllocationService $allocations,
        private readonly RoomAllocationAccess $access,
    ) {}

    /**
     * @return array{allocated:int, skipped:int, errors:list<string>}
     */
    public function allocateEvent(RoomEvent $event, User $actor): array
    {
        if (! $this->access->canAllocate($actor, $event)) {
            throw new RoomAllocationException('You are not allowed to allocate rooms for this event.');
        }

        $allocated = 0;
        $skipped = 0;
        $errors = [];

        $guests = $event->guests()
            ->where('allocation_status', '!=', RoomGuestAllocationStatus::FullyAllocated->value)
            ->orderBy('family_group_name')
            ->orderBy('name')
            ->get();

        $hotelIds = $event->hotelAssignments()->pluck('hotel_id')->all();

        foreach ($guests as $guest) {
            $needed = $guest->unallocatedPersons() ?: (int) $guest->total_persons;
            $placed = false;

            foreach ($hotelIds as $hotelId) {
                $from = optional($guest->arrival_date)?->toDateString() ?? optional($event->arrival_date)?->toDateString();
                $to = optional($guest->departure_date)?->toDateString() ?? optional($event->departure_date)?->toDateString();
                $suggestions = $this->allocations->suggestions($guest, (int) $hotelId, $from, $to);

                $suggestions = $this->preferFamilyRooms($guest, $suggestions, $from, $to);

                foreach ($suggestions as $suggestion) {
                    $remaining = (int) ($suggestion['remaining_capacity'] ?? 0);
                    if ($remaining < 1) {
                        continue;
                    }
                    if (($suggestion['occupied'] ?? false) && $guest->sharing_preference?->value === 'no_sharing') {
                        continue;
                    }

                    $persons = min($needed, $remaining);
                    try {
                        $this->allocations->allocate($guest, [
                            'stay_from' => $from,
                            'stay_to' => $to,
                            'sharing_confirmed' => true,
                            'rooms' => [[
                                'room_id' => (int) $suggestion['room_id'],
                                'persons' => $persons,
                                'male_count' => min((int) $guest->male_count, $persons),
                                'female_count' => max(0, $persons - min((int) $guest->male_count, $persons)),
                            ]],
                        ], $actor);
                        $allocated++;
                        $placed = true;
                        break 2;
                    } catch (ValidationException $exception) {
                        $errors[] = $guest->name.': '.(collect($exception->errors())->flatten()->first() ?: $exception->getMessage());
                    } catch (RoomAllocationException $exception) {
                        $errors[] = $guest->name.': '.$exception->getMessage();
                    }
                }
            }

            if (! $placed) {
                $skipped++;
            }
        }

        return compact('allocated', 'skipped', 'errors');
    }

    public function allocateGuest(RoomEventGuest $guest, User $actor): bool
    {
        $result = $this->allocateEvent($guest->event, $actor);

        return $result['allocated'] > 0;
    }

    /**
     * @param  list<array<string, mixed>>  $suggestions
     * @return list<array<string, mixed>>
     */
    private function preferFamilyRooms(RoomEventGuest $guest, array $suggestions, ?string $from, ?string $to): array
    {
        $family = $guest->familyKey();
        if ($family === null) {
            return $suggestions;
        }

        $occupancy = app(RoomOccupancyService::class);
        usort($suggestions, function (array $left, array $right) use ($occupancy, $family, $from, $to): int {
            $leftFamily = $this->roomHasFamily((int) $left['room_id'], $family, $from, $to, $occupancy) ? 1 : 0;
            $rightFamily = $this->roomHasFamily((int) $right['room_id'], $family, $from, $to, $occupancy) ? 1 : 0;

            return $rightFamily <=> $leftFamily;
        });

        return $suggestions;
    }

    private function roomHasFamily(int $roomId, string $family, ?string $from, ?string $to, RoomOccupancyService $occupancy): bool
    {
        foreach ($occupancy->occupants($roomId, $from, $to) as $occupant) {
            if ($occupant['guest']->familyKey() === $family) {
                return true;
            }
        }

        return false;
    }
}
