<?php

namespace App\Reports;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class TicketReport extends Report
{
    public function title(): string
    {
        return 'Ticket report';
    }

    public function slug(): string
    {
        return 'tickets';
    }

    public function query(): Builder
    {
        // Reuses Ticket::scopeFilter() from Stage 4 for status, priority, assignee and search.
        return $this->applyDateRange(Ticket::query(), 'tickets.created_at')
            ->filter($this->filters)
            ->with(['customer', 'assignee'])
            ->orderBy('created_at');
    }

    public function headings(): array
    {
        return ['#', 'Created', 'Customer', 'Customer phone', 'Title', 'Status', 'Priority', 'Assigned to', 'Resolved', 'Days to resolve'];
    }

    /** @param  Ticket  $ticket */
    public function row(Model $ticket): array
    {
        return [
            $ticket->id,
            $ticket->created_at->format('Y-m-d H:i'),
            $ticket->customer->name,
            $ticket->customer->phone,
            $ticket->title,
            $ticket->status->label(),
            $ticket->priority->label(),
            $ticket->assignee?->name ?? 'Unassigned',
            $ticket->resolved_at?->format('Y-m-d H:i'),
            $ticket->resolved_at ? round($ticket->created_at->diffInHours($ticket->resolved_at) / 24, 1) : null,
        ];
    }

    public function summary(): array
    {
        // One GROUP BY query for the status counts.
        $byStatus = $this->query()->reorder()->setEagerLoads([])
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $avgDays = $this->query()->reorder()->setEagerLoads([])->whereNotNull('resolved_at')->get(['created_at', 'resolved_at'])
            ->avg(fn ($t) => $t->created_at->diffInHours($t->resolved_at) / 24);

        return [
            'Tickets' => $byStatus->sum(),
            'Active' => ($byStatus[TicketStatus::Open->value] ?? 0) + ($byStatus[TicketStatus::InProgress->value] ?? 0),
            'Resolved / closed' => ($byStatus[TicketStatus::Resolved->value] ?? 0) + ($byStatus[TicketStatus::Closed->value] ?? 0),
            'Avg. days to resolve' => $avgDays === null ? '—' : number_format($avgDays, 1),
        ];
    }

    protected function extraFilterLabels(): array
    {
        $f = $this->filters;

        return array_values(array_filter([
            match ($f['status'] ?? null) {
                null, '', 'all' => null,
                'active' => 'Status: active',
                default => 'Status: '.TicketStatus::from($f['status'])->label(),
            },
            ! empty($f['priority']) ? 'Priority: '.TicketPriority::from($f['priority'])->label() : null,
            match ($f['assigned'] ?? null) {
                null, '' => null,
                'unassigned' => 'Unassigned only',
                default => 'Assigned to '.(User::find($f['assigned'])?->name ?? '?'),
            },
            ! empty($f['q']) ? "Search: \"{$f['q']}\"" : null,
        ]));
    }
}
