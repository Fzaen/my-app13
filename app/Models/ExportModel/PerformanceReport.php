<?php

namespace App\Models\ExportModel;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PerformanceReport
{
    /**
     * @param  array{tglstart: string, tglend: string}  $filters
     * @return array{
     *     operators: array<int, array{id: string, name: string, label: string}>,
     *     dailyTotals: array<int, array{date: string, items: int, amount: float}>,
     *     rows: array<int, array{
     *         date: string,
     *         operatorId: string,
     *         operatorName: string,
     *         operatorLabel: string,
     *         pbCount: int,
     *         items: int,
     *         amount: float,
     *         percentage: float
     *     }>,
     *     totals: array{items: int, amount: float, operators: int}
     * }
     */
    public static function run(string $report, array $filters): array
    {
        $source = match ($report) {
            'picking' => [
                'table' => 'tbtr_obi_d',
                'date' => 'obi_pick_dt',
                'operator' => 'obi_picker',
                'product' => 'obi_prdcd',
                'amount' => 'SUM(COALESCE((COALESCE(activity.obi_hargasatuan, 0) + COALESCE(activity.obi_ppn, 0)) * COALESCE(activity.obi_qtyorder, 0), 0))',
                'pbCount' => "COUNT(DISTINCT (activity.obi_tgltrans::date::text || '|' || NULLIF(TRIM(activity.obi_notrans), '')))",
            ],
            'packing' => [
                'table' => 'tbtr_packing_obi',
                'date' => 'pobi_create_dt',
                'operator' => 'pobi_create_by',
                'product' => 'pobi_prdcd',
                'amount' => '0',
                'pbCount' => '0',
            ],
            default => throw new \InvalidArgumentException("Unsupported performance report: {$report}"),
        };

        $exclusiveEnd = CarbonImmutable::parse($filters['tglend'])
            ->addDay()
            ->toDateString();
        $dateColumn = $source['date'];
        $operatorColumn = $source['operator'];
        $productColumn = $source['product'];

        $query = DB::connection()
            ->table($source['table'].' as activity')
            ->leftJoin(
                'tbmaster_user as operator',
                'operator.userid',
                '=',
                DB::raw("NULLIF(TRIM(activity.{$operatorColumn}), '')"),
            )
            ->whereNotNull("activity.{$dateColumn}")
            ->where("activity.{$dateColumn}", '>=', $filters['tglstart'])
            ->where("activity.{$dateColumn}", '<', $exclusiveEnd)
            ->selectRaw("activity.{$dateColumn}::date AS report_date")
            ->selectRaw("COALESCE(NULLIF(TRIM(activity.{$operatorColumn}), ''), 'UNASSIGNED') AS operator_id")
            ->selectRaw("COALESCE(NULLIF(TRIM(operator.username), ''), NULLIF(TRIM(activity.{$operatorColumn}), ''), 'TANPA USER') AS operator_name")
            ->selectRaw("COUNT(activity.{$productColumn}) AS item_count")
            ->selectRaw("{$source['pbCount']} AS pb_count")
            ->selectRaw("{$source['amount']} AS amount");

        if ($report === 'picking') {
            $query->whereRaw("NULLIF(TRIM(activity.{$operatorColumn}), '') IS NOT NULL");
        }

        $aggregatedRows = $query
            ->groupByRaw("activity.{$dateColumn}::date, activity.{$operatorColumn}, operator.username")
            ->orderBy('report_date')
            ->orderBy('operator_id')
            ->get();

        return self::formatRows($aggregatedRows, $report);
    }

    /**
     * @param  Collection<int, \stdClass>  $aggregatedRows
     * @return array{
     *     operators: array<int, array{id: string, name: string, label: string}>,
     *     dailyTotals: array<int, array{date: string, items: int, amount: float}>,
     *     rows: array<int, array{
     *         date: string,
     *         operatorId: string,
     *         operatorName: string,
     *         operatorLabel: string,
     *         pbCount: int,
     *         items: int,
     *         amount: float,
     *         percentage: float
     *     }>,
     *     totals: array{items: int, amount: float, operators: int}
     * }
     */
    private static function formatRows(Collection $aggregatedRows, string $report): array
    {
        $dailyData = [];
        $operators = [];

        foreach ($aggregatedRows as $row) {
            $date = (string) $row->report_date;
            $operatorId = (string) $row->operator_id;
            $operatorName = (string) $row->operator_name;
            $operatorLabel = $operatorId === 'UNASSIGNED'
                ? $operatorName
                : "{$operatorName} ({$operatorId})";
            $pbCount = (int) $row->pb_count;
            $items = (int) $row->item_count;
            $amount = (float) $row->amount;

            $dailyData[$date] ??= [
                'items' => 0,
                'amount' => 0.0,
                'operators' => [],
            ];
            $dailyData[$date]['items'] += $items;
            $dailyData[$date]['amount'] += $amount;

            $metricValue = $report === 'picking' ? $amount : $items;

            if ($metricValue <= 0) {
                continue;
            }

            $operators[$operatorId] = [
                'id' => $operatorId,
                'name' => $operatorName,
                'label' => $operatorLabel,
            ];
            $dailyData[$date]['operators'][$operatorId] = [
                'name' => $operatorName,
                'label' => $operatorLabel,
                'pbCount' => $pbCount,
                'items' => $items,
                'amount' => $amount,
            ];
        }

        ksort($operators, SORT_NATURAL | SORT_FLAG_CASE);

        $dailyTotals = [];
        $rows = [];

        foreach ($dailyData as $date => $day) {
            $dailyTotals[] = [
                'date' => $date,
                'items' => $day['items'],
                'amount' => $day['amount'],
            ];

            foreach ($day['operators'] as $operatorId => $operator) {
                $metricTotal = $report === 'picking'
                    ? $day['amount']
                    : $day['items'];
                $metricValue = $report === 'picking'
                    ? $operator['amount']
                    : $operator['items'];

                $rows[] = [
                    'date' => (string) $date,
                    'operatorId' => (string) $operatorId,
                    'operatorName' => $operator['name'],
                    'operatorLabel' => $operator['label'],
                    'pbCount' => $operator['pbCount'],
                    'items' => $operator['items'],
                    'amount' => $operator['amount'],
                    'percentage' => $metricTotal > 0
                        ? ($metricValue / $metricTotal) * 100
                        : 0.0,
                ];
            }
        }

        usort($rows, static function (array $first, array $second): int {
            $dateOrder = strcmp($second['date'], $first['date']);

            return $dateOrder !== 0
                ? $dateOrder
                : strnatcasecmp($first['operatorId'], $second['operatorId']);
        });

        $totals = [
            'items' => array_sum(array_column($dailyTotals, 'items')),
            'amount' => array_sum(array_column($dailyTotals, 'amount')),
            'operators' => count($operators),
        ];

        return [
            'operators' => array_values($operators),
            'dailyTotals' => $dailyTotals,
            'rows' => $rows,
            'totals' => $totals,
        ];
    }
}
