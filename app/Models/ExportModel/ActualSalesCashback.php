<?php

namespace App\Models\ExportModel;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

class ActualSalesCashback
{
    private const SUMMARY_QUERY = <<<'SQL'
        SELECT
            pk.kode_member,
            pk.tglpb,
            pk.nopb,
            pk.pbstruk,
            pk.tgl_trans,
            COALESCE(pk.total_cborder_klikigr, 0) AS total_cborder_klikigr,
            COALESCE(pk.total_cbreal_klikigr, 0) AS total_cbreal_klikigr,
            COALESCE(mh.total_cbmpromosi, 0) AS total_cbmpromosi,
            COALESCE(ttp.total_cb_promosi, 0) AS total_cb_promosi,
            COALESCE(mh.total_qtymcb, 0) AS total_qtymcb,
            CASE
                WHEN COALESCE(pk.total_cbreal_klikigr, 0) = COALESCE(mh.total_cbmpromosi, 0)
                    AND COALESCE(mh.total_cbmpromosi, 0) = COALESCE(ttp.total_cb_promosi, 0)
                    THEN 'SEMUA SAMA'
                WHEN COALESCE(pk.total_cbreal_klikigr, 0) <> COALESCE(mh.total_cbmpromosi, 0)
                    AND COALESCE(mh.total_cbmpromosi, 0) = COALESCE(ttp.total_cb_promosi, 0)
                    THEN 'CBREAL BERBEDA SENDIRI'
                WHEN COALESCE(mh.total_cbmpromosi, 0) <> COALESCE(pk.total_cbreal_klikigr, 0)
                    AND COALESCE(pk.total_cbreal_klikigr, 0) = COALESCE(ttp.total_cb_promosi, 0)
                    THEN 'CBMPROMOSI BERBEDA SENDIRI'
                WHEN COALESCE(ttp.total_cb_promosi, 0) <> COALESCE(pk.total_cbreal_klikigr, 0)
                    AND COALESCE(pk.total_cbreal_klikigr, 0) = COALESCE(mh.total_cbmpromosi, 0)
                    THEN 'CBPROMOSI BERBEDA SENDIRI'
                ELSE 'SEMUA BERBEDA'
            END AS status_perbandingan_total,
            COALESCE(pk.pbstruk, '') || '|'
                || COALESCE(pk.kode_member, '') || '|'
                || COALESCE(pk.tgl_trans::TEXT, '') AS row_key
        FROM (
            SELECT
                kode_member,
                obi_tglpb::DATE AS tglpb,
                SPLIT_PART(no_pb, '/', 1) AS nopb,
                TO_CHAR(obi_tglstruk::DATE, 'YYYYMMDD')
                    || obi_kdstation
                    || obi_cashierid
                    || obi_nostruk
                    || obi_tipe AS pbstruk,
                tgl_trans,
                SUM(cashback_order) AS total_cborder_klikigr,
                SUM(cashback_real) AS total_cbreal_klikigr
            FROM promo_klikigr
            LEFT JOIN tbtr_obi_h ON obi_nopb = no_pb
            WHERE obi_tglstruk >= ?
              AND obi_tglstruk < ?
              AND tipe_promo = 'CASHBACK'
            GROUP BY
                kode_member,
                obi_tglpb::DATE,
                SPLIT_PART(no_pb, '/', 1),
                TO_CHAR(obi_tglstruk::DATE, 'YYYYMMDD')
                    || obi_kdstation
                    || obi_cashierid
                    || obi_nostruk
                    || obi_tipe,
                tgl_trans
        ) AS pk
        LEFT JOIN (
            SELECT
                TO_CHAR(tgl_trans::DATE, 'YYYYMMDD')
                    || kode_station
                    || create_by
                    || trans_no
                    || tipe AS struk_mpromo,
                SUM(qty) AS total_qtymcb,
                SUM(cashback) AS total_cbmpromosi
            FROM m_promosi_h
            WHERE tgl_trans >= ?
              AND tgl_trans < ?
            GROUP BY
                TO_CHAR(tgl_trans::DATE, 'YYYYMMDD')
                    || kode_station
                    || create_by
                    || trans_no
                    || tipe
        ) AS mh ON pk.pbstruk = mh.struk_mpromo
        LEFT JOIN (
            SELECT
                TO_CHAR(trp_transactiondate::DATE, 'YYYYMMDD')
                    || trp_cashierstation
                    || trp_cashierid
                    || trp_transactionno
                    || trp_transactiontype AS trxpromosi,
                SUM(trp_cashback) AS total_cb_promosi
            FROM tbtr_transaksi_promosi
            WHERE trp_transactiondate >= ?
              AND trp_transactiondate < ?
            GROUP BY
                TO_CHAR(trp_transactiondate::DATE, 'YYYYMMDD')
                    || trp_cashierstation
                    || trp_cashierid
                    || trp_transactionno
                    || trp_transactiontype
        ) AS ttp ON ttp.trxpromosi = pk.pbstruk
        SQL;

