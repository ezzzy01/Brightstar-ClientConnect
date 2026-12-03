<?php

namespace App\Reports;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One report = filters + a query + columns. The page preview, the CSV file and
 * the PDF all read from the same object, so they always show the same data.
 */
abstract class Report
{
    /** @param  array<string, mixed>  $filters  already validated by ReportRequest */
    public function __construct(protected array $filters) {}

    abstract public function title(): string;

    /** Short name used in file names, e.g. "tickets". */
    abstract public function slug(): string;

    abstract public function query(): Builder;

    /** @return list<string> column headings */
    abstract public function headings(): array;

    /** @return list<string|int|null> one row, same order as headings() */
    abstract public function row(Model $model): array;

    /** @return array<string, string|int> totals shown above the table */
    abstract public function summary(): array;

    /** Human-readable list of the filters in use, for the PDF header. */
    public function describeFilters(): string
    {
        $parts = [];
        if (! empty($this->filters['from']) || ! empty($this->filters['to'])) {
            $parts[] = 'Created '.($this->filters['from'] ?? 'any time').' to '.($this->filters['to'] ?? 'today');
        }
        foreach ($this->extraFilterLabels() as $label) {
            $parts[] = $label;
        }

        return $parts ? implode(' · ', $parts) : 'No filters (all records)';
    }

    /** @return list<string> */
    protected function extraFilterLabels(): array
    {
        return [];
    }

    /**
     * Shared date-range filter on created_at, inclusive of both days: from 00:00 on the first day
     * up to (not including) 00:00 the day after the last. A plain range, not whereDate(), so MySQL
     * can use an index on the column (whereDate wraps it in DATE(), which an index can't help).
     */
    protected function applyDateRange(Builder $query, string $column): Builder
    {
        return $query
            ->when($this->filters['from'] ?? null, fn ($q, $from) => $q->where($column, '>=', Carbon::parse($from)->startOfDay()))
            ->when($this->filters['to'] ?? null, fn ($q, $to) => $q->where($column, '<', Carbon::parse($to)->addDay()->startOfDay()));
    }

    public function fileName(string $extension): string
    {
        return "clientconnect-{$this->slug()}-".now()->format('Y-m-d-His').".{$extension}";
    }
}
