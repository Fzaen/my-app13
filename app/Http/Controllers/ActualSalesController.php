<?php

namespace App\Http\Controllers;

use App\Exports\ActualSalesExport;
use App\Models\ExportModel\ActualSales;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ActualSalesController extends Controller
{
    public function index(Request $request, ActualSales $actualSales): Response
    {
        $validated = $request->validate([
            'date' => ['sometimes', 'required', 'date_format:Y-m-d'],
        ]);
        $date = $validated['date'] ?? now()->subDay()->toDateString();

        return Inertia::render('ManualBook/ActualSales', [
            'date' => $date,
            'rows' => $actualSales->rows($date, DB::getDefaultConnection()),
        ]);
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
}
