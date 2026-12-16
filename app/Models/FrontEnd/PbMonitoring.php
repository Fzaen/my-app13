<?php

namespace App\Models\FrontEnd;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

class PbMonitoring extends Model
{
    private const QUERY = <<<'SQL'
        WITH
        sales_base (
            plu_grp,
            bln,
            tgl_trx,
            member_bln,
            qty_item
        ) AS (
            SELECT
                SUBSTR(tj.trjd_prdcd, 1, 6) || '0',
                TO_CHAR(tj.trjd_transactiondate, 'MMYY'),
                tj.trjd_transactiondate::DATE,
                TO_CHAR(tj.trjd_transactiondate, 'MMYY') || tj.trjd_cus_kodemember,
                CASE
                    WHEN tj.trjd_transactiontype = 'S' THEN
                        CASE
                            WHEN tp.prd_unit = 'KG' THEN (tj.trjd_quantity / 1000.0)
                            ELSE (tj.trjd_quantity * COALESCE(tp.prd_frac, 1))
                        END
                    ELSE
                        CASE
                            WHEN tp.prd_unit = 'KG' THEN (tj.trjd_quantity / 1000.0)
                            ELSE (tj.trjd_quantity * COALESCE(tp.prd_frac, 1))
                        END * -1
                END::NUMERIC
            FROM tbtr_jualdetail tj
            JOIN tbmaster_prodmast tp ON tp.prd_prdcd = tj.trjd_prdcd
            WHERE tj.trjd_transactiondate >= (DATE_TRUNC('month', CURRENT_DATE) - INTERVAL '12 months')
              AND tj.trjd_transactiondate < (DATE_TRUNC('month', CURRENT_DATE) + INTERVAL '1 month')
        ),
        sales_plu (
            plu_grp,
            avgqty_cm,
            avgmm_cm,
            avgqty_3month,
            avgmm_3month,
            avgqty_6month,
            avgmm_6month
        ) AS (
            SELECT
                plu_grp,
                SUM(qty_item) FILTER (
                    WHERE tgl_trx >= DATE_TRUNC('month', CURRENT_DATE)::DATE
                      AND tgl_trx < (DATE_TRUNC('month', CURRENT_DATE) + INTERVAL '1 month')::DATE
                ) / NULLIF(COUNT(DISTINCT tgl_trx) FILTER (
                    WHERE tgl_trx >= DATE_TRUNC('month', CURRENT_DATE)::DATE
                      AND tgl_trx < (DATE_TRUNC('month', CURRENT_DATE) + INTERVAL '1 month')::DATE
                ), 0),
                COUNT(DISTINCT member_bln) FILTER (
                    WHERE tgl_trx >= DATE_TRUNC('month', CURRENT_DATE)::DATE
                      AND tgl_trx < (DATE_TRUNC('month', CURRENT_DATE) + INTERVAL '1 month')::DATE
                )::NUMERIC / NULLIF(COUNT(DISTINCT tgl_trx) FILTER (
                    WHERE tgl_trx >= DATE_TRUNC('month', CURRENT_DATE)::DATE
                      AND tgl_trx < (DATE_TRUNC('month', CURRENT_DATE) + INTERVAL '1 month')::DATE
                ), 0),
                SUM(qty_item) FILTER (
                    WHERE tgl_trx >= (DATE_TRUNC('month', CURRENT_DATE) - INTERVAL '3 months')::DATE
                      AND tgl_trx < (DATE_TRUNC('month', CURRENT_DATE) + INTERVAL '1 month')::DATE
                ) / NULLIF(COUNT(DISTINCT tgl_trx) FILTER (
                    WHERE tgl_trx >= (DATE_TRUNC('month', CURRENT_DATE) - INTERVAL '3 months')::DATE
                      AND tgl_trx < (DATE_TRUNC('month', CURRENT_DATE) + INTERVAL '1 month')::DATE
                ), 0),
                COUNT(DISTINCT member_bln) FILTER (
                    WHERE tgl_trx >= (DATE_TRUNC('month', CURRENT_DATE) - INTERVAL '3 months')::DATE
                      AND tgl_trx < (DATE_TRUNC('month', CURRENT_DATE) + INTERVAL '1 month')::DATE
                )::NUMERIC / NULLIF(COUNT(DISTINCT tgl_trx) FILTER (
                    WHERE tgl_trx >= (DATE_TRUNC('month', CURRENT_DATE) - INTERVAL '3 months')::DATE
                      AND tgl_trx < (DATE_TRUNC('month', CURRENT_DATE) + INTERVAL '1 month')::DATE
                ), 0),
                SUM(qty_item) FILTER (
                    WHERE tgl_trx >= (DATE_TRUNC('month', CURRENT_DATE) - INTERVAL '6 months')::DATE
                      AND tgl_trx < (DATE_TRUNC('month', CURRENT_DATE) + INTERVAL '1 month')::DATE
                ) / NULLIF(COUNT(DISTINCT tgl_trx) FILTER (
                    WHERE tgl_trx >= (DATE_TRUNC('month', CURRENT_DATE) - INTERVAL '6 months')::DATE
                      AND tgl_trx < (DATE_TRUNC('month', CURRENT_DATE) + INTERVAL '1 month')::DATE
                ), 0),
                COUNT(DISTINCT member_bln) FILTER (
                    WHERE tgl_trx >= (DATE_TRUNC('month', CURRENT_DATE) - INTERVAL '6 months')::DATE
                      AND tgl_trx < (DATE_TRUNC('month', CURRENT_DATE) + INTERVAL '1 month')::DATE
                )::NUMERIC / NULLIF(COUNT(DISTINCT tgl_trx) FILTER (
                    WHERE tgl_trx >= (DATE_TRUNC('month', CURRENT_DATE) - INTERVAL '6 months')::DATE
                      AND tgl_trx < (DATE_TRUNC('month', CURRENT_DATE) + INTERVAL '1 month')::DATE
                ), 0)
            FROM sales_base
            GROUP BY plu_grp
        ),
        monthly_rank (
            plu_grp,
            bln,
            total_qty_bln,
            avgqty_bln,
            avgmm_bln,
            rn
        ) AS (
            SELECT
                plu_grp,
                bln,
                SUM(qty_item),
                SUM(qty_item) / NULLIF(COUNT(DISTINCT tgl_trx), 0),
                COUNT(DISTINCT member_bln)::NUMERIC / NULLIF(COUNT(DISTINCT tgl_trx), 0),
                ROW_NUMBER() OVER (PARTITION BY plu_grp ORDER BY SUM(qty_item) DESC)
            FROM sales_base
            GROUP BY plu_grp, bln
        ),
        stock_01 AS (
            SELECT DISTINCT ON (st_prdcd)
                st_prdcd,
                st_saldoakhir
            FROM tbmaster_stock
            WHERE st_lokasi = '01'
            ORDER BY st_prdcd
        ),
        raw_calc AS (
            SELECT
                (
                    SELECT td.dep_namadepartement
                    FROM tbmaster_departement td
                    WHERE td.dep_kodedepartement = tp.prd_kodedepartement
                    LIMIT 1
                ) AS namadept,
                tp.prd_prdcd AS plu,
                tp.prd_deskripsipanjang AS desk,
                tp.prd_frac AS frac,
                tp.prd_kodetag AS tagigr,
                s01.st_saldoakhir::NUMERIC / NULLIF(tp.prd_frac, 0) AS stockctn_raw,
                COALESCE(po.poout, 0)::NUMERIC / NULLIF(tp.prd_frac, 0) AS poout_raw,
                sp.avgqty_6month / NULLIF(tp.prd_frac, 0) AS avgqty_6month_raw,
                sp.avgqty_3month / NULLIF(tp.prd_frac, 0) AS avgqty_3month_raw,
                sp.avgqty_cm / NULLIF(tp.prd_frac, 0) AS avgqty_cm_raw,
                sp.avgmm_6month AS avgmm_6month_raw,
                sp.avgmm_3month AS avgmm_3month_raw,
                sp.avgmm_cm AS avgmm_cm_raw,
                mr.bln,
                mr.total_qty_bln AS total_qty_bln_raw,
                mr.avgqty_bln / NULLIF(tp.prd_frac, 0) AS avgqty_bln_raw,
                mr.avgmm_bln AS avgmm_bln_raw,
                sup.kodesupp,
                sup.supplier,
                dsi.dsi_hari
            FROM tbmaster_prodmast tp
            LEFT JOIN tmp.dsi dsi ON dsi.dsi_prdcd = tp.prd_prdcd
            LEFT JOIN (
                SELECT
                    hgb_prdcd,
                    hgb_kodesupplier AS kodesupp,
                    sup_namasupplier AS supplier
                FROM tbmaster_hargabeli
                LEFT JOIN tbmaster_supplier
                    ON hgb_kodesupplier = sup_kodesupplier
                WHERE hgb_tipe = '2'
            ) sup ON sup.hgb_prdcd = tp.prd_prdcd
            LEFT JOIN (
                SELECT
                    tpod_prdcd AS pluout,
                    SUM(tpod_qtypo) AS poout
                FROM tbtr_po_d
                JOIN tbtr_po_h ON tpod_nopo = tpoh_nopo
                WHERE (tpod_qtypb = '0' OR tpod_qtypb IS NULL)
                  AND tpoh_tglpo + (tpoh_jwpb || ' days')::INTERVAL >= CURRENT_DATE
                  AND tpoh_recordid IS NULL
                GROUP BY tpod_prdcd
            ) po ON po.pluout = tp.prd_prdcd
            LEFT JOIN stock_01 s01 ON s01.st_prdcd = tp.prd_prdcd
            CROSS JOIN LATERAL (
                SELECT
                    sp_sub.avgqty_cm,
                    sp_sub.avgmm_cm,
                    sp_sub.avgqty_3month,
                    sp_sub.avgmm_3month,
                    sp_sub.avgqty_6month,
                    sp_sub.avgmm_6month
                FROM sales_plu sp_sub
                WHERE sp_sub.plu_grp = SUBSTR(tp.prd_prdcd, 1, 6) || '0'
            ) sp
            CROSS JOIN LATERAL (
                SELECT
                    mr_sub.bln,
                    mr_sub.total_qty_bln,
                    mr_sub.avgqty_bln,
                    mr_sub.avgmm_bln
                FROM monthly_rank mr_sub
                WHERE mr_sub.plu_grp = SUBSTR(tp.prd_prdcd, 1, 6) || '0'
                  AND mr_sub.rn = 1
            ) mr
            WHERE tp.prd_prdcd LIKE '%0'
              AND COALESCE(tp.prd_kodetag, 'B') NOT IN ('H', 'A', 'N', 'O', 'X')
        )
        SELECT
            namadept,
            plu,
            desk,
            frac,
            tagigr,
            ROUND(stockctn_raw, 1) AS stockctn,
            ROUND(poout_raw, 1) AS poout,
            ROUND(avgqty_6month_raw, 1) AS avgqty_6m,
            ROUND(avgqty_3month_raw, 1) AS avgqty_3m,
            ROUND(avgqty_cm_raw, 1) AS avgqty_cm,
            ROUND(avgqty_bln_raw, 1) AS avgqty_max,
            ROUND(avgmm_6month_raw, 1) AS avgmm_6m,
            ROUND(avgmm_3month_raw, 1) AS avgmm_3m,
            ROUND(avgmm_cm_raw, 1) AS avgmm_cm,
            ROUND(avgmm_bln_raw, 1) AS avgmm_max,
            ROUND((stockctn_raw + poout_raw) / NULLIF(avgqty_6month_raw, 0), 1) AS dsi_6m,
            ROUND((stockctn_raw + poout_raw) / NULLIF(avgqty_3month_raw, 0), 1) AS dsi_3m,
            ROUND((stockctn_raw + poout_raw) / NULLIF(avgqty_cm_raw, 0), 1) AS dsi_cm,
            ROUND((stockctn_raw + poout_raw) / avgqty_3month_raw, 0) AS dsistock,
            dsi_hari,
            CASE
                WHEN ROUND((stockctn_raw + poout_raw) / NULLIF(avgqty_3month_raw, 0), 1) < dsi_hari
                    THEN ROUND(
                        (dsi_hari - ROUND((stockctn_raw + poout_raw) / NULLIF(avgqty_3month_raw, 0), 1))
                        * NULLIF(avgqty_3month_raw, 0),
                        0
                    )
                ELSE 0
            END AS saran_order,
            kodesupp,
            supplier
        FROM raw_calc
        SQL;

    /** @return Collection<int, stdClass> */
    public function rows(?string $connectionName = null): Collection
    {
        return collect(DB::connection($connectionName)->select(self::QUERY));
    }
}
