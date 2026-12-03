<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

/**
 * Who may do what with customers. Laravel finds this class by its name
 * (Customer -> CustomerPolicy). A false answer becomes a 403 Forbidden.
 */
class CustomerPolicy
{
    /** Runs first: admins may do everything. Returning null means "ask the method below". */
    public function before(User $user): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Customer $customer): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Customer $customer): bool
    {
        return true;
    }

    /** Deleting also deletes all interactions and tickets, so only admins. */
    public function delete(User $user, Customer $customer): bool
    {
        return false;
    }
}
