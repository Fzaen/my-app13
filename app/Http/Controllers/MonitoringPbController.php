<?php

namespace App\Http\Controllers;

use App\Exports\PbMonitoringExport;
use App\Models\FrontEnd\PbMonitoring;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MonitoringPbController extends Controller
{
    public function index(PbMonitoring $pbMonitoring): Response
    {
        return Inertia::render('Monitoring/Pb', [
            'rows' => $pbMonitoring->rows(),
        ]);
    }

    public function export(Request $request, PbMonitoring $pbMonitoring): BinaryFileResponse
    {
        $validated = $request->validate([
            'plu_order' => ['present', 'array', 'max:50000'],
            'plu_order.*' => ['required', 'string', 'max:32', 'distinct'],
            'saran_order' => ['sometimes', 'array', 'max:50000'],
            'saran_order.*' => ['required', 'integer', 'min:0', 'max:999999999'],
            'columns' => ['required', 'array', 'min:1', 'max:24'],
            'columns.*' => ['required', 'string', Rule::in(PbMonitoringExport::columnKeys()), 'distinct'],
        ]);

        $rows = $validated['plu_order'] === []
            ? collect()
            : $pbMonitoring->rows();
        $rowsByPlu = $rows->keyBy('plu');

        foreach ($validated['plu_order'] as $plu) {
            if (! $rowsByPlu->has($plu)) {
                throw ValidationException::withMessages([
                    'plu_order' => 'Data PB berubah. Muat ulang halaman sebelum ekspor.',
                ]);
            }
        }

        return Excel::download(
            new PbMonitoringExport(
                $rows,
                $validated['plu_order'],
                $validated['saran_order'] ?? [],
                $validated['columns'],
            ),
            'monitoring-pb.xlsx',
        );
    }
}
