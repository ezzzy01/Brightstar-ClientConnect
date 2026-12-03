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

    /**
     * Changing status, priority or assignee is the support team's job.
     * $ticket is optional so we can also ask "may this user manage tickets at all?"
     * (used when creating: Staff can't choose status or assignee).
     */
    public function update(User $user, ?Ticket $ticket = null): bool
    {
        return $user->hasRole(Role::Support);
    }

    public function delete(User $user, Ticket $ticket): bool
    {
        return false;
    }
}
