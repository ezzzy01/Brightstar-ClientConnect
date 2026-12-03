<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    public function before(User $user): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    /** Anyone can report an issue for a customer. */
    public function create(User $user): bool
    {
        return true;
    }

    /** Changing status, priority or assignee is the support team's job. */
    public function update(User $user, Ticket $ticket): bool
    {
        return $user->hasRole(Role::Support);
    }

    public function delete(User $user, Ticket $ticket): bool
    {
        return false;
    }
}
