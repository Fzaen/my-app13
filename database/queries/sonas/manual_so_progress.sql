SELECT
    CASE WHEN lks_tiperak = 'B' THEN 'DISPLAY' ELSE 'STORAGE' END AS location,
    COUNT(*) AS total,
    SUM(CASE WHEN lks_modify_dt > ?::timestamp THEN 1 ELSE 0 END) AS completed,
    ROUND(
        SUM(CASE WHEN lks_modify_dt > ?::timestamp THEN 1 ELSE 0 END)::numeric
            * 100 / NULLIF(COUNT(*), 0),
        2
    ) AS percentage
FROM tbmaster_lokasi
WHERE lks_koderak NOT IN ('P01', 'HDH')
  AND lks_prdcd IS NOT NULL
GROUP BY CASE WHEN lks_tiperak = 'B' THEN 'DISPLAY' ELSE 'STORAGE' END
ORDER BY location;
