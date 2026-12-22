<?php

namespace App\Support\RoomAllocation;

use App\Models\RoomAllocationAudit;
use App\Models\RoomEventGuest;
use App\Models\User;

final class RoomStayService
{
    public function __construct(private readonly RoomAllocationAccess $access) {}

    public function checkIn(RoomEventGuest $guest, User $actor): RoomEventGuest
    {
        $this->assertCanOperate($guest, $actor);

        if ($guest->activeAllocation() === null) {
            throw new RoomAllocationException('Allocate a room before check-in.');
        }

        $guest->checked_in_at = now();
        $guest->checked_out_at = null;
        $guest->updated_by = $actor->id;
        $guest->save();

        $this->audit($guest, $actor, 'check_in');

        return $guest->fresh();
    }

    public function checkOut(RoomEventGuest $guest, User $actor): RoomEventGuest
    {
        $this->assertCanOperate($guest, $actor);

        if ($guest->checked_in_at === null) {
            throw new RoomAllocationException('Check the guest in before check-out.');
        }

        $guest->checked_out_at = now();
        $guest->updated_by = $actor->id;
        $guest->save();

        $this->audit($guest, $actor, 'check_out');

        return $guest->fresh();
    }

    private function assertCanOperate(RoomEventGuest $guest, User $actor): void
    {
        if ($guest->event === null || ! $this->access->canAllocate($actor, $guest->event)) {
            throw new RoomAllocationException('You are not allowed to update stay status for this guest.');
        }
    }

    private function audit(RoomEventGuest $guest, User $actor, string $action): void
    {
        RoomAllocationAudit::query()->create([
            'event_id' => $guest->event_id,
            'guest_id' => $guest->id,
            'allocation_id' => $guest->activeAllocation()?->id,
            'user_id' => $actor->id,
            'action' => $action,
            'payload' => [
                'checked_in_at' => optional($guest->checked_in_at)?->toIso8601String(),
                'checked_out_at' => optional($guest->checked_out_at)?->toIso8601String(),
            ],
        ]);
    }
}
