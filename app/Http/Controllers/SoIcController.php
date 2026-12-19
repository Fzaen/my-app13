<?php

namespace App\Http\Controllers;

use App\Models\ExportModel\SoIcReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;

class SoIcController extends Controller
{
    public function live(): Response
    {
        return Inertia::render('SoIc/Index', [
            'mode' => 'live',
            'title' => 'Live SOIC',
            'rows' => SoIcReport::liveRows(),
            'progressRows' => SoIcReport::progressRows('01'),
            'stage' => '01',
            'date' => now()->toDateString(),
        ]);
    }

    public function results(Request $request): Response
    {
        $validated = $request->validate([
            'date' => ['sometimes', 'required', 'date_format:Y-m-d'],
        ]);
        $date = $validated['date'] ?? now()->toDateString();

        return Inertia::render('SoIc/Index', [
            'mode' => 'results',
            'title' => 'Hasil SOIC',
            'rows' => SoIcReport::resultRows($date),
            'date' => $date,
        ]);
    }

    public function report(Request $request): Response
    {
        $validated = $request->validate([
            'date' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'target' => ['sometimes', 'nullable', 'string', 'max:100'],
            'storage' => ['sometimes', 'nullable', 'string', 'max:100'],
        ]);
        $date = $validated['date'] ?? null;

        return Inertia::render('SoIc/Index', [
            'mode' => 'report',
            'title' => 'Laporan SOIC',
            'date' => $date ?? now()->toDateString(),
            'target' => $validated['target'] ?? '',
            'storage' => $validated['storage'] ?? '',
            'report' => $date === null
                ? null
                : SoIcReport::printReport($date),
        ]);
    }

    public function recap(Request $request): Response
    {
        $validated = $request->validate([
            'year' => ['sometimes', 'required', 'integer', 'between:2000,2100'],
        ]);
        $year = (int) ($validated['year'] ?? now()->year);

        return Inertia::render('SoIc/Index', [
            'mode' => 'recap',
            'title' => 'Rekap SOIC',
            'rows' => SoIcReport::recapRows($year),
            'year' => $year,
        ]);
    }

    public function refreshProgress(string $stage): JsonResponse
    {
        Validator::make(
            ['stage' => $stage],
            ['stage' => ['required', 'in:01,02,03,04,05']],
        )->validate();

        return response()->json([
            'rows' => SoIcReport::progressRows($stage),
        ]);
    }

    public function locationRacks(): Response
    {
        return Inertia::render('SoIc/Index', [
            'mode' => 'location-racks',
            'title' => 'Lokasi Rak SOIC',
            'rows' => SoIcReport::locationRacks(),
        ]);
    }

    public function locationRackRows(): JsonResponse
    {
        return response()->json([
            'rows' => SoIcReport::locationRacks(),
        ]);
    }
}
