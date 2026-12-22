<?php

namespace App\Policies;

use App\Models\RoomEventGuest;
use App\Models\User;
use App\Policies\Concerns\AllowsRoomAllocationModule;
use App\Support\RoomAllocation\RoomAllocationAccess;

class RoomEventGuestPolicy
{
    use AllowsRoomAllocationModule;

    public function viewAny(User $user): bool
    {
        return $this->moduleAllows($user, 'view');
    }

    public function view(User $user, RoomEventGuest $roomEventGuest): bool
    {
        return $this->moduleAllows($user, 'view')
            && $roomEventGuest->event !== null
            && app(RoomAllocationAccess::class)->canAccessEvent($user, $roomEventGuest->event);
    }

    public function create(User $user): bool
    {
        return $this->moduleAllows($user, 'create')
            && app(RoomAllocationAccess::class)->canManageEvents($user);
    }

    public function update(User $user, RoomEventGuest $roomEventGuest): bool
    {
        if (! $this->moduleAllows($user, 'update') || $roomEventGuest->event === null) {
            return false;
        }

        $access = app(RoomAllocationAccess::class);

        if ($access->canAllocate($user, $roomEventGuest->event)) {
            return true;
        }

        return $access->isReception($user)
            && $access->canAccessEvent($user, $roomEventGuest->event);
    }

    public function delete(User $user, RoomEventGuest $roomEventGuest): bool
    {
        return $this->moduleAllows($user, 'delete')
            && $roomEventGuest->event !== null
            && app(RoomAllocationAccess::class)->canManageEvent($user, $roomEventGuest->event);
    }
}
