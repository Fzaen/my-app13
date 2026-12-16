<?php

namespace App\Http\Controllers;

use App\Models\ExportModel\PerformanceReviewReport;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PerformanceReviewController extends Controller
{
    public function index(Request $request): Response
    {
        $today = CarbonImmutable::today();
        $request->merge([
            'report' => $request->query('report', 'picking'),
            'tglstart' => $request->query('tglstart', $today->subDays(4)->toDateString()),
            'tglend' => $request->query('tglend', $today->toDateString()),
        ]);

        $filters = $request->validate([
            'report' => ['required', Rule::in(['picking', 'packing'])],
            'operator' => ['nullable', 'string', 'max:32'],
            'tglstart' => ['required', 'date_format:Y-m-d', 'before_or_equal:tglend'],
            'tglend' => ['required', 'date_format:Y-m-d', 'after_or_equal:tglstart'],
        ]);
        $operators = PerformanceReviewReport::operators();
        $operatorIds = array_column($operators, 'id');
        $requestedOperatorId = $filters['operator'] ?? null;

        if ($requestedOperatorId !== null) {
            $request->validate([
                'operator' => ['required', Rule::in($operatorIds)],
            ]);
        }

        $defaultOperatorId = in_array('P01', $operatorIds, true)
            ? 'P01'
            : ($operatorIds[0] ?? null);
        $operatorId = $requestedOperatorId ?? $defaultOperatorId;
        $operator = collect($operators)->firstWhere('id', $operatorId);
        $review = $operator === null
            ? [
                'operator' => null,
                'dailyRows' => [],
                'summary' => [
                    'pbCount' => 0,
                    'items' => 0,
                    'amount' => 0.0,
                    'contribution' => 0.0,
                ],
            ]
            : PerformanceReviewReport::run($filters['report'], $filters, $operator);

        return Inertia::render('Performance/Review', [
            'reportTitle' => 'Review Kinerja Petugas',
            'filters' => [...$filters, 'operator' => $operatorId],
            'operators' => $operators,
            ...$review,
        ]);
    }
}
