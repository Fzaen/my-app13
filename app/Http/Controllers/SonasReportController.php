<?php

namespace App\Http\Controllers;

use App\Models\ExportModel\SonasReport;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SonasReportController extends Controller
{
    public function index(Request $request, string $report): Response
    {
        abort_unless(SonasReport::supports($report), 404);

        $filters = [];

        if ($report === 'live-manual-so') {
            $request->merge([
                'cutoff' => $request->query('cutoff', SonasReport::defaultManualCutoff()),
            ]);

            $filters = $request->validate([
                'cutoff' => ['required', 'date_format:Y-m-d\TH:i'],
            ]);
        }

        return Inertia::render('Sonas/Report', [
            'report' => $report,
            'reportTitle' => SonasReport::title($report),
            'isLive' => in_array($report, ['live-lhso', 'live-manual-so'], true),
            'filters' => $filters,
            ...SonasReport::run($report, $filters['cutoff'] ?? null),
        ]);
    }

    public function locationPrint(): View
    {
        return view('sonas.location-print', SonasReport::locationPrintData());
    }
}
