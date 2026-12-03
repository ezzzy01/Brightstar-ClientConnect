<?php

namespace App\Policies;

use App\Models\Interaction;
use App\Models\User;

class InteractionPolicy
{
    public function before(User $user): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    /**
     * Only the person who wrote a note may change it. Without this check, anyone could
     * change the id in /interactions/42/edit and edit someone else's note (an IDOR bug).
     */
    public function update(User $user, Interaction $interaction): bool
    {
        return $interaction->user_id === $user->id;
    }

    /** Ticking a follow-up as done follows the same rule as editing the note. */
    public function completeFollowUp(User $user, Interaction $interaction): bool
    {
        return $interaction->user_id === $user->id;
    }

    public function delete(User $user, Interaction $interaction): bool
    {
        return $interaction->user_id === $user->id;
    }
}
