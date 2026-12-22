<?php

namespace App\Policies;

use App\Models\RoomHotel;
use App\Models\User;
use App\Policies\Concerns\AllowsRoomAllocationModule;
use App\Support\RoomAllocation\RoomAllocationAccess;

class RoomHotelPolicy
{
    use AllowsRoomAllocationModule;

    public function viewAny(User $user): bool
    {
        return $this->moduleAllows($user, 'view');
    }

    public function view(User $user, RoomHotel $roomHotel): bool
    {
        return $this->moduleAllows($user, 'view')
            && app(RoomAllocationAccess::class)->canViewHotel($user, $roomHotel);
    }

    public function create(User $user): bool
    {
        return $this->moduleAllows($user, 'create')
            && app(RoomAllocationAccess::class)->canManageInventory($user);
    }

    public function update(User $user, RoomHotel $roomHotel): bool
    {
        return $this->moduleAllows($user, 'update')
            && app(RoomAllocationAccess::class)->canManageInventory($user);
    }

    public function delete(User $user, RoomHotel $roomHotel): bool
    {
        return $this->moduleAllows($user, 'delete')
            && app(RoomAllocationAccess::class)->canManageInventory($user);
    }

    public function restore(User $user, RoomHotel $roomHotel): bool
    {
        return $this->delete($user, $roomHotel);
    }

    public function forceDelete(User $user, RoomHotel $roomHotel): bool
    {
        return false;
    }
}
