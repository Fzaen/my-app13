<?php

namespace App\Http\Controllers;

use App\Models\ExportModel\PerformanceReport;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PerformanceReportController extends Controller
{
    public function picking(Request $request): Response
    {
        return $this->showReport($request, 'picking', 'Performa Picking');
    }

    public function packing(Request $request): Response
    {
        return $this->showReport($request, 'packing', 'Performa Packing');
    }

    private function showReport(Request $request, string $report, string $title): Response
    {
        $today = CarbonImmutable::today();
        $request->merge([
            'tglstart' => $request->query('tglstart', $today->subDays(2)->toDateString()),
            'tglend' => $request->query('tglend', $today->toDateString()),
        ]);

        $filters = $request->validate([
            'tglstart' => ['required', 'date_format:Y-m-d', 'before_or_equal:tglend'],
            'tglend' => ['required', 'date_format:Y-m-d', 'after_or_equal:tglstart'],
        ]);

        return Inertia::render('Performance/Report', [
            'report' => $report,
            'reportTitle' => $title,
            'filters' => $filters,
            ...PerformanceReport::run($report, $filters),
        ]);
    }
}
