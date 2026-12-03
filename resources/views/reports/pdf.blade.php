{{-- Rendered by dompdf, not a browser: plain HTML + simple CSS only (no Tailwind, no JavaScript). --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $report->title() }}</title>
    <style>
        @page { margin: 18mm 12mm 16mm 12mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8.5pt; color: #231f20; }
        /* Brightstar header: blue/red stripe, logo | ClientConnect (colours match resources/css/app.css) */
        .stripe { width: 100%; border-collapse: collapse; margin-bottom: 8pt; }
        .stripe td { height: 3pt; padding: 0; }
        .brand { width: 100%; border-collapse: collapse; margin-bottom: 8pt; }
        .brand td { vertical-align: middle; padding: 0; }
        .brand .product { font-size: 11pt; font-weight: bold; padding-left: 8pt; border-left: 0.75pt solid #cfd3d9; }
        .brand .right { text-align: right; color: #5f6268; font-size: 7.5pt; }
        h1 { font-size: 15pt; margin: 0 0 2pt; color: #231f20; }
        .meta { color: #5f6268; margin-bottom: 8pt; }
        .summary { width: 100%; margin: 6pt 0 10pt; border-collapse: separate; border-spacing: 4pt 0; }
        .summary td { background: #eef0f3; padding: 5pt 8pt; width: 25%; border-top: 1.5pt solid #1b75bc; }
        .summary .label { display: block; font-size: 7pt; text-transform: uppercase; color: #5f6268; }
        .summary .value { font-size: 13pt; font-weight: bold; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #1b75bc; color: #fff; text-align: left; padding: 4pt 5pt; font-size: 7.5pt; }
        table.data td { padding: 3.5pt 5pt; border-bottom: 0.5pt solid #e4e6ea; vertical-align: top; }
        table.data tr:nth-child(even) td { background: #f4f5f7; }
        thead { display: table-header-group; } /* repeat the header row on every page */
        tr { page-break-inside: avoid; }
        .note { margin-top: 8pt; color: #92400e; }
        footer { position: fixed; bottom: -10mm; left: 0; right: 0; font-size: 7pt; color: #8a8d93; }
        /* Page number with a CSS counter (no PHP inside the PDF template needed; dompdf cannot count total pages this way) */
        footer .page { position: absolute; right: 0; top: 0; }
        footer .page:after { content: "Page " counter(page); }
    </style>
</head>
<body>
    <footer>Brightstar ClientConnect · {{ $report->title() }} · generated {{ now()->format('j M Y, g:i a') }} by {{ $generatedBy }}<span class="page"></span></footer>

    <table class="stripe"><tr><td style="width: 72%; background: #1b75bc;"></td><td style="background: #eb2227;"></td></tr></table>
    <table class="brand">
        <tr>
            {{-- Logo as a PNG data URI: dompdf can't draw the SVG's clipping paths, and a data URI needs no file access --}}
            <td style="width: 60pt;"><img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('img/brand/brightstar-logo.png'))) }}" style="height: 22pt;" alt="Brightstar"></td>
            <td class="product">ClientConnect</td>
            <td class="right">{{ now()->format('j M Y, g:i a') }}</td>
        </tr>
    </table>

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
