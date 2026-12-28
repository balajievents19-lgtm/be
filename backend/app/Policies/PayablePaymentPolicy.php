<?php

namespace App\Policies;

use App\Models\PayablePayment;
use App\Models\User;
use App\Policies\Concerns\ChecksModulePermission;

class PayablePaymentPolicy
{
    use ChecksModulePermission;

    protected static string $module = 'billing';

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'view');
    }

    public function view(User $user, PayablePayment $payment): bool
    {
        return $this->allows($user, 'view');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, PayablePayment $payment): bool
    {
        return false;
    }

    public function delete(User $user, PayablePayment $payment): bool
    {
        return false;
    }
}
