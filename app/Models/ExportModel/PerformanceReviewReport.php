<?php

namespace App\Models\ExportModel;

use Carbon\CarbonImmutable;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PerformanceReviewReport
{
    /**
     * @return array<int, array{id: string, name: string, label: string}>
     */
    public static function operators(): array
    {
        $connection = DB::connection();
        $sources = [
            ['table' => 'tbtr_obi_d', 'date' => 'obi_pick_dt', 'operator' => 'obi_picker'],
            ['table' => 'tbtr_packing_obi', 'date' => 'pobi_create_dt', 'operator' => 'pobi_create_by'],
        ];
        $operators = [];

        foreach ($sources as $source) {
            $dateColumn = $source['date'];
            $operatorColumn = $source['operator'];
            $rows = $connection
                ->table($source['table'].' as activity')
                ->leftJoin(
                    'tbmaster_user as operator',
                    'operator.userid',
                    '=',
                    DB::raw("NULLIF(TRIM(activity.{$operatorColumn}), '')"),
                )
                ->whereNotNull("activity.{$dateColumn}")
                ->whereRaw("NULLIF(TRIM(activity.{$operatorColumn}), '') IS NOT NULL")
                ->selectRaw("TRIM(activity.{$operatorColumn}) AS operator_id")
                ->selectRaw("COALESCE(NULLIF(TRIM(operator.username), ''), TRIM(activity.{$operatorColumn})) AS operator_name")
                ->groupByRaw("TRIM(activity.{$operatorColumn}), operator.username")
                ->get();

            foreach ($rows as $row) {
                $id = (string) $row->operator_id;
                $name = (string) $row->operator_name;
                $operators[$id] = [
                    'id' => $id,
                    'name' => $name,
                    'label' => "{$name} ({$id})",
                ];
            }
        }

        uasort($operators, static fn (array $first, array $second): int => strnatcasecmp($first['id'], $second['id']));

        return array_values($operators);
    }

    /**
     * @param  array{tglstart: string, tglend: string}  $filters
     * @return array{
     *     operator: array{id: string, name: string, label: string},
     *     dailyRows: array<int, array{
     *         date: string,
     *         pbCount: int,
     *         items: int,
     *         amount: float,
     *         contribution: float
     *     }>,
     *     summary: array{pbCount: int, items: int, amount: float, contribution: float}
     * }
     */
    public static function run(string $report, array $filters, array $operator): array
    {
        $connection = DB::connection();
        $dateColumn = $report === 'picking' ? 'obi_pick_dt' : 'pobi_create_dt';
        $operatorColumn = $report === 'picking' ? 'obi_picker' : 'pobi_create_by';
        $exclusiveEnd = CarbonImmutable::parse($filters['tglend'])
            ->addDay()
            ->toDateString();
        $query = match ($report) {
            'picking' => self::pickingQuery($connection),
            'packing' => self::packingQuery(
                $connection,
                $filters['tglstart'],
                $exclusiveEnd,
            ),
            default => throw new \InvalidArgumentException("Unsupported performance review: {$report}"),
        };
        $aggregatedRows = $query
            ->whereNotNull("activity.{$dateColumn}")
            ->where("activity.{$dateColumn}", '>=', $filters['tglstart'])
            ->where("activity.{$dateColumn}", '<', $exclusiveEnd)
            ->whereRaw("NULLIF(TRIM(activity.{$operatorColumn}), '') IS NOT NULL")
            ->groupByRaw(
                "activity.{$dateColumn}::date, TRIM(activity.{$operatorColumn})",
            )
            ->orderBy('report_date')
            ->orderBy('operator_id')
            ->get();

        return self::formatRows($aggregatedRows, $report, $filters, $operator);
    }

    private static function pickingQuery(Connection $connection): Builder
    {
        return $connection
            ->table('tbtr_obi_d as activity')
            ->selectRaw('activity.obi_pick_dt::date AS report_date')
            ->selectRaw('TRIM(activity.obi_picker) AS operator_id')
            ->selectRaw('COUNT(activity.obi_prdcd) AS item_count')
            ->selectRaw("COUNT(DISTINCT (activity.obi_tgltrans::date::text || '|' || NULLIF(TRIM(activity.obi_notrans), ''))) AS pb_count")
            ->selectRaw('SUM(COALESCE((COALESCE(activity.obi_hargasatuan, 0) + COALESCE(activity.obi_ppn, 0)) * COALESCE(activity.obi_qtyorder, 0), 0)) AS amount');
    }

    private static function packingQuery(
        Connection $connection,
        string $startDate,
        string $exclusiveEnd,
    ): Builder {
        $detailAmounts = $connection
            ->table('tbtr_obi_d as detail')
            ->whereNotNull('detail.obi_tgltrans')
            ->whereNotNull('detail.obi_notrans')
            ->whereNotNull('detail.obi_prdcd')
            ->whereExists(function (Builder $query) use ($startDate, $exclusiveEnd): void {
                $query->selectRaw('1')
                    ->from('tbtr_packing_obi as packed_activity')
                    ->whereRaw('packed_activity.pobi_tgltransaksi::date = detail.obi_tgltrans::date')
                    ->whereColumn('packed_activity.pobi_notransaksi', 'detail.obi_notrans')
                    ->whereColumn('packed_activity.pobi_prdcd', 'detail.obi_prdcd')
                    ->where('packed_activity.pobi_create_dt', '>=', $startDate)
                    ->where('packed_activity.pobi_create_dt', '<', $exclusiveEnd);
            })
            ->select('detail.obi_notrans', 'detail.obi_prdcd')
            ->selectRaw('detail.obi_tgltrans::date AS transaction_date')
            ->selectRaw('SUM((COALESCE(detail.obi_hargasatuan, 0) + COALESCE(detail.obi_ppn, 0)) * COALESCE(detail.obi_qtyorder, 0)) AS order_amount')
            ->selectRaw('SUM(COALESCE(detail.obi_qtyorder, 0)) AS order_quantity')
            ->groupByRaw('detail.obi_tgltrans::date, detail.obi_notrans, detail.obi_prdcd');

        return $connection
            ->table('tbtr_packing_obi as activity')
            ->leftJoinSub($detailAmounts, 'detail_amounts', function (JoinClause $join): void {
                $join->whereRaw('activity.pobi_tgltransaksi::date = detail_amounts.transaction_date')
                    ->on('activity.pobi_notransaksi', '=', 'detail_amounts.obi_notrans')
                    ->on('activity.pobi_prdcd', '=', 'detail_amounts.obi_prdcd');
            })
            ->selectRaw('activity.pobi_create_dt::date AS report_date')
            ->selectRaw('TRIM(activity.pobi_create_by) AS operator_id')
            ->selectRaw('COUNT(activity.pobi_prdcd) AS item_count')
            ->selectRaw("COUNT(DISTINCT (activity.pobi_tgltransaksi::date::text || '|' || NULLIF(TRIM(activity.pobi_notransaksi), ''))) AS pb_count")
            ->selectRaw('SUM(CASE WHEN COALESCE(detail_amounts.order_quantity, 0) > 0 THEN (detail_amounts.order_amount / detail_amounts.order_quantity) * COALESCE(activity.pobi_qty, 0) ELSE 0 END) AS amount');
    }

    /**
     * @param  Collection<int, \stdClass>  $aggregatedRows
     * @param  array{tglstart: string, tglend: string}  $filters
     * @param  array{id: string, name: string, label: string}  $operator
     * @return array{
     *     operator: array{id: string, name: string, label: string},
     *     dailyRows: array<int, array{date: string, pbCount: int, items: int, amount: float, contribution: float}>,
     *     summary: array{pbCount: int, items: int, amount: float, contribution: float}
     * }
     */
    private static function formatRows(
        Collection $aggregatedRows,
        string $report,
        array $filters,
        array $operator,
    ): array {
        $dailyTotals = [];
        $operatorRows = [];

        foreach ($aggregatedRows as $row) {
            $date = (string) $row->report_date;
            $operatorId = (string) $row->operator_id;
            $items = (int) $row->item_count;
            $amount = (float) $row->amount;

            $dailyTotals[$date] ??= ['items' => 0, 'amount' => 0.0];
            $dailyTotals[$date]['items'] += $items;
            $dailyTotals[$date]['amount'] += $amount;

            if ($operatorId === $operator['id']) {
                $operatorRows[$date] = [
                    'pbCount' => (int) $row->pb_count,
                    'items' => $items,
                    'amount' => $amount,
                ];
            }
        }

        $dailyRows = [];
        $date = CarbonImmutable::parse($filters['tglstart']);
        $endDate = CarbonImmutable::parse($filters['tglend']);
        $summary = [
            'pbCount' => 0,
            'items' => 0,
            'amount' => 0.0,
            'contribution' => 0.0,
        ];
        $totalMetric = 0.0;
        $operatorMetric = 0.0;

        while ($date <= $endDate) {
            $dateKey = $date->toDateString();
            if (! array_key_exists($dateKey, $operatorRows)) {
                $date = $date->addDay();

                continue;
            }

            $selected = $operatorRows[$dateKey];
            $dailyTotal = $dailyTotals[$dateKey] ?? [
                'items' => 0,
                'amount' => 0.0,
            ];
            $selectedMetric = $report === 'picking'
                ? $selected['amount']
                : $selected['items'];
            $allMetric = $report === 'picking'
                ? $dailyTotal['amount']
                : $dailyTotal['items'];

            $dailyRows[] = [
                'date' => $dateKey,
                ...$selected,
                'contribution' => $allMetric > 0
                    ? ($selectedMetric / $allMetric) * 100
                    : 0.0,
            ];
            $summary['pbCount'] += $selected['pbCount'];
            $summary['items'] += $selected['items'];
            $summary['amount'] += $selected['amount'];
            $operatorMetric += $selectedMetric;
            $totalMetric += $allMetric;
            $date = $date->addDay();
        }

        $summary['contribution'] = $totalMetric > 0
            ? ($operatorMetric / $totalMetric) * 100
            : 0.0;

        return [
            'operator' => $operator,
            'dailyRows' => $dailyRows,
            'summary' => $summary,
        ];
    }
}
