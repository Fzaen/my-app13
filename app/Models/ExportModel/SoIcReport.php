<?php

namespace App\Models\ExportModel;

use Illuminate\Support\Facades\DB;

class SoIcReport
{
    /**
     * @return array<int, \stdClass>
     */
    public static function liveRows(): array
    {
        $sql = <<<'SQL'
            WITH current_so AS (
                SELECT DISTINCT TEMP_PLU AS PLU
                FROM TBTR_TEMPSO
                WHERE TEMP_CREATE_DT::date = CURRENT_DATE
            ),
            location_totals AS (
                SELECT
                    LKS_PRDCD,
                    SUM(CASE WHEN LKS_KODERAK LIKE 'R%' OR LKS_KODERAK LIKE 'O%' THEN LKS_QTY ELSE 0 END) AS TOKO,
                    SUM(CASE WHEN LKS_KODERAK NOT LIKE 'R%' AND LKS_KODERAK NOT LIKE 'O%' THEN LKS_QTY ELSE 0 END) AS GUDANG
                FROM TBMASTER_LOKASI
                GROUP BY LKS_PRDCD
            ),
            spb AS (
                SELECT SPB_PRDCD, SUM(SPB_MINUS) AS QTY
                FROM TBTEMP_ANTRIANSPB
                WHERE COALESCE(SPB_RECORDID, '0') = '3'
                GROUP BY SPB_PRDCD
            ),
            slp AS (
                SELECT SLP_PRDCD, SUM(SLP_QTYPCS) AS QTY
                FROM TBTR_SLP
                WHERE SLP_FLAG IS NULL
                GROUP BY SLP_PRDCD
            ),
            click_sales AS (
                SELECT SUBSTRING(OBI_PRDCD, 1, 6) || '0' AS PLU, SUM(OBI_QTYREALISASI) AS QTY
                FROM TBTR_OBI_D
                JOIN TBTR_OBI_H
                    ON TBTR_OBI_H.OBI_NOTRANS = TBTR_OBI_D.OBI_NOTRANS
                    AND TBTR_OBI_H.OBI_TGLTRANS = TBTR_OBI_D.OBI_TGLTRANS
                WHERE COALESCE(TBTR_OBI_H.OBI_RECID, '0') IN ('1', '2', '3')
                    AND OBI_QTYREALISASI > 0
                    AND TBTR_OBI_H.OBI_TGLTRANS::date >= CURRENT_DATE - INTERVAL '1 month'
                GROUP BY SUBSTRING(OBI_PRDCD, 1, 6) || '0'
            ),
            reset_totals AS (
                SELECT RSO_PRDCD, SUM(RSO_QTYRESET) AS QTY
                FROM TBTR_RESET_SOIC
                WHERE RSO_TGLSO::date >= CURRENT_DATE - INTERVAL '1 year'
                GROUP BY RSO_PRDCD
            ),
            mpp_nbh AS (
                SELECT
                    MSTD_PRDCD,
                    SUM(CASE WHEN MSTD_TYPETRN = 'H' THEN MSTD_QTY * -1 ELSE MSTD_QTY END) AS QTY
                FROM TBTR_MSTRAN_D
                WHERE MSTD_TYPETRN IN ('H', 'X')
                    AND MSTD_TGLDOC::date >= CURRENT_DATE - INTERVAL '1 year'
                GROUP BY MSTD_PRDCD
            ),
            dspb AS (
                SELECT PLU, SUM(QTY) AS QTY
                FROM (
                    SELECT
                        SUBSTRING(PBO_PLUIGR, 1, 6) || '0' AS PLU,
                        PBO_QTYREALISASI AS QTY
                    FROM TBMASTER_PBOMI
                    JOIN (
                        SELECT IKL_NOKOLI
                        FROM TBTR_IDMKOLI
                        WHERE IKL_RECORDID IS NULL
                            AND IKL_CREATE_DT::date BETWEEN CURRENT_DATE - INTERVAL '3 days' AND CURRENT_DATE
                    ) AS koli ON koli.IKL_NOKOLI = PBO_NOKOLI
                    WHERE PBO_CREATE_DT::date BETWEEN CURRENT_DATE - INTERVAL '3 days' AND CURRENT_DATE
                        AND SUBSTRING(PBO_PLUIGR, 1, 6) || '0' LIKE '%0'
                ) AS inbound
                GROUP BY PLU
            ),
            progress_spb AS (
                SELECT SPB_PRDCD, SUM(SPB_MINUS) AS QTY
                FROM TBTEMP_ANTRIANSPB
                WHERE SPB_RECORDID IS NULL
                    AND SPB_LOKASITUJUAN LIKE 'S.T.A.C%'
                GROUP BY SPB_PRDCD
            )
            SELECT
                product.PRD_KODEDIVISI AS DIV,
                current_so.PLU,
                product.PRD_DESKRIPSIPANJANG AS DESK,
                product.PRD_FRAC AS FRAC,
                flag.KET,
                COALESCE(location.TOKO, 0) AS TOKO,
                COALESCE(location.GUDANG, 0) AS GUDANG,
                COALESCE(stock.ST_AVGCOST, 0) AS ACOST,
                COALESCE(stock.ST_SALDOAKHIR, 0) AS LPP,
                COALESCE(slp.QTY, 0) AS SLP,
                COALESCE(spb.QTY, 0) + COALESCE(progress_spb.QTY, 0) AS SPB,
                COALESCE(dspb.QTY, 0) AS DSPB,
                COALESCE(click_sales.QTY, 0) AS KLIKREAL,
                COALESCE(icc.STS_QTY, 0) AS QTYICC,
                COALESCE(reset_totals.QTY, 0) AS QTY25,
                COALESCE(mpp_nbh.QTY, 0) AS MTOTAL,
                COALESCE(progress_spb.QTY, 0) AS QTYTAC,
                COALESCE(location.TOKO, 0)
                    + COALESCE(location.GUDANG, 0)
                    + COALESCE(slp.QTY, 0)
                    + COALESCE(spb.QTY, 0)
                    + COALESCE(progress_spb.QTY, 0)
                    + COALESCE(dspb.QTY, 0)
                    + COALESCE(click_sales.QTY, 0)
                    + COALESCE(icc.STS_QTY, 0) AS TOTAL,
                COALESCE(location.TOKO, 0)
                    + COALESCE(location.GUDANG, 0)
                    + COALESCE(slp.QTY, 0)
                    + COALESCE(spb.QTY, 0)
                    + COALESCE(progress_spb.QTY, 0)
                    + COALESCE(dspb.QTY, 0)
                    + COALESCE(click_sales.QTY, 0)
                    + COALESCE(icc.STS_QTY, 0)
                    - COALESCE(stock.ST_SALDOAKHIR, 0) AS SEL_QTY,
                COALESCE(stock.ST_AVGCOST, 0) * (
                    COALESCE(location.TOKO, 0)
                    + COALESCE(location.GUDANG, 0)
                    + COALESCE(slp.QTY, 0)
                    + COALESCE(spb.QTY, 0)
                    + COALESCE(progress_spb.QTY, 0)
                    + COALESCE(dspb.QTY, 0)
                    + COALESCE(click_sales.QTY, 0)
                    + COALESCE(icc.STS_QTY, 0)
                    - COALESCE(stock.ST_SALDOAKHIR, 0)
                ) AS SEL_RPH
            FROM current_so
            JOIN TBMASTER_PRODMAST AS product ON product.PRD_PRDCD = current_so.PLU
            LEFT JOIN tmp.WSN_FLAG AS flag ON flag.PLUF = current_so.PLU
            LEFT JOIN location_totals AS location ON location.LKS_PRDCD = current_so.PLU
            LEFT JOIN TBMASTER_STOCK AS stock
                ON stock.ST_PRDCD = current_so.PLU AND stock.ST_LOKASI = '01'
            LEFT JOIN spb ON spb.SPB_PRDCD = current_so.PLU
            LEFT JOIN slp ON slp.SLP_PRDCD = current_so.PLU
            LEFT JOIN dspb ON dspb.PLU = current_so.PLU
            LEFT JOIN click_sales ON click_sales.PLU = current_so.PLU
            LEFT JOIN tbmaster_stock_spi_icc AS icc ON icc.STS_PRDCD = current_so.PLU
            LEFT JOIN reset_totals ON reset_totals.RSO_PRDCD = current_so.PLU
            LEFT JOIN mpp_nbh ON mpp_nbh.MSTD_PRDCD = current_so.PLU
            LEFT JOIN progress_spb ON progress_spb.SPB_PRDCD = current_so.PLU
            ORDER BY SEL_RPH
            SQL;

        return DB::connection()->select($sql);
    }

