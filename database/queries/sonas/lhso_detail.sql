WITH stage_by_site AS (
    SELECT
        lso_kodeigr,
        MAX(lso_flagtahap) AS max_flag
    FROM tbhistory_lhso_sonas
    WHERE lso_tglso >= CURRENT_DATE
      AND lso_tglso < CURRENT_DATE + INTERVAL '1 day'
    GROUP BY lso_kodeigr
),
phase_history AS (
    SELECT
        lso_koderak,
        lso_kodesubrak,
        lso_tiperak,
        lso_shelvingrak,
        lso_nourut,
        lso_prdcd,
        MAX(CASE WHEN lso_flagtahap = '01' THEN lso_qty END) AS qty01,
        MAX(CASE WHEN lso_flagtahap = '02' THEN lso_qty END) AS qty02,
        MAX(CASE WHEN lso_flagtahap = '03' THEN lso_qty END) AS qty03,
        MAX(CASE WHEN lso_flagtahap = '04' THEN lso_qty END) AS qty04,
        MAX(CASE WHEN lso_flagtahap = '05' THEN lso_qty END) AS qty05
    FROM tbhistory_lhso_sonas
    WHERE lso_tglso >= CURRENT_DATE
      AND lso_tglso < CURRENT_DATE + INTERVAL '1 day'
      AND lso_flagtahap IN ('01', '02', '03', '04', '05')
    GROUP BY
        lso_koderak,
        lso_kodesubrak,
        lso_tiperak,
        lso_shelvingrak,
        lso_nourut,
        lso_prdcd
),
current_planogram AS (
    SELECT lso_prdcd, SUM(lso_qty) AS plano
    FROM tbtr_lokasi_so
    WHERE lso_tglso >= CURRENT_DATE
      AND lso_tglso < CURRENT_DATE + INTERVAL '1 day'
      AND lso_lokasi = '01'
    GROUP BY lso_prdcd
)
SELECT
    location.lso_koderak || '.' || location.lso_kodesubrak || '.' ||
        location.lso_tiperak || '.' || location.lso_shelvingrak || '.' ||
        location.lso_nourut AS location,
    location.lso_tiperak AS location_type,
    location.lso_prdcd AS plu,
    product.prd_deskripsipanjang AS desk,
    product.prd_frac AS frac,
    stock.st_saldoakhir AS lpp,
    current_planogram.plano AS plano,
    current_planogram.plano - stock.st_saldoakhir AS sel_total,
    location.lso_flaglimit AS setlimit,
    stage_by_site.max_flag,
    phase_history.qty01,
    phase_history.qty02,
    phase_history.qty03,
    phase_history.qty04,
    phase_history.qty02 - phase_history.qty01 AS sel01,
    phase_history.qty03 - phase_history.qty02 AS sel02,
    phase_history.qty04 - phase_history.qty03 AS sel03,
    phase_history.qty05 - phase_history.qty04 AS sel04,
    location.lso_qty AS lso_qty,
    CASE stage_by_site.max_flag
        WHEN '01' THEN location.lso_qty - phase_history.qty01
        WHEN '02' THEN location.lso_qty - phase_history.qty02
        WHEN '03' THEN location.lso_qty - phase_history.qty03
        WHEN '04' THEN location.lso_qty - phase_history.qty04
        WHEN '05' THEN location.lso_qty - phase_history.qty05
        ELSE NULL
    END AS selreal,
    location.lso_modify_by AS progress
FROM tbtr_lokasi_so AS location
LEFT JOIN stage_by_site
    ON stage_by_site.lso_kodeigr = location.lso_kodeigr
LEFT JOIN phase_history
    ON phase_history.lso_koderak = location.lso_koderak
   AND phase_history.lso_kodesubrak = location.lso_kodesubrak
   AND phase_history.lso_tiperak = location.lso_tiperak
   AND phase_history.lso_shelvingrak = location.lso_shelvingrak
   AND phase_history.lso_nourut = location.lso_nourut
   AND phase_history.lso_prdcd = location.lso_prdcd
LEFT JOIN tbmaster_prodmast AS product
    ON product.prd_prdcd = location.lso_prdcd
LEFT JOIN tbmaster_stock AS stock
    ON stock.st_prdcd = location.lso_prdcd
   AND stock.st_lokasi = '01'
LEFT JOIN current_planogram
    ON current_planogram.lso_prdcd = location.lso_prdcd
WHERE location.lso_tglso >= CURRENT_DATE
  AND location.lso_tglso < CURRENT_DATE + INTERVAL '1 day'
  /* LIMIT_ONLY_FILTER */
ORDER BY location, progress;
