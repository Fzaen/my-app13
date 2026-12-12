<?php

namespace App\Http\Controllers;

use App\Exports\ActualSalesCashbackExport;
use App\Exports\ActualSalesExport;
use App\Models\ExportModel\ActualSales;
use App\Models\ExportModel\ActualSalesCashback;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;

class ActualSalesController extends Controller
{
    public function index(
        Request $request,
        ActualSales $actualSales,
        ActualSalesCashback $actualSalesCashback,
    ): Response {
        $validated = $request->validate([
            'date' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'tab' => ['sometimes', 'required', 'in:actual-sales,cashback'],
        ]);
        $date = $validated['date'] ?? now()->subDay()->toDateString();
        $tab = $validated['tab'] ?? 'actual-sales';
        $connectionName = DB::getDefaultConnection();

        return Inertia::render('ManualBook/ActualSales', [
            'date' => $date,
            'tab' => $tab,
            'actualSalesRows' => $actualSales->rows($date, $connectionName),
            'cashbackRows' => $actualSalesCashback->summaryRows($date, $connectionName),
        ]);
    }

    public function cashbackDetails(Request $request, ActualSalesCashback $actualSalesCashback): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'pbstruk' => ['required', 'string', 'max:200'],
        ]);

        return response()->json($actualSalesCashback->detailRows(
            $validated['date'],
            $validated['pbstruk'],
            DB::getDefaultConnection(),
        ));
    }

    public function details(Request $request, ActualSales $actualSales): JsonResponse
    {
        $validated = $request->validate([
            'obstruk' => ['required', 'string', 'max:80'],
        ]);

        return response()->json($actualSales->detailRows(
            $validated['obstruk'],
            DB::getDefaultConnection(),
        ));
    }

    public function headerDetails(Request $request, ActualSales $actualSales): JsonResponse
    {
        $validated = $request->validate([
            'obstruk' => ['required', 'string', 'max:80'],
        ]);

        return response()->json($actualSales->headerDetailRows(
            $validated['obstruk'],
            DB::getDefaultConnection(),
        ));
    }

    public function export(Request $request, ActualSales $actualSales): BinaryFileResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'row_keys' => ['present', 'array', 'max:50000'],
            'row_keys.*' => ['required', 'string', 'max:200', 'distinct'],
        ]);
        $rows = $validated['row_keys'] === []
            ? collect()
            : $actualSales->rows($validated['date'], DB::getDefaultConnection());
        $rowsByKey = $rows->keyBy('row_key');

        foreach ($validated['row_keys'] as $rowKey) {
            if (! $rowsByKey->has($rowKey)) {
                throw ValidationException::withMessages([
                    'row_keys' => 'Data Actual Sales berubah. Muat ulang halaman sebelum ekspor.',
                ]);
            }
        }

        return Excel::download(
            new ActualSalesExport($rows, $validated['row_keys']),
            'actual-sales-'.$validated['date'].'.xlsx',
        );
    }

    public function exportCashback(Request $request, ActualSalesCashback $actualSalesCashback): BinaryFileResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'row_keys' => ['present', 'array', 'max:50000'],
            'row_keys.*' => ['required', 'string', 'max:200', 'distinct'],
        ]);
        $rows = $validated['row_keys'] === []
            ? collect()
            : $actualSalesCashback->summaryRows($validated['date'], DB::getDefaultConnection());
        $rowsByKey = $rows->keyBy('row_key');

        foreach ($validated['row_keys'] as $rowKey) {
            if (! $rowsByKey->has($rowKey)) {
                throw ValidationException::withMessages([
                    'row_keys' => 'Data Cashback berubah. Muat ulang halaman sebelum ekspor.',
                ]);
            }
        }

        return Excel::download(
            new ActualSalesCashbackExport($rows, $validated['row_keys']),
            'actual-sales-cashback-'.$validated['date'].'.xlsx',
        );
    }
}
