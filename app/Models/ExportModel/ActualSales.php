<?php

namespace App\Models\ExportModel;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

class ActualSales
{
    private const QUERY = <<<'SQL'
        SELECT
            SUBSTR(obi.obi_nopb, 1, 7) AS nopb,
            TO_CHAR(obi.obi_tglpb, 'DD-Mon-YY') AS tglpb,
            COALESCE(det.trjd_cus_kodemember, header.jh_cus_kodemember) AS trjd_cus_kodemember,
            det.trxd AS trjd,
            header.jh,
            COALESCE(header.nominalamt_header, 0) AS header_amt,
            COALESCE(det.nominalamt_detail, 0) AS detail_amt,
            COALESCE(header.nominalamt_header, 0) - COALESCE(det.nominalamt_detail, 0) AS selisih,
            CASE
                WHEN det.trxd IS NULL THEN 'Hanya di Header'
                WHEN header.jh IS NULL THEN 'Hanya di Detail'
                WHEN COALESCE(header.nominalamt_header, 0) <> COALESCE(det.nominalamt_detail, 0)
                    THEN 'Selisih'
                ELSE 'Sama'
            END AS status_perbandingan,
            COALESCE(det.trxd, header.jh) || '|'
                || COALESCE(det.trjd_cus_kodemember, header.jh_cus_kodemember, '') AS row_key
        FROM (
            SELECT
                trjd_cus_kodemember,
                TO_CHAR(trjd_transactiondate, 'YYYYMMDD')
                    || trjd_cashierstation
                    || trjd_create_by
                    || trjd_transactionno
                    || trjd_transactiontype AS trxd,
                SUM(trjd_nominalamt) AS nominalamt_detail
            FROM tbtr_jualdetail
            WHERE trjd_transactiondate >= ?
              AND trjd_transactiondate < ?
            GROUP BY
                TO_CHAR(trjd_transactiondate, 'YYYYMMDD')
                    || trjd_cashierstation
                    || trjd_create_by
                    || trjd_transactionno
                    || trjd_transactiontype,
                trjd_cus_kodemember
        ) AS det
        FULL JOIN (
            SELECT
                jh_cus_kodemember,
                TO_CHAR(jh_transactiondate, 'YYYYMMDD')
                    || jh_cashierstation
                    || jh_cashierid
                    || jh_transactionno
                    || jh_transactiontype AS jh,
                SUM(jh_transactionamt) AS nominalamt_header
            FROM tbtr_jualheader
            WHERE jh_transactiondate >= ?
              AND jh_transactiondate < ?
            GROUP BY
                TO_CHAR(jh_transactiondate, 'YYYYMMDD')
                    || jh_cashierstation
                    || jh_cashierid
                    || jh_transactionno
                    || jh_transactiontype,
                jh_cus_kodemember
        ) AS header ON det.trxd = header.jh
        LEFT JOIN tbtr_obi_h AS obi ON COALESCE(det.trxd, header.jh) =
            TO_CHAR(obi.obi_tglstruk::DATE, 'YYYYMMDD')
                || obi.obi_kdstation
                || obi.obi_cashierid
                || obi.obi_nostruk
                || obi.obi_tipe
        SQL;

    /**
     * @return Collection<int, stdClass>
     */
    public function rows(string $date, ?string $connectionName = null): Collection
    {
        $nextDate = CarbonImmutable::parse($date)->addDay()->toDateString();

        return collect(DB::connection($connectionName)->select(
            self::QUERY,
            [$date, $nextDate, $date, $nextDate],
        ));
    }
}
