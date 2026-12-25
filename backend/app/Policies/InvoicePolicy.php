<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;
use App\Policies\Concerns\ChecksModulePermission;

class InvoicePolicy
{
    use ChecksModulePermission;

    protected static string $module = 'billing';

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'view');
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return $this->allows($user, 'view');
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'create');
    }

    public function update(User $user, Invoice $invoice): bool
    {
        return $this->allows($user, 'update');
    }

    public function delete(User $user, Invoice $invoice): bool
    {
        return false;
    }

    public function recordPayment(User $user, Invoice $invoice): bool
    {
        return $this->allows($user, 'update') && ! $invoice->isCancelled();
    }

    public function clearCheque(User $user, Invoice $invoice): bool
    {
        return $this->allows($user, 'update') && ! $invoice->isCancelled();
    }

    public function reversePayment(User $user, Invoice $invoice): bool
    {
        return $this->allows($user, 'update') && ! $invoice->isCancelled();
    }

    public function cancel(User $user, Invoice $invoice): bool
    {
        return $this->allows($user, 'delete') && ! $invoice->isCancelled();
    }
}
