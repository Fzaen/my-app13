<?php

namespace App\Http\Controllers;

use App\Models\ExportModel\PrasonasReport;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PrasonasReportController extends Controller
{
    public function index(Request $request, string $report): Response
    {
        abort_unless(PrasonasReport::supports($report), 404);

        $filters = [];

        if ($report === 'budget-so') {
            $now = CarbonImmutable::now();
            $startYear = $now->month >= 11 ? $now->year : $now->year - 1;
            $defaultStart = CarbonImmutable::create($startYear, 11, 1)->toDateString();
            $defaultEnd = CarbonImmutable::create($startYear + 1, 10, 30)->toDateString();

            $request->merge([
                'tglstart' => $request->query('tglstart', $defaultStart),
                'tglend' => $request->query('tglend', $defaultEnd),
            ]);

            $filters = $request->validate([
                'tglstart' => ['required', 'date_format:Y-m-d', 'before_or_equal:tglend'],
                'tglend' => ['required', 'date_format:Y-m-d', 'after_or_equal:tglstart'],
            ]);
        }

        $data = PrasonasReport::run($report, $filters);

        return Inertia::render('Prasonas/Report', [
            'report' => $report,
            'reportTitle' => PrasonasReport::title($report),
            'rows' => $data['rows'],
            'secondaryTitle' => $data['secondaryTitle'],
            'secondaryRows' => $data['secondaryRows'],
            'filters' => $filters,
        ]);
    }
}
