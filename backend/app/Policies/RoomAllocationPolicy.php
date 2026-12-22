<?php

namespace App\Policies;

use App\Models\RoomAllocation;
use App\Models\User;
use App\Policies\Concerns\AllowsRoomAllocationModule;
use App\Support\RoomAllocation\RoomAllocationAccess;

class RoomAllocationPolicy
{
    use AllowsRoomAllocationModule;

    public function viewAny(User $user): bool
    {
        return $this->moduleAllows($user, 'view');
    }

    public function view(User $user, RoomAllocation $roomAllocation): bool
    {
        return $this->moduleAllows($user, 'view')
            && $roomAllocation->event !== null
            && app(RoomAllocationAccess::class)->canAccessEvent($user, $roomAllocation->event);
    }

    public function create(User $user): bool
    {
        return $this->moduleAllows($user, 'create')
            && app(RoomAllocationAccess::class)->canManageEvents($user);
    }

    public function update(User $user, RoomAllocation $roomAllocation): bool
    {
        return $this->moduleAllows($user, 'update')
            && $roomAllocation->event !== null
            && app(RoomAllocationAccess::class)->canAllocate($user, $roomAllocation->event);
    }

    public function delete(User $user, RoomAllocation $roomAllocation): bool
    {
        return $this->moduleAllows($user, 'delete')
            && $roomAllocation->event !== null
            && app(RoomAllocationAccess::class)->canManageEvent($user, $roomAllocation->event);
    }
}