    private const DETAIL_QUERY = <<<'SQL'
        SELECT
            pk.kode_member,
            pk.tglpb,
            pk.nopb,
            pk.pbstruk,
            pk.tgl_trans,
            pk.kode_promo,
            COALESCE(pk.cborder_klikigr, 0) AS cborder_klikigr,
            COALESCE(pk.cbreal_klikigr, 0) AS cbreal_klikigr,
            COALESCE(mh.cashback, 0) AS cbmpromosi,
            COALESCE(ttp.cb_promosi, 0) AS cb_promosi,
            COALESCE(mh.qty, 0) AS qtymcb,
            CASE
                WHEN COALESCE(pk.cbreal_klikigr, 0) = COALESCE(mh.cashback, 0)
                    AND COALESCE(mh.cashback, 0) = COALESCE(ttp.cb_promosi, 0)
                    THEN 'SEMUA SAMA'
                WHEN COALESCE(pk.cbreal_klikigr, 0) <> COALESCE(mh.cashback, 0)
                    AND COALESCE(mh.cashback, 0) = COALESCE(ttp.cb_promosi, 0)
                    THEN 'CBREAL BERBEDA SENDIRI'
                WHEN COALESCE(mh.cashback, 0) <> COALESCE(pk.cbreal_klikigr, 0)
                    AND COALESCE(pk.cbreal_klikigr, 0) = COALESCE(ttp.cb_promosi, 0)
                    THEN 'CBMPROMOSI BERBEDA SENDIRI'
                WHEN COALESCE(ttp.cb_promosi, 0) <> COALESCE(pk.cbreal_klikigr, 0)
                    AND COALESCE(pk.cbreal_klikigr, 0) = COALESCE(mh.cashback, 0)
                    THEN 'CBPROMOSI BERBEDA SENDIRI'
                ELSE 'SEMUA BERBEDA'
            END AS status_perbandingan
        FROM (
            SELECT
                kode_member,
                obi_tglpb::DATE AS tglpb,
                SPLIT_PART(no_pb, '/', 1) AS nopb,
                TO_CHAR(obi_tglstruk::DATE, 'YYYYMMDD')
                    || obi_kdstation
                    || obi_cashierid
                    || obi_nostruk
                    || obi_tipe AS pbstruk,
                tgl_trans,
                kode_promo,
                id_tipe,
                tipe_promo,
                SUM(cashback_order) AS cborder_klikigr,
                SUM(cashback_real) AS cbreal_klikigr
            FROM promo_klikigr
            LEFT JOIN tbtr_obi_h ON obi_nopb = no_pb
            WHERE obi_tglstruk >= ?
              AND obi_tglstruk < ?
              AND TO_CHAR(obi_tglstruk::DATE, 'YYYYMMDD')
                    || obi_kdstation
                    || obi_cashierid
                    || obi_nostruk
                    || obi_tipe = ?
              AND tipe_promo = 'CASHBACK'
            GROUP BY
                kode_member,
                SPLIT_PART(no_pb, '/', 1),
                obi_tglpb::DATE,
                no_trans,
                tgl_trans,
                kode_promo,
                id_tipe,
                tipe_promo,
                TO_CHAR(obi_tglstruk::DATE, 'YYYYMMDD')
                    || obi_kdstation
                    || obi_cashierid
                    || obi_nostruk
                    || obi_tipe
        ) AS pk
        LEFT JOIN (
            SELECT
                kd_member,
                kd_promosi,
                TO_CHAR(tgl_trans::DATE, 'YYYYMMDD')
                    || kode_station
                    || create_by
                    || trans_no
                    || tipe AS struk_mpromo,
                qty,
                cashback
            FROM m_promosi_h
            WHERE tgl_trans >= ?
              AND tgl_trans < ?
              AND TO_CHAR(tgl_trans::DATE, 'YYYYMMDD')
                    || kode_station
                    || create_by
                    || trans_no
                    || tipe = ?
        ) AS mh ON pk.pbstruk = mh.struk_mpromo AND pk.kode_promo = mh.kd_promosi
        LEFT JOIN (
            SELECT
                trp_kodemember,
                TO_CHAR(trp_transactiondate::DATE, 'YYYYMMDD')
                    || trp_cashierstation
                    || trp_cashierid
                    || trp_transactionno
                    || trp_transactiontype AS trxpromosi,
                trp_kodepromosi,
                SUM(trp_cashback) AS cb_promosi
            FROM tbtr_transaksi_promosi
            WHERE trp_transactiondate >= ?
              AND trp_transactiondate < ?
              AND TO_CHAR(trp_transactiondate::DATE, 'YYYYMMDD')
                    || trp_cashierstation
                    || trp_cashierid
                    || trp_transactionno
                    || trp_transactiontype = ?
            GROUP BY
                trp_kodemember,
                TO_CHAR(trp_transactiondate::DATE, 'YYYYMMDD')
                    || trp_cashierstation
                    || trp_cashierid
                    || trp_transactionno
                    || trp_transactiontype,
                trp_kodepromosi
        ) AS ttp ON ttp.trxpromosi = pk.pbstruk AND pk.kode_promo = ttp.trp_kodepromosi
        SQL;

    /**
     * @return Collection<int, stdClass>
     */
    public function summaryRows(string $date, ?string $connectionName = null): Collection
    {
        $nextDate = CarbonImmutable::parse($date)->addDay()->toDateString();

        return collect(DB::connection($connectionName)->select(
            self::SUMMARY_QUERY,
            [$date, $nextDate, $date, $nextDate, $date, $nextDate],
        ));
    }

    /**
     * @return Collection<int, stdClass>
     */
    public function detailRows(string $date, string $pbstruk, ?string $connectionName = null): Collection
    {
        $nextDate = CarbonImmutable::parse($date)->addDay()->toDateString();
        $bindings = [
            $date,
            $nextDate,
            $pbstruk,
            $date,
            $nextDate,
            $pbstruk,
            $date,
            $nextDate,
            $pbstruk,
        ];

        return collect(DB::connection($connectionName)->select(self::DETAIL_QUERY, $bindings));
    }
}
