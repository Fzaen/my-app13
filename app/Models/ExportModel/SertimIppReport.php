<?php

namespace App\Models\ExportModel;

use Illuminate\Support\Facades\DB;

class SertimIppReport
{
    /**
     * @return array{
     *     awb: array<int, array<string, mixed>>,
     *     serahTerima: array<int, array<string, mixed>>,
     *     createLogs: array<int, array<string, mixed>>,
     *     handoverLogs: array<int, array<string, mixed>>,
     *     apiLogs: array<int, array<string, mixed>>,
     *     dsp: array<int, array<string, mixed>>
     * }
     */
    public static function emptyResults(): array
    {
        return [
            'awb' => [],
            'serahTerima' => [],
            'createLogs' => [],
            'handoverLogs' => [],
            'apiLogs' => [],
            'dsp' => [],
        ];
    }

    /**
     * @return array{
     *     awb: array<int, array<string, mixed>>,
     *     serahTerima: array<int, array<string, mixed>>,
     *     createLogs: array<int, array<string, mixed>>,
     *     handoverLogs: array<int, array<string, mixed>>,
     *     apiLogs: array<int, array<string, mixed>>,
     *     dsp: array<int, array<string, mixed>>
     * }
     */
    public static function search(string $noTrx): array
    {
        $searchPattern = "%{$noTrx}%";
        $connection = DB::connection();

        return [
            'awb' => self::rows($connection->select(
                'SELECT * FROM TBTR_AWB_IPP WHERE awi_nopb LIKE ?',
                [$searchPattern],
            )),
            'serahTerima' => self::rows($connection->select(
                'SELECT * FROM TBTR_SERAHTERIMA_IPP WHERE sti_noorder LIKE ?',
                [$searchPattern],
            )),
            'createLogs' => self::rows($connection->select(
                <<<'SQL'
                    SELECT
                        nopb,
                        notrans,
                        url,
                        create_dt,
                        p.j ->> 'trxid' AS trxid,
                        p.j ->> 'newtrxid' AS newtrxid,
                        p.j ->> 'codvalue' AS codvalue,
                        p.j ->> 'codpaymentcode' AS codpaymentcode,
                        p.j ->> 'codpaymentdate' AS codpaymentdate,
                        p.j ->> 'flagnonpaid' AS flagnonpaid,
                        r.j ->> 'response_code' AS response_code,
                        r.j ->> 'response_message' AS response_message,
                        r.j #>> '{data,awb_code}' AS awb_code,
                        r.j #>> '{data,cost}' AS cost,
                        r.j #>> '{data,pincode}' AS pincode
                    FROM log_createawb
                    CROSS JOIN LATERAL (
                        SELECT CASE
                            WHEN trim(param) LIKE '{%' THEN trim(param)::jsonb
                        END AS j
                    ) p
                    CROSS JOIN LATERAL (
                        SELECT CASE
                            WHEN trim(response) LIKE '{%' THEN trim(response)::jsonb
                        END AS j
                    ) r
                    WHERE notrans LIKE ?
                    ORDER BY create_dt DESC
                    SQL,
                [$searchPattern],
            )),
            'handoverLogs' => self::rows($connection->select(
                <<<'SQL'
                    SELECT
                        t.pin,
                        t.jenis,
                        t.create_by,
                        t.create_dt,
                        t.payload_json ->> 'TrackTime' AS track_time,
                        t.payload_json ->> 'TrackStatus' AS track_status,
                        t.payload_json ->> 'TrackNumAll' AS track_num_all,
                        t.payload_json ->> 'ReceiverCode' AS receiver_code,
                        t.resp_json ->> 'resultcode' AS result_code,
                        t.resp_json ->> 'message' AS response_message,
                        jsonb_pretty(t.payload_json) AS json_rapi
                    FROM (
                        SELECT
                            pin,
                            jenis,
                            create_by,
                            create_dt,
                            substring(parameter FROM '\{.*\}')::jsonb AS payload_json,
                            CASE
                                WHEN trim(response) LIKE '{%' THEN trim(response)::jsonb
                            END AS resp_json
                        FROM log_serahterima_ipp
                    ) t
                    WHERE EXISTS (
                        SELECT 1
                        FROM tbtr_serahterima_ipp s
                        WHERE s.sti_noorder LIKE ?
                          AND s.sti_tipeproses = 'PICKUP'
                          AND s.sti_pin = 'A'
                          AND s.sti_noserahterima IS NOT NULL
                          AND t.payload_json ->> 'TrackNumAll'
                              LIKE '%' || s.sti_noserahterima || '%'
                    )
                    ORDER BY t.create_dt DESC
                    SQL,
                [$searchPattern],
            )),
            'apiLogs' => self::rows($connection->select(
                <<<'SQL'
                    SELECT
                        ip,
                        kode_igr,
                        nopb,
                        tgl_trans,
                        create_dt,
                        modify_dt,
                        response,
                        p.j ->> 'noawb' AS noawb,
                        p.j ->> 'container' AS container,
                        p.j ->> 'nama_penerima' AS nama_penerima,
                        p.j ->> 'nik_driver' AS nik_driver,
                        p.j ->> 'nama_driver' AS nama_driver,
                        p.j ->> 'nohp_driver' AS nohp_driver,
                        p.j ->> 'nomobil' AS nomobil,
                        p.j ->> 'tgl_sertim_kordel' AS tgl_sertim_kordel
                    FROM logssertimipp_api
                    CROSS JOIN LATERAL (
                        SELECT CASE
                            WHEN trim(params) LIKE '{%' THEN trim(params)::jsonb
                        END AS j
                    ) p
                    WHERE nopb LIKE ?
                    ORDER BY create_dt DESC
                    SQL,
                [$searchPattern],
            )),
            'dsp' => self::rows($connection->select(
                'SELECT * FROM Tbtr_dsp_spi WHERE DSP_NOPB LIKE ?',
                [$searchPattern],
            )),
        ];
    }

    /**
     * @param  array<int, object>  $rows
     * @return array<int, array<string, mixed>>
     */
    private static function rows(array $rows): array
    {
        return array_map(static fn (object $row): array => (array) $row, $rows);
    }
}
