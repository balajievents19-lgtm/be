<?php

namespace App\Policies\Concerns;

use App\Models\User;
use App\Support\RoomAllocation\RoomAllocationAccess;
use App\Support\Staff\StaffPanelAccess;

trait AllowsRoomAllocationModule
{
    protected function moduleAllows(User $user, string $action): bool
    {
        if (StaffPanelAccess::isRestrictedStaff($user)) {
            return false;
        }

        return app(RoomAllocationAccess::class)->can($user, $action);
    }
}
