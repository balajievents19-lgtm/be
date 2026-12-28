<?php

namespace App\Policies;

use App\Models\PayableBill;
use App\Models\User;
use App\Policies\Concerns\ChecksModulePermission;

class PayableBillPolicy
{
    use ChecksModulePermission;

    protected static string $module = 'billing';

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'view');
    }

    public function view(User $user, PayableBill $bill): bool
    {
        return $this->allows($user, 'view');
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'create');
    }

    public function update(User $user, PayableBill $bill): bool
    {
        return $this->allows($user, 'update');
    }

    public function delete(User $user, PayableBill $bill): bool
    {
        return false;
    }

    public function recordPayment(User $user, PayableBill $bill): bool
    {
        return $this->allows($user, 'update') && (string) $bill->balance !== '0.00';
    }
}
