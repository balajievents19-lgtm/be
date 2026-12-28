<?php

namespace App\Policies;

use App\Models\StaffMember;
use App\Models\User;
use App\Policies\Concerns\ChecksModulePermission;

class StaffMemberPolicy
{
    use ChecksModulePermission;

    protected static string $module = 'staff';

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'view');
    }

    public function view(User $user, StaffMember $staff): bool
    {
        return $this->allows($user, 'view');
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'create');
    }

    public function update(User $user, StaffMember $staff): bool
    {
        return $this->allows($user, 'update');
    }

    public function delete(User $user, StaffMember $staff): bool
    {
        return $this->allows($user, 'delete');
    }
}
