<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Vendor;
use App\Policies\Concerns\ChecksModulePermission;

class VendorPolicy
{
    use ChecksModulePermission;

    protected static string $module = 'billing';

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'view');
    }

    public function view(User $user, Vendor $vendor): bool
    {
        return $this->allows($user, 'view');
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'create');
    }

    public function update(User $user, Vendor $vendor): bool
    {
        return $this->allows($user, 'update');
    }

    public function delete(User $user, Vendor $vendor): bool
    {
        return $this->allows($user, 'delete') && ! $vendor->payableBills()->exists();
    }
}
