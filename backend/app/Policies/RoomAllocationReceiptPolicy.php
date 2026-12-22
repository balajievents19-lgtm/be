<?php

namespace App\Policies;

use App\Models\RoomAllocationReceipt;
use App\Models\User;
use App\Policies\Concerns\AllowsRoomAllocationModule;
use App\Support\RoomAllocation\RoomAllocationAccess;

class RoomAllocationReceiptPolicy
{
    use AllowsRoomAllocationModule;

    public function viewAny(User $user): bool
    {
        return $this->moduleAllows($user, 'view');
    }

    public function view(User $user, RoomAllocationReceipt $roomAllocationReceipt): bool
    {
        $allocation = $roomAllocationReceipt->allocation;

        return $this->moduleAllows($user, 'view')
            && $allocation?->event !== null
            && app(RoomAllocationAccess::class)->canAccessEvent($user, $allocation->event);
    }
}
