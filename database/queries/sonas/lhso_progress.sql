SELECT
    CASE WHEN lso_tiperak = 'B' THEN 'DISPLAY' ELSE 'STORAGE' END AS location,
    COUNT(*) AS total,
    COUNT(lso_modify_by) AS completed,
    ROUND(
        COUNT(lso_modify_by)::numeric * 100 / NULLIF(COUNT(*), 0),
        2
    ) AS percentage
FROM tbtr_lokasi_so
WHERE lso_flaglimit = 'Y'
GROUP BY CASE WHEN lso_tiperak = 'B' THEN 'DISPLAY' ELSE 'STORAGE' END
ORDER BY location;
