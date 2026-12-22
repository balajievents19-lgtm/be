<?php

namespace App\Policies;

use App\Models\RoomHotelRoom;
use App\Models\User;
use App\Policies\Concerns\AllowsRoomAllocationModule;
use App\Support\RoomAllocation\RoomAllocationAccess;

class RoomHotelRoomPolicy
{
    use AllowsRoomAllocationModule;

    public function viewAny(User $user): bool
    {
        return $this->moduleAllows($user, 'view');
    }

    public function view(User $user, RoomHotelRoom $roomHotelRoom): bool
    {
        return $this->moduleAllows($user, 'view')
            && $roomHotelRoom->hotel !== null
            && app(RoomAllocationAccess::class)->canViewHotel($user, $roomHotelRoom->hotel);
    }

    public function create(User $user): bool
    {
        return $this->moduleAllows($user, 'create')
            && app(RoomAllocationAccess::class)->canManageInventory($user);
    }

    public function update(User $user, RoomHotelRoom $roomHotelRoom): bool
    {
        return $this->moduleAllows($user, 'update')
            && app(RoomAllocationAccess::class)->canManageInventory($user);
    }

    public function delete(User $user, RoomHotelRoom $roomHotelRoom): bool
    {
        return $this->moduleAllows($user, 'delete')
            && app(RoomAllocationAccess::class)->canManageInventory($user);
    }
}
