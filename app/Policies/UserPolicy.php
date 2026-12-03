<?php

namespace App\Policies;

use App\Models\User;

/**
 * Staff account management. No before() here on purpose: even an admin must not
 * demote, block or delete their own account (that could lock everyone out).
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, User $target): bool
    {
        return $user->isAdmin() && $user->isNot($target);
    }

    public function delete(User $user, User $target): bool
    {
        return $user->isAdmin() && $user->isNot($target);
    }
}