    /**
     * @return array<int, \stdClass>
     */
    public static function progressRows(string $stage): array
    {
        $sql = <<<'SQL'
            SELECT
                CASE WHEN LSO_KODERAK LIKE 'D%' THEN '2.GUDANG' ELSE '1.DISPLAY' END AS LOK,
                COUNT(LSO_MODIFY_DT) AS SUDAH,
                COUNT(LSO_CREATE_DT) AS TOTAL,
                ROUND(COUNT(LSO_MODIFY_DT)::numeric / NULLIF(COUNT(LSO_CREATE_DT), 0) * 100, 2) AS PERSEN
            FROM TBTR_LOKASI_SOIC
            LEFT JOIN TBMASTER_PRODMAST ON PRD_PRDCD = LSO_PRDCD
            WHERE LSO_TGLSO::date = CURRENT_DATE
                AND LSO_FLAGTAHAP = ?
                AND LSO_LOKASI = '01'
            GROUP BY CASE WHEN LSO_KODERAK LIKE 'D%' THEN '2.GUDANG' ELSE '1.DISPLAY' END
            ORDER BY 1
            SQL;

        return DB::connection()->select($sql, [$stage]);
    }

    /**
     * @return array<int, \stdClass>
     */
    public static function resultRows(string $date): array
    {
        $sql = <<<'SQL'
            WITH prior_reset AS (
                SELECT RSO_PRDCD, SUM(RSO_QTYRESET) AS QTY1
                FROM TBTR_RESET_SOIC
                WHERE RSO_TGLSO::date >= ?::date - INTERVAL '1 year'
                    AND RSO_TGLSO::date < ?::date
                GROUP BY RSO_PRDCD
            ),
            so_stock AS (
                SELECT
                    opname.SOP_PRDCD,
                    CASE
                        WHEN COALESCE(location.QTY, 0) > 0
                            THEN COALESCE(location.QTY, 0) - COALESCE(opname.SOP_QTYLPP, 0)
                        ELSE COALESCE(location.QTY, 0)
                            + COALESCE(opname.SOP_QTYSO, 0)
                            - COALESCE(opname.SOP_QTYLPP, 0)
                    END AS SEL
                FROM TBTR_BA_STOCKOPNAME AS opname
                LEFT JOIN (
                    SELECT LSI_PRDCD, SUM(LSI_QTY) AS QTY
                    FROM TBTR_LOKASI_SO_EY
                    GROUP BY LSI_PRDCD
                ) AS location ON location.LSI_PRDCD = opname.SOP_PRDCD
                WHERE opname.SOP_TGLSO::date >= '2025-01-01'
                    AND opname.SOP_LOKASI = '01'
            )
            SELECT
                reset.RSO_PRDCD AS PLU,
                product.PRD_DESKRIPSIPANJANG AS DESK,
                product.PRD_FRAC AS FRAC,
                flag.KET,
                reset.RSO_QTYSO + reset.RSO_QTYTRANSIT AS SO,
                reset.RSO_QTYLPP AS LPP,
                reset.RSO_QTYADJUST AS ADJ,
                reset.RSO_AVGCOSTRESET AS ACOST,
                COALESCE(prior_reset.QTY1, 0) AS QTY1,
                reset.RSO_QTYRESET AS SEL,
                SUM(reset.RSO_QTYRESET * reset.RSO_AVGCOSTRESET) AS TOTAL,
                stock.ST_SALDOAKHIR AS RETUR,
                COALESCE(prior_reset.QTY1, 0) + reset.RSO_QTYRESET AS TTLSOICSBL,
                CASE
                    WHEN COALESCE(prior_reset.QTY1, 0) > 0 AND reset.RSO_QTYRESET > 0
                        THEN 'SEBELUMNYA PLUS ' || prior_reset.QTY1 || ' PCS, PLUS LAGI ' || reset.RSO_QTYRESET || ' PCS'
                    WHEN COALESCE(prior_reset.QTY1, 0) < 0 AND reset.RSO_QTYRESET < 0
                        THEN 'SEBELUMNYA MINUS ' || prior_reset.QTY1 || ' PCS, MINUS LAGI ' || reset.RSO_QTYRESET || ' PCS'
                    WHEN COALESCE(prior_reset.QTY1, 0) < 0 AND reset.RSO_QTYRESET > 0
                        THEN 'SEBELUMNYA MINUS ' || prior_reset.QTY1 || ' PCS, SEKARANG PLUS ' || reset.RSO_QTYRESET || ' PCS'
                    WHEN COALESCE(prior_reset.QTY1, 0) > 0 AND reset.RSO_QTYRESET < 0
                        THEN 'SEBELUMNYA PLUS ' || prior_reset.QTY1 || ' PCS, SEKARANG MINUS ' || reset.RSO_QTYRESET || ' PCS'
                    WHEN COALESCE(prior_reset.QTY1, 0) > 0 AND reset.RSO_QTYRESET = 0
                        THEN 'SEBELUMNYA PLUS ' || prior_reset.QTY1 || ' PCS, SEKARANG KLOP'
                    WHEN COALESCE(prior_reset.QTY1, 0) < 0 AND reset.RSO_QTYRESET = 0
                        THEN 'SEBELUMNYA MINUS ' || prior_reset.QTY1 || ' PCS, SEKARANG KLOP'
                    WHEN COALESCE(prior_reset.QTY1, 0) = 0 AND reset.RSO_QTYRESET > 0
                        THEN 'SEBELUMNYA KLOP, SEKARANG PLUS ' || reset.RSO_QTYRESET || ' PCS'
                    WHEN COALESCE(prior_reset.QTY1, 0) = 0 AND reset.RSO_QTYRESET < 0
                        THEN 'SEBELUMNYA KLOP, SEKARANG MINUS ' || reset.RSO_QTYRESET || ' PCS'
                    WHEN COALESCE(prior_reset.QTY1, 0) = 0 AND reset.RSO_QTYRESET = 0 THEN 'KLOP'
                    ELSE 'KLOP'
                END AS KETSO,
                so_stock.SEL AS SOSIS
            FROM TBTR_RESET_SOIC AS reset
            LEFT JOIN TBMASTER_PRODMAST AS product ON product.PRD_PRDCD = reset.RSO_PRDCD
            LEFT JOIN TBMASTER_STOCK AS stock
                ON stock.ST_PRDCD = reset.RSO_PRDCD AND stock.ST_LOKASI = '02'
            LEFT JOIN tmp.WSN_FLAG AS flag ON flag.PLUF = reset.RSO_PRDCD
            LEFT JOIN prior_reset ON prior_reset.RSO_PRDCD = reset.RSO_PRDCD
            LEFT JOIN so_stock ON so_stock.SOP_PRDCD = reset.RSO_PRDCD
            WHERE reset.RSO_TGLSO::date = ?::date
            GROUP BY
                reset.RSO_PRDCD,
                product.PRD_DESKRIPSIPANJANG,
                product.PRD_FRAC,
                flag.KET,
                reset.RSO_QTYSO,
                reset.RSO_QTYTRANSIT,
                reset.RSO_QTYLPP,
                reset.RSO_QTYADJUST,
                reset.RSO_AVGCOSTRESET,
                prior_reset.QTY1,
                reset.RSO_QTYRESET,
                stock.ST_SALDOAKHIR,
                so_stock.SEL
            ORDER BY TOTAL DESC
            SQL;

        return DB::connection()->select($sql, [$date, $date, $date]);
    }

