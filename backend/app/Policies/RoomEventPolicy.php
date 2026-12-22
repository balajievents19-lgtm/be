<?php

namespace App\Policies;

use App\Models\RoomEvent;
use App\Models\User;
use App\Policies\Concerns\AllowsRoomAllocationModule;
use App\Support\RoomAllocation\RoomAllocationAccess;

class RoomEventPolicy
{
    use AllowsRoomAllocationModule;

    public function viewAny(User $user): bool
    {
        return $this->moduleAllows($user, 'view');
    }

    public function view(User $user, RoomEvent $roomEvent): bool
    {
        return $this->moduleAllows($user, 'view')
            && app(RoomAllocationAccess::class)->canAccessEvent($user, $roomEvent);
    }

    public function create(User $user): bool
    {
        return $this->moduleAllows($user, 'create')
            && app(RoomAllocationAccess::class)->canManageEvents($user);
    }

    public function update(User $user, RoomEvent $roomEvent): bool
    {
        return $this->moduleAllows($user, 'update')
            && app(RoomAllocationAccess::class)->canManageEvent($user, $roomEvent);
    }

    public function delete(User $user, RoomEvent $roomEvent): bool
    {
        return $this->moduleAllows($user, 'delete')
            && app(RoomAllocationAccess::class)->canManageEvent($user, $roomEvent);
    }

    public function restore(User $user, RoomEvent $roomEvent): bool
    {
        return $this->delete($user, $roomEvent);
    }

    public function forceDelete(User $user, RoomEvent $roomEvent): bool
    {
        return false;
    }

    public function allocate(User $user, RoomEvent $roomEvent): bool
    {
        return $this->moduleAllows($user, 'update')
            && app(RoomAllocationAccess::class)->canAllocate($user, $roomEvent);
    }

    public function reception(User $user, RoomEvent $roomEvent): bool
    {
        return $this->moduleAllows($user, 'view')
            && app(RoomAllocationAccess::class)->canAccessEvent($user, $roomEvent);
    }

    public function export(User $user, RoomEvent $roomEvent): bool
    {
        return $this->view($user, $roomEvent);
    }
}
