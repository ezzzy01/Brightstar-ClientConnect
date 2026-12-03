<?php

namespace App\Models;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['customer_id', 'title', 'description', 'status', 'priority', 'assigned_to'])]
class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory;

    /** Defaults for a new ticket object (same as the database defaults). */
    protected $attributes = [
        'status' => 'open',
        'priority' => 'medium',
    ];

    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'priority' => TicketPriority::class,
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * Model event: runs every time a ticket is about to be saved, from any controller.
     * Keeps resolved_at in step with the status in one place.
     */
    protected static function booted(): void
    {
        static::saving(function (Ticket $ticket) {
            if ($ticket->isDirty('status')) {
                $ticket->resolved_at = $ticket->status->isActive() ? null : ($ticket->resolved_at ?? now());
            }
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Open or in progress. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', TicketStatus::active());
    }

    /**
     * All list filters in one place. Each filter is only applied when it has a value:
     *   status=open|in_progress|resolved|closed|active   priority=low|medium|high
     *   assigned=<user id>|unassigned   q=<title or customer name>
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['status'] ?? null, fn ($q, $status) => $status === 'active'
                ? $q->active()
                : $q->where('status', $status))
            ->when($filters['priority'] ?? null, fn ($q, $priority) => $q->where('priority', $priority))
            ->when($filters['assigned'] ?? null, fn ($q, $assigned) => $assigned === 'unassigned'
                ? $q->whereNull('assigned_to')
                : $q->where('assigned_to', $assigned))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(function ($q) use ($term) {
                // whereHas = WHERE EXISTS (SELECT * FROM customers WHERE customers.id = tickets.customer_id AND name LIKE ?)
                $q->where('title', 'like', "%{$term}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$term}%"));
            }));
    }
}
