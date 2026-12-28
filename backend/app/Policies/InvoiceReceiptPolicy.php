<?php

namespace App\Policies;

use App\Models\InvoiceReceipt;
use App\Models\User;
use App\Policies\Concerns\ChecksModulePermission;

class InvoiceReceiptPolicy
{
    use ChecksModulePermission;

    protected static string $module = 'billing';

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'view');
    }

    public function view(User $user, InvoiceReceipt $receipt): bool
    {
        return $this->allows($user, 'view');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, InvoiceReceipt $receipt): bool
    {
        return false;
    }

    public function delete(User $user, InvoiceReceipt $receipt): bool
    {
        return false;
    }
}
