{{-- Rendered by dompdf, not a browser: plain HTML + simple CSS only (no Tailwind, no JavaScript). --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $report->title() }}</title>
    <style>
        @page { margin: 18mm 12mm 16mm 12mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8.5pt; color: #1f2937; }
        h1 { font-size: 15pt; margin: 0 0 2pt; }
        .meta { color: #6b7280; margin-bottom: 8pt; }
        .summary { width: 100%; margin: 6pt 0 10pt; border-collapse: separate; border-spacing: 4pt 0; }
        .summary td { background: #f3f4f6; padding: 5pt 8pt; width: 25%; }
        .summary .label { display: block; font-size: 7pt; text-transform: uppercase; color: #6b7280; }
        .summary .value { font-size: 13pt; font-weight: bold; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #1f2937; color: #fff; text-align: left; padding: 4pt 5pt; font-size: 7.5pt; }
        table.data td { padding: 3.5pt 5pt; border-bottom: 0.5pt solid #e5e7eb; vertical-align: top; }
        table.data tr:nth-child(even) td { background: #f9fafb; }
        thead { display: table-header-group; } /* repeat the header row on every page */
        tr { page-break-inside: avoid; }
        .note { margin-top: 8pt; color: #92400e; }
        footer { position: fixed; bottom: -10mm; left: 0; right: 0; font-size: 7pt; color: #9ca3af; }
        /* Page number with a CSS counter (no PHP inside the PDF template needed; dompdf cannot count total pages this way) */
        footer .page { position: absolute; right: 0; top: 0; }
        footer .page:after { content: "Page " counter(page); }
    </style>
</head>
<body>
    <footer>ClientConnect CRM · {{ $report->title() }} · generated {{ now()->format('j M Y, g:i a') }} by {{ $generatedBy }}<span class="page"></span></footer>

    <h1>{{ $report->title() }}</h1>
    <div class="meta">{{ $report->describeFilters() }}</div>

    <table class="summary">
        <tr>
            @foreach ($report->summary() as $label => $value)
                <td><span class="label">{{ $label }}</span><span class="value">{{ $value }}</span></td>
            @endforeach
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>@foreach ($report->headings() as $heading)<th>{{ $heading }}</th>@endforeach</tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>@foreach ($row as $cell)<td>{{ $cell ?? '—' }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ count($report->headings()) }}">No records match these filters.</td></tr>
            @endforelse
        </tbody>
    </table>

    @if ($total > $limit)
        <p class="note">Showing the first {{ $limit }} of {{ $total }} rows. Download the CSV for the full list.</p>
    @endif

</body>
</html>