    /**
     * @return array{
     *     summary: \stdClass|null,
     *     plus: array<int, \stdClass>,
     *     minus: array<int, \stdClass>
     * }
     */
    public static function printReport(string $date): array
    {
        $summarySql = <<<'SQL'
            SELECT
                RSO_KODEIGR,
                TO_CHAR(RSO_TGLSO::date, 'DD') AS TGL,
                COUNT(RSO_KODESO) AS KODE,
                SUM(RSO_QTYRESET * RSO_AVGCOSTRESET) AS TOTAL,
                COUNT(*) FILTER (WHERE RSO_QTYRESET <> 0) AS SELISIH
            FROM TBTR_RESET_SOIC
            WHERE RSO_TGLSO::date = ?::date
            GROUP BY RSO_KODEIGR, RSO_TGLSO::date
            SQL;
        $itemsSql = <<<'SQL'
            SELECT
                reset.RSO_PRDCD,
                product.PRD_DESKRIPSIPANJANG,
                SUM(reset.RSO_QTYRESET) AS SEL
            FROM TBTR_RESET_SOIC AS reset
            LEFT JOIN TBMASTER_PRODMAST AS product ON product.PRD_PRDCD = reset.RSO_PRDCD
            WHERE reset.RSO_TGLSO::date = ?::date
            GROUP BY reset.RSO_PRDCD, product.PRD_DESKRIPSIPANJANG
            HAVING SUM(reset.RSO_QTYRESET) %s 0
            ORDER BY SUM(reset.RSO_QTYRESET * reset.RSO_AVGCOSTRESET) %s
            LIMIT 5
            SQL;
        $summaryRows = DB::connection()->select($summarySql, [$date]);

        return [
            'summary' => $summaryRows[0] ?? null,
            'plus' => DB::connection()->select(sprintf($itemsSql, '>', 'DESC'), [$date]),
            'minus' => DB::connection()->select(sprintf($itemsSql, '<', 'ASC'), [$date]),
        ];
    }

