<?php

namespace App\Exports;

use App\Reports\Report;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * Laravel Excel export for any Report. FromQuery reads the rows in chunks
 * (not all at once), so a large export doesn't run out of memory.
 */
class ReportExport implements FromQuery, WithCustomCsvSettings, WithHeadings, WithMapping
{
    public function __construct(private Report $report) {}

    public function query(): QueryBuilder|Builder|Relation
    {
        return $this->report->query();
    }

    public function headings(): array
    {
        return $this->report->headings();
    }

    public function map(mixed $row): array
    {
        return array_map(self::safeCell(...), $this->report->row($row));
    }

    public function getCsvSettings(): array
    {
        // The BOM tells Excel the file is UTF-8, so names like "Siti Nur'ain" or "Tan Mei Ling 陈" show correctly.
        return ['use_bom' => true];
    }

    /**
     * CSV injection protection: a cell that starts with = + - @ (or tab / carriage return)
     * would run as a formula when opened in Excel. Prefixing a ' makes Excel treat it as text.
     * A customer could type "=HYPERLINK(...)" into their notes, so we never trust cell text.
     */
    public static function safeCell(mixed $value): mixed
    {
        if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
