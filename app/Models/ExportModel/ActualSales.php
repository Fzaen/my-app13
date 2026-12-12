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

    private const DETAIL_QUERY = <<<'SQL'
        SELECT
            SPLIT_PART(h.obi_nopb, '/', 1) AS nopb,
            h.tgltrans::DATE AS tglpb,
            sales.trjd_cus_kodemember AS mm,
            customer.cus_namamember AS nama,
            d.obi_prdcd,
            (d.obi_hargasatuan + d.obi_ppn) * d.obi_qtyrealisasi AS rphobi,
            sales.trjd_nominalamt AS rphd,
            ((d.obi_hargasatuan + d.obi_ppn) * d.obi_qtyrealisasi)
                - sales.trjd_nominalamt AS selrph,
            d.obi_qtyrealisasi AS obireal,
            sales.trjd_quantity * product.prd_frac AS dqty,
            d.obi_qtyrealisasi - (sales.trjd_quantity * product.prd_frac) AS selqty
        FROM tbtr_obi_d AS d
        LEFT JOIN (
            SELECT
                obi_recid AS recid,
                obi_nopb,
                obi_tgltrans AS tgltrans,
                obi_notrans AS notrans,
                TO_CHAR(obi_tglstruk::DATE, 'YYYYMMDD')
                    || obi_kdstation
                    || obi_cashierid
                    || obi_nostruk
                    || obi_tipe AS obstruk
            FROM tbtr_obi_h
        ) AS h ON d.obi_tgltrans::DATE = h.tgltrans::DATE
            AND d.obi_notrans = h.notrans
        LEFT JOIN tbmaster_prodmast AS product ON product.prd_prdcd = d.obi_prdcd
        LEFT JOIN tbtr_jualdetail AS sales ON h.obstruk =
            TO_CHAR(sales.trjd_transactiondate, 'YYYYMMDD')
                || sales.trjd_cashierstation
                || sales.trjd_create_by
                || sales.trjd_transactionno
                || sales.trjd_transactiontype
            AND d.obi_prdcd = sales.trjd_prdcd
        LEFT JOIN tbmaster_customer AS customer
            ON sales.trjd_cus_kodemember = customer.cus_kodemember
        WHERE h.obstruk = ?
        SQL;

    private const HEADER_DETAIL_QUERY = <<<'SQL'
        SELECT
            SPLIT_PART(obi.obi_nopb, '/', 1) AS nopb,
            obi.obi_tglpb::DATE AS tglpb,
            obi.obi_notrans,
            obi.obi_realorder + obi.obi_realppn AS realobi,
            sales.jh_transactionamt AS rphstruk,
            (obi.obi_realorder + obi.obi_realppn) - sales.jh_transactionamt AS selrph,
            obi.obi_realdiskon AS dicsobi,
            sales.jh_discountamt AS discstruk,
            obi.obi_realdiskon - sales.jh_discountamt AS seldisc,
            obi.obi_ekspedisi
        FROM tbtr_obi_h AS obi
        LEFT JOIN tbtr_jualheader AS sales ON
            TO_CHAR(obi.obi_tglstruk::DATE, 'YYYYMMDD')
                || obi.obi_kdstation
                || obi.obi_cashierid
                || obi.obi_nostruk
                || obi.obi_tipe =
            TO_CHAR(sales.jh_transactiondate, 'YYYYMMDD')
                || sales.jh_cashierstation
                || sales.jh_create_by
                || sales.jh_transactionno
                || sales.jh_transactiontype
        WHERE
            TO_CHAR(obi.obi_tglstruk::DATE, 'YYYYMMDD')
                || obi.obi_kdstation
                || obi.obi_cashierid
                || obi.obi_nostruk
                || obi.obi_tipe = ?
        ORDER BY obi.obi_tglpb DESC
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

    /**
     * @return Collection<int, stdClass>
     */
    public function detailRows(string $obstruk, ?string $connectionName = null): Collection
    {
        return collect(DB::connection($connectionName)->select(self::DETAIL_QUERY, [$obstruk]));
    }

    /**
     * @return Collection<int, stdClass>
     */
    public function headerDetailRows(string $obstruk, ?string $connectionName = null): Collection
    {
        return collect(DB::connection($connectionName)->select(self::HEADER_DETAIL_QUERY, [$obstruk]));
    }
}
