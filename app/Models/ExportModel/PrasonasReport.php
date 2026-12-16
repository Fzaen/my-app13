<?php

namespace App\Models\ExportModel;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class PrasonasReport
{
    /**
     * @var array<string, array{
     *     title: string,
     *     query: string,
     *     dateFilter?: bool,
     *     secondaryTitle?: string,
     *     secondaryQuery?: string
     * }>
     */
    private const REPORTS = [
        'slp' => ['title' => 'SLP', 'query' => 'slp.sql'],
        'spb' => ['title' => 'SPB', 'query' => 'spb.sql'],
        'acost-null' => ['title' => 'ACOST NULL', 'query' => 'acostnull.sql'],
        'acost-25' => ['title' => 'ACOST 25%', 'query' => 'acost25.sql'],
        'plano-storage-zero' => ['title' => 'PLANO STORAGE <= 0', 'query' => 'plano_s.sql'],
        'plano-ada-lpp-zero' => ['title' => 'PLANO ADA LPP 0', 'query' => 'planoada_lpp0.sql'],
        'lpp-ada-plano-zero' => ['title' => 'LPP ADA PLANO 0', 'query' => 'lppada_plano0.sql'],
        'plano-minus' => ['title' => 'PLANO MINUS', 'query' => 'planominus.sql'],
        'lpp-minus' => ['title' => 'LPP MINUS', 'query' => 'lppminus.sql'],
        'non-lokasi' => ['title' => 'NON LOKASI', 'query' => 'nonlokasi.sql'],
        'discontinue' => ['title' => 'DISCONTINUE', 'query' => 'discontinue.sql'],
        'tag-nx' => ['title' => 'TAG N.X', 'query' => 'tagnx.sql'],
        'stock-retur' => [
            'title' => 'STOCK RETUR',
            'query' => 'stock_retur.sql',
            'secondaryTitle' => 'REKAP SUPPLIER',
            'secondaryQuery' => 'stock_retur_rekap.sql',
        ],
        'stock-rusak' => ['title' => 'STOCK RUSAK', 'query' => 'stock_rusak.sql'],
        'monitoring-biggest-25' => ['title' => 'MONITORING BIGGEST 25', 'query' => 'monitoring_25.sql'],
        'monitoring-sonas01' => ['title' => 'MONITORING SONAS01', 'query' => 'monitoring_sonas01.sql'],
        'monitoring-sonas02' => ['title' => 'MONITORING SONAS02', 'query' => 'monitoring_sonas02.sql'],
        'all-lokasi' => ['title' => 'ALL LOKASI', 'query' => 'all_lokasi.sql'],
        'lokasi-sonas' => ['title' => 'LOKASI SONAS', 'query' => 'all_lokasiso.sql'],
        'budget-so' => [
            'title' => 'BUDGET SO',
            'query' => 'budget_so.sql',
            'dateFilter' => true,
        ],
    ];

    /**
     * @return array<int, array{slug: string, title: string}>
     */
    public static function catalog(): array
    {
        $catalog = [];

        foreach (self::REPORTS as $slug => $report) {
            $catalog[] = [
                'slug' => $slug,
                'title' => $report['title'],
            ];
        }

        return $catalog;
    }

    public static function supports(string $report): bool
    {
        return array_key_exists($report, self::REPORTS);
    }

    public static function title(string $report): string
    {
        return (self::REPORTS[$report] ?? throw new InvalidArgumentException(
            "Unsupported PRASONAS report: {$report}",
        ))['title'];
    }

    /**
     * @param  array{tglstart?: string, tglend?: string}  $filters
     * @return array{
     *     rows: array<int, \stdClass>,
     *     secondaryTitle: string|null,
     *     secondaryRows: array<int, \stdClass>
     * }
     */
    public static function run(string $report, array $filters = []): array
    {
        $definition = self::REPORTS[$report] ?? throw new InvalidArgumentException(
            "Unsupported PRASONAS report: {$report}",
        );
        $bindings = self::bindings($report, $filters);
        $rows = self::select($definition['query'], $bindings);

        if ($report === 'budget-so') {
            $runningTotal = 0.0;

            foreach ($rows as $row) {
                $runningTotal += (float) ($row->sisa ?? 0);
                $row->sisa_total = $runningTotal;
            }
        }

        return [
            'rows' => $rows,
            'secondaryTitle' => $definition['secondaryTitle'] ?? null,
            'secondaryRows' => isset($definition['secondaryQuery'])
                ? self::select($definition['secondaryQuery'])
                : [],
        ];
    }

    /**
     * @param  array{tglstart?: string, tglend?: string}  $filters
     * @return array<int, string>
     */
    private static function bindings(string $report, array $filters): array
    {
        if (! (self::REPORTS[$report]['dateFilter'] ?? false)) {
            return [];
        }

        if (! isset($filters['tglstart'], $filters['tglend'])) {
            throw new InvalidArgumentException('Budget SO requires a validated date range.');
        }

        return [
            $filters['tglstart'],
            $filters['tglend'],
            $filters['tglstart'],
            $filters['tglend'],
            $filters['tglstart'],
            $filters['tglend'],
            $filters['tglstart'],
            $filters['tglend'],
        ];
    }

    /**
     * @param  array<int, string>  $bindings
     * @return array<int, \stdClass>
     */
    private static function select(string $fileName, array $bindings = []): array
    {
        $sql = file_get_contents(database_path('queries/prasonas/'.$fileName));

        if ($sql === false) {
            throw new RuntimeException("Unable to read PRASONAS query file: {$fileName}");
        }

        return DB::connection()->select($sql, $bindings);
    }
}
