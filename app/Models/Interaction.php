<?php

namespace App\Models;

use App\Enums\InteractionType;
use Database\Factories\InteractionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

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
        return $query->pendingFollowUp()->dueBefore(today()->addDay());
    }

    /** Pending follow-ups whose date has passed (due yesterday or earlier). */
    public function scopeOverdue(Builder $query): Builder
    {
        return $query->pendingFollowUp()->dueBefore(today());
    }

    /**
     * follow_up_on before a day, as a plain range on the column. Not whereDate(): that writes
     * DATE(follow_up_on) in the SQL, and MySQL can't use an index on a column wrapped in a function
     * (the query isn't "sargable"). The same range also works on the SQLite test database.
     */
    public function scopeDueBefore(Builder $query, Carbon $day): Builder
    {
        return $query->where('follow_up_on', '<', $day->toDateString());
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
