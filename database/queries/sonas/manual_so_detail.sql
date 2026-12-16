WITH planogram AS (
    SELECT lks_prdcd, SUM(lks_qty) AS plano
    FROM tbmaster_lokasi
    WHERE lks_koderak NOT IN ('P01', 'HDH')
      AND lks_prdcd IS NOT NULL
    GROUP BY lks_prdcd
),
report_products AS (
    SELECT
        product.prd_prdcd AS plu,
        stock.st_avgcost AS acost,
        stock.st_saldoakhir AS lpp,
        planogram.plano
    FROM tbmaster_prodmast AS product
    LEFT JOIN tbmaster_stock AS stock
        ON stock.st_prdcd = product.prd_prdcd
       AND stock.st_lokasi = '01'
    LEFT JOIN planogram
        ON planogram.lks_prdcd = product.prd_prdcd
    WHERE product.prd_prdcd LIKE '%0'
      AND product.prd_recordid IS NULL
)
SELECT
    location.lks_koderak || '.' || location.lks_kodesubrak || '.' ||
        location.lks_tiperak || '.' || location.lks_shelvingrak || '.' ||
        location.lks_nourut AS location,
    location.lks_tiperak AS location_type,
    location.lks_prdcd AS plu,
    product.prd_deskripsipanjang AS desk,
    product.prd_frac AS frac,
    report_products.acost,
    report_products.lpp,
    report_products.plano,
    report_products.plano - report_products.lpp AS sel,
    (report_products.plano - report_products.lpp) * report_products.acost AS selrph,
    location.lks_qty AS lks_qty,
    location.lks_modify_dt AS jamso,
    location.lks_modify_by AS so_user,
    CASE
        WHEN location.lks_modify_dt > ?::timestamp THEN 'SUDAH'
        ELSE 'BELUM'
    END AS so_status
FROM tbmaster_lokasi AS location
LEFT JOIN tbmaster_prodmast AS product
    ON product.prd_prdcd = location.lks_prdcd
LEFT JOIN report_products
    ON report_products.plu = location.lks_prdcd
WHERE location.lks_koderak NOT IN ('P01', 'HDH')
  AND location.lks_prdcd IS NOT NULL
ORDER BY location;