    /**
     * @return array<int, \stdClass>
     */
    public static function recapRows(int $year): array
    {
        $monthColumns = [];

        for ($month = 1; $month <= 12; $month++) {
            $monthKey = str_pad((string) $month, 2, '0', STR_PAD_LEFT);
            $monthColumns[] = "SUM(CASE WHEN EXTRACT(MONTH FROM RSO_TGLSO) = {$month} THEN QTY END) AS \"{$monthKey}_QTY\"";
            $monthColumns[] = "SUM(CASE WHEN EXTRACT(MONTH FROM RSO_TGLSO) = {$month} THEN QTY * ACOST END) AS \"{$monthKey}_RPH\"";
        }

        $sql = '
            WITH SourceData AS (
                SELECT
                    product.PRD_KODEDIVISI AS DIV,
                    reset.RSO_PRDCD AS PLU,
                    product.PRD_DESKRIPSIPANJANG AS DESK,
                    reset.RSO_TGLSO,
                    SUM(reset.RSO_QTYRESET) AS QTY,
                    reset.RSO_AVGCOSTRESET AS ACOST
                FROM TBTR_RESET_SOIC AS reset
                LEFT JOIN TBMASTER_PRODMAST AS product ON product.PRD_PRDCD = reset.RSO_PRDCD
                WHERE reset.RSO_TGLSO >= make_date(?, 1, 1)
                    AND reset.RSO_TGLSO < make_date(? + 1, 1, 1)
                GROUP BY product.PRD_KODEDIVISI, reset.RSO_PRDCD,
                    product.PRD_DESKRIPSIPANJANG, reset.RSO_TGLSO, reset.RSO_AVGCOSTRESET
            )
            SELECT DIV, PLU, DESK, '.implode(', ', $monthColumns).',
                SUM(QTY) AS TTL_QTY, SUM(QTY * ACOST) AS TTL_RPH
            FROM SourceData
            GROUP BY DIV, PLU, DESK
            ORDER BY DIV, PLU
        ';

        return DB::connection()->select($sql, [$year, $year]);
    }

    /**
     * @return array<int, \stdClass>
     */
    public static function locationRacks(): array
    {
        $sql = <<<'SQL'
            SELECT DISTINCT LKS_KODERAK AS RAK
            FROM TBMASTER_LOKASI
            WHERE LKS_PRDCD IN (
                SELECT TEMP_PLU
                FROM TBTR_TEMPSO
                WHERE TEMP_CREATE_DT::date = CURRENT_DATE
            )
            ORDER BY LKS_KODERAK
            SQL;

        return DB::connection()->select($sql);
    }
}
