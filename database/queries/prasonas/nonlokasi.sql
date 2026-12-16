SELECT
PLU_IGR, DESK,FRC,
div,
T_IGR, T_IDM,
LOKASI_DISPLAY,
LOKASI_STORAGE,
LOK_SONAS,
ALAMAT_SONAS,
QTY_SONAS,
LPP01,
KET
FROM (
SELECT  DISTINCT(PRD_PRDCD) PLU_IGR, PRD_DESKRIPSIPANJANG DESK, PRD_FRAC FRC,
        PRD_KODEDIVISI DIV,
        PRD_KODETAG T_IGR,
        coalesce(PRC_KODETAG,'.') T_IDM,
        CASE WHEN PRC_KODETAG = 'R' AND LOKASI_STORAGE IS NOT NULL THEN 'ÃƒÆ’Ã¢â‚¬Å“K' ELSE 'NONLOKASI' END KET,
        LOKASI_DISPLAY,
        LOKASI_STORAGE,
        LOK_SONAS,
        ALAMAT_SONAS,
        QTY_SONAS,
        LPP01
FROM TBMASTER_PRODMAST
left join  TBMASTER_DEPARTEMENT on prd_kodedepartement=dep_kodedepartement
left join tbmaster_prodcrm on substr(prd_prdcd,1,6)=substr(prc_pluigr,1,6)
LEFT JOIN ( SELECT LKS_PRDCD PLU_LOKDIS,  (lks_koderak||'.'||lks_kodesubrak||'.'||lks_tiperak||'.'||lks_shelvingrak||'.'||lks_nourut) LOKASI_DISPLAY
            FROM TBMASTER_LOKASI WHERE LKS_PRDCD IS NOT NULL AND LKS_TIPERAK NOT IN ('S','Z')
          ) as e ON PRD_PRDCD=PLU_LOKDIS
LEFT JOIN ( SELECT LKS_PRDCD PLU_LOKSTRG,  (lks_koderak||'.'||lks_kodesubrak||'.'||lks_tiperak||'.'||lks_shelvingrak||'.'||lks_nourut) LOKASI_STORAGE
            FROM TBMASTER_LOKASI WHERE LKS_PRDCD IS NOT NULL AND LKS_TIPERAK  LIKE 'S'
          ) as d ON PRD_PRDCD=PLU_LOKSTRG
LEFT JOIN ( SELECT ST_PRDCD, ST_SALDOAKHIR LPP01 FROM TBMASTER_STOCK
            WHERE ST_LOKASI = '01' AND  ST_SALDOAKHIR <> 0
          ) as c ON PRD_PRDCD=ST_PRDCD
LEFT JOIN ( SELECT  lso_prdcd, CASE WHEN lso_lokasi = '1' THEN 'BAIK' WHEN lso_lokasi = '2' THEN 'RETUR' WHEN lso_lokasi = '3' THEN 'RUSAK' ELSE 'TDAK ADA' END LOK_SONAS,
                    lso_qty QTY_SONAS, (LSO_KODERAK||'.'||lso_kodesubrak||'.'||lso_tiperak||'.'||lso_shelvingrak||'.'||lso_nourut) ALAMAT_SONAS
            FROM TBTR_LOKASI_SO WHERE LSO_KODERAK LIKE '%GINT%' AND   LSO_TGLSO::date= current_date
            ) as b ON PRD_PRDCD=LSO_PRDCD
WHERE PRD_PRDCD LIKE '%0'
AND   PRD_DESKRIPSIPANJANG NOT LIKE '*%'
AND   LOKASI_DISPLAY IS NULL
AND   LPP01 IS NOT NULL
) as a
WHERE   KET = 'NONLOKASI'
AND LOKASI_STORAGE IS NULL and ALAMAT_SONAS is null
order by 5,4,2 asc
