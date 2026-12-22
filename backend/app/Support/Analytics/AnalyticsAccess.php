<?php

namespace App\Support\Analytics;

use App\Models\User;
use App\Support\Staff\StaffPanelAccess;

final class AnalyticsAccess
{
    public static function canView(?User $user): bool
    {
        if ($user === null || StaffPanelAccess::isRestrictedStaff($user)) {
            return false;
        }

        return $user->can('analytics.view');
    }
}
