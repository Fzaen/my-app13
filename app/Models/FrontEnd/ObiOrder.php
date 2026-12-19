<?php

namespace App\Models\FrontEnd;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use stdClass;

class ObiOrder extends Model
{
    protected $table = 'tbtr_obi_h';

    public $timestamps = false;

    /** @return Collection<int, stdClass> */
    public static function getDailySummaryForLastSevenDays(): Collection
    {
        return self::dailySummaryQuery()
            ->whereRaw("obi_tglpb >= CURRENT_DATE - INTERVAL '6 days'")
            ->whereRaw("obi_tglpb < CURRENT_DATE + INTERVAL '1 day'")
            ->groupByRaw('DATE(obi_tglpb)')
            ->orderByDesc('tgl')
            ->get();
    }

    /** @return Collection<int, stdClass> */
    public static function getDailySummaryForDateRange(string $startDate, string $endDate): Collection
    {
        return self::dailySummaryQuery()
            ->whereRaw('obi_tglpb >= ?::date', [$startDate])
            ->whereRaw("obi_tglpb < ?::date + INTERVAL '1 day'", [$endDate])
            ->groupByRaw('DATE(obi_tglpb)')
            ->orderByDesc('tgl')
            ->get();
    }

    private static function dailySummaryQuery(): Builder
    {
        $model = new static;

        return $model->getConnection()
            ->table($model->getTable())
            ->selectRaw('DATE(obi_tglpb) AS tgl')
            ->selectRaw('COUNT(obi_nopb) AS pb')
            ->selectRaw("COUNT(CASE WHEN obi_recid IN ('1', '2', '3', '4', '5', '6') THEN 1 END) AS sudahsend")
            ->selectRaw("COUNT(CASE WHEN obi_recid LIKE 'B%' THEN 1 END) AS batal")
            ->selectRaw('COUNT(CASE WHEN obi_recid IS NULL THEN 1 END) AS belum_sendhh')
            ->selectRaw("COUNT(CASE WHEN obi_recid = '1' THEN 1 END) AS siap_picking")
            ->selectRaw("COUNT(CASE WHEN obi_recid = '1' AND obi_kdekspedisi LIKE '%Ambil di%' THEN 1 END) AS sp_ambil")
            ->selectRaw("COUNT(CASE WHEN obi_recid = '1' AND obi_kdekspedisi LIKE '%Indopaket%' THEN 1 END) AS sp_indopaket")
            ->selectRaw("COUNT(CASE WHEN obi_recid = '2' THEN 1 END) AS siap_packing")
            ->selectRaw("COUNT(CASE WHEN obi_recid = '3' THEN 1 END) AS siap_dsp")
            ->selectRaw("COUNT(CASE WHEN obi_recid = '5' THEN 1 END) AS siap_struk")
            ->selectRaw("COUNT(CASE WHEN obi_recid = '5' AND obi_kdekspedisi LIKE '%Ambil%' THEN 1 END) AS siap_struk_spi")
            ->selectRaw("COUNT(CASE WHEN obi_recid = '5' AND obi_kdekspedisi LIKE '%Indopaket%' THEN 1 END) AS siap_struk_ipp")
            ->selectRaw("COUNT(CASE WHEN obi_recid = '6' THEN 1 END) AS selesai_struk")
            ->selectRaw("COUNT(CASE WHEN obi_kdekspedisi LIKE '%Indopaket%' AND obi_recid = '6' THEN 1 END) AS indo_paket")
            ->selectRaw("COUNT(CASE WHEN obi_kdekspedisi LIKE '%Ambil di%' AND obi_recid = '6' THEN 1 END) AS ambil_ditoko");
    }
}
