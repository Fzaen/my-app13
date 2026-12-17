<?php

namespace App\Http\Controllers;

use App\Models\ExportModel\SertimIppReport;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SertimIppController extends Controller
{
    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'no_trx' => ['nullable', 'string', 'max:32', 'regex:/^\d+$/'],
        ]);
        $noTrx = trim($validated['no_trx'] ?? '');

        return Inertia::render('Info/SertimIpp/Index', [
            'noTrx' => $noTrx,
            'results' => $noTrx === '' ? SertimIppReport::emptyResults() : SertimIppReport::search($noTrx),
        ]);
    }
}
