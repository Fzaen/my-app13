SELECT
PLU_IGR, DESK,FRC,
T_IGR,
LOKASI_DISPLAY,
LOKASI_STORAGE,
LOK_SONAS,
ALAMAT_SONAS,
QTY_SONAS,
LPP01,
PLANO
FROM (
SELECT  DISTINCT(PRD_PRDCD) PLU_IGR, PRD_DESKRIPSIPANJANG DESK, PRD_FRAC FRC,
        PRD_KODEDIVISI DIV,
        PRD_KODETAG T_IGR,
        LOKASI_DISPLAY,
        LOKASI_STORAGE,
        LOK_SONAS,
        ALAMAT_SONAS,
        QTY_SONAS,
        LPP01,
		PLANO
FROM TBMASTER_PRODMAST
LEFT JOIN (SELECT LKS_PRDCD PLU_PLANO,SUM(LKS_QTY) PLANO FROM TBMASTER_LOKASI group by LKS_PRDCD) AS L on plu_plano=prd_prdcd
left join (select * from TBMASTER_DEPARTEMENT)as g on prd_kodedepartement=dep_kodedepartement
LEFT JOIN ( SELECT LKS_PRDCD PLU_LOKDIS,  (lks_koderak||'.'||lks_kodesubrak||'.'||lks_tiperak||'.'||lks_shelvingrak||'.'||lks_nourut) LOKASI_DISPLAY
            FROM TBMASTER_LOKASI WHERE LKS_PRDCD IS NOT NULL AND LKS_TIPERAK NOT IN ('S','Z')
          )as e ON PRD_PRDCD=PLU_LOKDIS
LEFT JOIN ( SELECT LKS_PRDCD PLU_LOKSTRG,  (lks_koderak||'.'||lks_kodesubrak||'.'||lks_tiperak||'.'||lks_shelvingrak||'.'||lks_nourut) LOKASI_STORAGE
            FROM TBMASTER_LOKASI WHERE LKS_PRDCD IS NOT NULL AND LKS_TIPERAK  LIKE 'S'
          )as d ON PRD_PRDCD=PLU_LOKSTRG
LEFT JOIN ( SELECT ST_PRDCD, ST_SALDOAKHIR LPP01 FROM TBMASTER_STOCK
            WHERE ST_LOKASI = '01' AND  ST_SALDOAKHIR <> 0
          )as c ON PRD_PRDCD=ST_PRDCD
LEFT JOIN ( SELECT  lso_prdcd, CASE WHEN lso_lokasi = '1' THEN 'BAIK' WHEN lso_lokasi = '2' THEN 'RETUR' WHEN lso_lokasi = '3' THEN 'RUSAK' ELSE 'TDAK ADA' END LOK_SONAS,
                    lso_qty QTY_SONAS, (LSO_KODERAK||'.'||lso_kodesubrak||'.'||lso_tiperak||'.'||lso_shelvingrak||'.'||lso_nourut) ALAMAT_SONAS
            FROM TBTR_LOKASI_SO WHERE LSO_KODERAK LIKE '%GINT%' AND   TO_CHAR(LSO_TGLSO ,'MMYYYY') = TO_CHAR(current_date,'MMYYYY')
            )as b ON PRD_PRDCD=LSO_PRDCD
WHERE PRD_PRDCD LIKE '%0'
AND   LPP01 IS NOT NULL
)as a
WHERE  T_IGR IN ('N','X')
AND (LPP01 IS NOT NULL or PLANO<>0)
order by 5,4,2 asc
