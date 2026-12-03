<?php

namespace App\Reports;

use App\Enums\TicketStatus;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

class CustomerReport extends Report
{
    public function title(): string
    {
        return 'Customer report';
    }

    public function slug(): string
    {
        return 'customers';
    }

    public function query(): Builder
    {
        return $this->applyDateRange(Customer::query(), 'customers.created_at')
            ->search($this->filters['q'] ?? null, Gate::allows('view-sensitive-data')) // the report is admin-only too
            // Counts and the latest contact come from subqueries in the same SQL statement.
            ->withCount('interactions')
            ->withCount(['tickets as active_tickets_count' => fn ($q) => $q->whereIn('status', TicketStatus::active())])
            ->withMax('interactions', 'occurred_at')
            ->when(($this->filters['activity'] ?? null) === 'active_tickets', fn ($q) => $q->whereHas('tickets', fn ($t) => $t->active()))
            ->when(($this->filters['activity'] ?? null) === 'never_contacted', fn ($q) => $q->doesntHave('interactions'))
            ->orderBy('name');
    }

    public function headings(): array
    {
        return ['Name', 'Phone', 'Email', 'ID number', 'Address', 'Added', 'Interactions', 'Last contact', 'Active tickets'];
    }

    /** @param  Customer  $customer */
    public function row(Model $customer): array
    {
        return [
            $customer->name,
            $customer->phone,
            $customer->email,
            $customer->id_number,
            $customer->address ? preg_replace('/\s+/', ' ', $customer->address) : null,
            $customer->created_at->format('Y-m-d'),
            $customer->interactions_count,
            $customer->interactions_max_occurred_at ? Carbon::parse($customer->interactions_max_occurred_at)->format('Y-m-d') : 'Never',
            $customer->active_tickets_count,
        ];
    }

    public function summary(): array
    {
        $base = $this->query()->reorder();

        return [
            'Customers' => (clone $base)->count(),
            'With active tickets' => (clone $base)->whereHas('tickets', fn ($t) => $t->active())->count(),
            'Never contacted' => (clone $base)->doesntHave('interactions')->count(),
        ];
    }

    protected function extraFilterLabels(): array
    {
        return array_values(array_filter([
            ! empty($this->filters['q']) ? "Search: \"{$this->filters['q']}\"" : null,
            match ($this->filters['activity'] ?? null) {
                'active_tickets' => 'Only customers with active tickets',
                'never_contacted' => 'Only customers never contacted',
                default => null,
            },
        ]));
    }
}
