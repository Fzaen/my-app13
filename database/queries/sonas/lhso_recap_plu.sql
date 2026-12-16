WITH current_planogram AS (
    SELECT lso_prdcd, SUM(lso_qty) AS qtyso
    FROM tbtr_lokasi_so
    WHERE lso_tglso >= CURRENT_DATE
      AND lso_tglso < CURRENT_DATE + INTERVAL '1 day'
      AND lso_lokasi = '01'
    GROUP BY lso_prdcd
),
phase_history AS (
    SELECT
        lso_prdcd,
        SUM(CASE WHEN lso_flagtahap = '01' THEN lso_qty END) AS awal,
        SUM(CASE WHEN lso_flagtahap = '02' THEN lso_qty END) AS lhso01,
        SUM(CASE WHEN lso_flagtahap = '03' THEN lso_qty END) AS lhso02,
        SUM(CASE WHEN lso_flagtahap = '04' THEN lso_qty END) AS lhso03,
        SUM(CASE WHEN lso_flagtahap = '05' THEN lso_qty END) AS lhso04
    FROM tbhistory_lhso_sonas
    WHERE lso_tglso >= CURRENT_DATE
      AND lso_tglso < CURRENT_DATE + INTERVAL '1 day'
      AND lso_lokasi = '01'
      AND lso_flagtahap IN ('01', '02', '03', '04', '05')
    GROUP BY lso_prdcd
)
SELECT
    stock.st_prdcd AS plu,
    product.prd_deskripsipanjang AS desk,
    product.prd_frac AS frac,
    stock.st_avgcost AS acost,
    phase_history.awal,
    phase_history.lhso01,
    phase_history.lhso02,
    phase_history.lhso03,
    phase_history.lhso04,
    current_planogram.qtyso,
    stock.st_saldoakhir AS lpp,
    current_planogram.qtyso - stock.st_saldoakhir AS qtysel,
    ROUND((current_planogram.qtyso * stock.st_avgcost)::numeric, 0) AS rphplano,
    ROUND((stock.st_saldoakhir * stock.st_avgcost)::numeric, 0) AS rphlpp,
    ROUND(((current_planogram.qtyso - stock.st_saldoakhir) * stock.st_avgcost)::numeric, 0) AS rphsel
FROM tbmaster_stock AS stock
LEFT JOIN tbmaster_prodmast AS product
    ON product.prd_prdcd = stock.st_prdcd
LEFT JOIN current_planogram
    ON current_planogram.lso_prdcd = stock.st_prdcd
LEFT JOIN phase_history
    ON phase_history.lso_prdcd = stock.st_prdcd
WHERE stock.st_lokasi = '01'
  AND stock.st_saldoakhir <> 0
ORDER BY stock.st_prdcd;
