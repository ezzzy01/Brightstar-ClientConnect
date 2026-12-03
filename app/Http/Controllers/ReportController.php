<?php

namespace App\Http\Controllers;

use App\Exports\ReportExport;
use App\Http\Requests\ReportRequest;
use App\Models\User;
use App\Reports\CustomerReport;
use App\Reports\Report;
use App\Reports\TicketReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    /** A PDF is for reading, not for 50,000 rows; above this, use the CSV. */
    public const PDF_ROW_LIMIT = 500;

    /** GET /reports  Go to the first report this user may run. */
    public function index(): RedirectResponse
    {
        foreach (['tickets', 'customers'] as $type) {
            if (Gate::allows("export-{$type}")) {
                return redirect()->route('reports.show', $type);
            }
        }

        abort(403, 'Reports are for admins and the support team.');
    }

    /** GET /reports/{type}  Filter form + summary + preview of the first 15 rows. */
    public function show(ReportRequest $request, string $type): View
    {
        $report = $this->make($type, $request->validated());

        return view('reports.show', [
            'type' => $type,
            'report' => $report,
            'filters' => $request->validated(),
            'preview' => $report->query()->limit(15)->get()->map(fn ($m) => $report->row($m)),
            'total' => $report->query()->reorder()->count(),
            'staff' => User::assignable()->get(['id', 'name']),
        ]);
    }

    /** GET /reports/{type}/csv */
    public function csv(ReportRequest $request, string $type): BinaryFileResponse
    {
        $report = $this->make($type, $request->validated());

        return Excel::download(new ReportExport($report), $report->fileName('csv'), ExcelFormat::CSV, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /** GET /reports/{type}/pdf  A4 landscape, rendered from a Blade view by dompdf. */
    public function pdf(ReportRequest $request, string $type): Response
    {
        $report = $this->make($type, $request->validated());
        $total = $report->query()->reorder()->count();

        $pdf = Pdf::loadView('reports.pdf', [
            'report' => $report,
            'rows' => $report->query()->limit(self::PDF_ROW_LIMIT)->get()->map(fn ($m) => $report->row($m)),
            'total' => $total,
            'limit' => self::PDF_ROW_LIMIT,
            'generatedBy' => $request->user()->name,
        ])->setPaper('a4', 'landscape')
            // Embed only the letters used, not the whole font: ~900 KB -> a few dozen KB.
            ->setOption('isFontSubsettingEnabled', true);

        return $pdf->download($report->fileName('pdf'));
    }

    private function make(string $type, array $filters): Report
    {
        return match ($type) {
            'customers' => new CustomerReport($filters),
            'tickets' => new TicketReport($filters),
        };
    }
}
