<?php

namespace App\Policies;

use App\Models\StaffAttendance;
use App\Models\User;
use App\Policies\Concerns\ChecksModulePermission;

class StaffAttendancePolicy
{
    use ChecksModulePermission;

    protected static string $module = 'staff';

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'view');
    }

    public function view(User $user, StaffAttendance $attendance): bool
    {
        return $this->allows($user, 'view');
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'create') || $this->allows($user, 'update');
    }

    public function update(User $user, StaffAttendance $attendance): bool
    {
        return $this->allows($user, 'update');
    }

    public function delete(User $user, StaffAttendance $attendance): bool
    {
        return $this->allows($user, 'delete');
    }
}
