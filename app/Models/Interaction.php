<?php

namespace App\Models;

use App\Enums\InteractionType;
use Database\Factories\InteractionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// customer_id and user_id are not fillable: the controller sets them from the
// URL and the logged-in user, so a form can't attach a note to someone else.
#[Fillable(['type', 'occurred_at', 'notes', 'follow_up_on'])]
class Interaction extends Model
{
    /** @use HasFactory<InteractionFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'type' => InteractionType::class,
            'occurred_at' => 'datetime',
            'follow_up_on' => 'date',
            'follow_up_done_at' => 'datetime',
        ];
    }

    /** interactions.customer_id -> customers.id (many interactions belong to one customer) */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** The staff member who logged it. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Follow-ups that are not done yet (any date). */
    public function scopePendingFollowUp(Builder $query): Builder
    {
        return $query->whereNotNull('follow_up_on')->whereNull('follow_up_done_at');
    }

    /** Pending follow-ups due today or earlier. */
    public function scopeFollowUpDue(Builder $query): Builder
    {
        return $query->pendingFollowUp()->whereDate('follow_up_on', '<=', today());
    }

    public function hasPendingFollowUp(): bool
    {
        return $this->follow_up_on !== null && $this->follow_up_done_at === null;
    }

    public function isOverdue(): bool
    {
        return $this->hasPendingFollowUp() && $this->follow_up_on->lt(today());
    }
}
