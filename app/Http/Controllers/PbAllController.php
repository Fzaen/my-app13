<?php

namespace App\Http\Controllers;

use App\Exports\PbSummaryExport;
use App\Models\FrontEnd\ObiOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PbAllController extends Controller
{
    public function index(Request $request): Response
    {
        $endDate = now();
        $startDate = $endDate->copy()->subDays(6);

        return Inertia::render('Pb/All', [
            'rows' => ObiOrder::getDailySummaryForDateRange(
                $startDate->toDateString(),
                $endDate->toDateString(),
            ),
            'startDate' => $startDate->toDateString(),
            'endDate' => $endDate->toDateString(),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $filters = $this->validateDateRange($request);

        return response()->json([
            'rows' => ObiOrder::getDailySummaryForDateRange(
                $filters['start_date'],
                $filters['end_date'],
            ),
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'start_date' => ['nullable', 'required_with:end_date', 'date_format:Y-m-d', 'before_or_equal:end_date'],
            'end_date' => ['nullable', 'required_with:start_date', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ]);
        $endDate = now();
        $startDate = $endDate->copy()->subDays(6);

        return Excel::download(
            new PbSummaryExport(
                trim($filters['search'] ?? ''),
                $filters['start_date'] ?? $startDate->toDateString(),
                $filters['end_date'] ?? $endDate->toDateString(),
            ),
            'pb-all-h7.xlsx',
        );
    }

    /**
     * @return array{start_date: string, end_date: string}
     */
    private function validateDateRange(Request $request): array
    {
        return $request->validate([
            'start_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:end_date'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ]);
    }
}
