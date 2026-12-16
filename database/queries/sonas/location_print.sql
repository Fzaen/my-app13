WITH current_stage AS (
    SELECT MAX(lso_flagtahap) AS stage
    FROM tbhistory_lhso_sonas
    WHERE lso_tglso >= CURRENT_DATE
      AND lso_tglso < CURRENT_DATE + INTERVAL '1 day'
),
limited_locations AS (
    SELECT
        lso_koderak AS rak,
        lso_kodesubrak AS subrak,
        COUNT(lso_prdcd) AS plu
    FROM tbtr_lokasi_so
    WHERE lso_lokasi = '01'
      AND lso_flaglimit = 'Y'
    GROUP BY lso_koderak, lso_kodesubrak
)
SELECT limited_locations.rak, limited_locations.subrak, limited_locations.plu, current_stage.stage
FROM limited_locations
CROSS JOIN current_stage
ORDER BY limited_locations.rak, limited_locations.subrak;
