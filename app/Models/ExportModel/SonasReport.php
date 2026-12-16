<?php

namespace App\Models\ExportModel;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class SonasReport
{
    private const DEFAULT_MANUAL_CUTOFF = '2025-07-24T11:45';

    /**
     * @var array<string, array{title: string, query: string}>
     */
    private const REPORTS = [
        'live-lhso' => ['title' => 'LIVE LHSO', 'query' => 'lhso_detail.sql'],
        'live-manual-so' => ['title' => 'LIVE MANUAL SO', 'query' => 'manual_so_detail.sql'],
        'rekap-lhso-plu' => ['title' => 'REKAP LHSO BY PLU', 'query' => 'lhso_recap_plu.sql'],
        'rekap-lhso-lokasi' => ['title' => 'REKAP LHSO BY LOKASI', 'query' => 'lhso_detail.sql'],
    ];

    public static function supports(string $report): bool
    {
        return array_key_exists($report, self::REPORTS);
    }

    public static function title(string $report): string
    {
        return (self::REPORTS[$report] ?? throw new InvalidArgumentException(
            "Unsupported SONAS report: {$report}",
        ))['title'];
    }

    public static function defaultManualCutoff(): string
    {
        return self::DEFAULT_MANUAL_CUTOFF;
    }

    /**
     * @return array{
     *     rows: array<int, \stdClass>,
     *     progressRows: array<int, array{location: string, total: int, completed: int, percentage: float}>,
     *     summary: array<string, int|float>,
     *     cutoff: string|null
     * }
     */
    public static function run(string $report, ?string $cutoff = null): array
    {
        $definition = self::REPORTS[$report] ?? throw new InvalidArgumentException(
            "Unsupported SONAS report: {$report}",
        );

        if ($report === 'live-manual-so' && $cutoff === null) {
            $cutoff = self::DEFAULT_MANUAL_CUTOFF;
        }

        $rows = match ($report) {
            'live-lhso' => self::selectLhsoDetail($definition['query'], true),
            'live-manual-so' => self::select(
                $definition['query'],
                [self::databaseCutoff($cutoff)],
            ),
            'rekap-lhso-plu' => self::select($definition['query']),
            'rekap-lhso-lokasi' => self::selectLhsoDetail($definition['query'], false),
            default => throw new InvalidArgumentException("Unsupported SONAS report: {$report}"),
        };

        $progressRows = match ($report) {
            'live-lhso' => self::selectProgress('lhso_progress.sql'),
            'live-manual-so' => self::selectProgress(
                'manual_so_progress.sql',
                [
                    self::databaseCutoff($cutoff),
                    self::databaseCutoff($cutoff),
                ],
            ),
            'rekap-lhso-lokasi' => self::locationProgressRows($rows),
            default => [],
        };
        $summary = match ($report) {
            'live-lhso', 'live-manual-so' => self::progressSummary($progressRows),
            'rekap-lhso-plu' => self::pluSummary($rows),
            'rekap-lhso-lokasi' => self::progressSummary($progressRows),
            default => [],
        };

        return [
            'rows' => $rows,
            'progressRows' => $progressRows,
            'summary' => $summary,
            'cutoff' => $report === 'live-manual-so' ? $cutoff : null,
        ];
    }

    /**
     * @return array{rows: array<int, \stdClass>, stage: string|null}
     */
    public static function locationPrintData(): array
    {
        $result = self::select('location_print.sql');

        return [
            'rows' => $result,
            'stage' => isset($result[0]) ? $result[0]->stage : null,
        ];
    }

    /**
     * @return array<int, \stdClass>
     */
    private static function selectLhsoDetail(string $fileName, bool $limitOnly): array
    {
        $sql = self::query($fileName);
        $limitFilter = $limitOnly
            ? "AND location.lso_flaglimit = 'Y'"
            : '';

        return DB::connection()->select(
            str_replace('/* LIMIT_ONLY_FILTER */', $limitFilter, $sql),
        );
    }

    /**
     * @param  array<int, string>  $bindings
     * @return array<int, \stdClass>
     */
    private static function select(string $fileName, array $bindings = []): array
    {
        return DB::connection()->select(self::query($fileName), $bindings);
    }

    /**
     * @param  array<int, string>  $bindings
     * @return array<int, array{location: string, total: int, completed: int, percentage: float}>
     */
    private static function selectProgress(string $fileName, array $bindings = []): array
    {
        return array_map(
            static fn (\stdClass $row): array => [
                'location' => (string) $row->location,
                'total' => (int) $row->total,
                'completed' => (int) $row->completed,
                'percentage' => (float) $row->percentage,
            ],
            self::select($fileName, $bindings),
        );
    }

    private static function query(string $fileName): string
    {
        $sql = file_get_contents(database_path('queries/sonas/'.$fileName));

        if ($sql === false) {
            throw new RuntimeException("Unable to read SONAS query file: {$fileName}");
        }

        return $sql;
    }

    private static function databaseCutoff(string $cutoff): string
    {
        return str_replace('T', ' ', $cutoff).':00';
    }

    /**
     * @param  array<int, array{location: string, total: int, completed: int, percentage: float}>  $progressRows
     * @return array{total: int, completed: int, remaining: int, percentage: float}
     */
    private static function progressSummary(array $progressRows): array
    {
        $total = array_sum(array_column($progressRows, 'total'));
        $completed = array_sum(array_column($progressRows, 'completed'));

        return [
            'total' => $total,
            'completed' => $completed,
            'remaining' => $total - $completed,
            'percentage' => $total > 0 ? ($completed / $total) * 100 : 0.0,
        ];
    }

    /**
     * @param  array<int, \stdClass>  $rows
     * @return array{pluCount: int, planogramQty: float, lppQty: float, qtyDifference: float, planogramValue: float, lppValue: float, valueDifference: float}
     */
    private static function pluSummary(array $rows): array
    {
        $sum = static fn (string $column): float => array_sum(array_map(
            static fn (\stdClass $row): float => (float) ($row->{$column} ?? 0),
            $rows,
        ));

        return [
            'pluCount' => count($rows),
            'planogramQty' => $sum('qtyso'),
            'lppQty' => $sum('lpp'),
            'qtyDifference' => $sum('qtysel'),
            'planogramValue' => $sum('rphplano'),
            'lppValue' => $sum('rphlpp'),
            'valueDifference' => $sum('rphsel'),
        ];
    }

    /**
     * @param  array<int, \stdClass>  $rows
     * @return array<int, array{location: string, total: int, completed: int, percentage: float}>
     */
    private static function locationProgressRows(array $rows): array
    {
        $groups = [];

        foreach ($rows as $row) {
            $location = $row->location_type === 'B' ? 'DISPLAY' : 'STORAGE';
            $groups[$location] ??= ['location' => $location, 'total' => 0, 'completed' => 0];
            $groups[$location]['total']++;
            $groups[$location]['completed'] += $row->progress !== null ? 1 : 0;
        }

        foreach ($groups as &$group) {
            $group['percentage'] = $group['total'] > 0
                ? ($group['completed'] / $group['total']) * 100
                : 0.0;
        }
        unset($group);

        $progressRows = array_values($groups);
        usort(
            $progressRows,
            static fn (array $first, array $second): int => strcmp($first['location'], $second['location']),
        );

        return $progressRows;
    }
}
