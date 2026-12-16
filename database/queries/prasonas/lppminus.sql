SELECT
DIV,
DEPT,
PLUIGR,
PLUIDM,
DESK,
FRC,
T_IGR,
T_IDM,
FLAG,
LPP1*ACOST RPH_BAIK,
LPP1,LPP2,LPP3,
ALAMAT_DPD,plano_DPD,
-- ALAMATTOKO,plano_TOKO,
ALAMAT_SK,plano_SK,
ALAMAT_HDH,plano_HDH
FROM (
SELECT  DISTINCT(case when prd_prdcd   is null then prc_pluigr else prd_prdcd end) PLUIGR,
				case when prd_plumcg  is null then prc_pluidm else prd_plumcg end PLUIDM,
				PRD_DESKRIPSIPANJANG DESK,
				PRD_FRAC FRC,
				PRD_KODEDIVISI DIV,
				PRD_KODEDEPARTEMENT DEPT,
				PRD_KODETAG T_IGR,
				coalesce(PRC_KODETAG,'.') T_IDM,
				  CASE  WHEN PRD_FLAGIGR ='Y' AND PRD_FLAGIDM='N' AND PRD_FLAGOMI='N' AND PRD_FLAGOBI='N' AND SUBSTR(PRD_DESKRIPSIPANJANG,1,1)<>'*' THEN 'IGR_ONLY'
						WHEN PRD_FLAGIGR ='Y' AND PRD_FLAGIDM='Y' AND PRD_FLAGOMI='N' AND PRD_FLAGOBI='N' AND SUBSTR(PRD_DESKRIPSIPANJANG,1,1)<>'*' THEN 'IGR_IDM'
						WHEN PRD_FLAGIGR ='Y' AND PRD_FLAGIDM='N' AND PRD_FLAGOMI='Y' AND PRD_FLAGOBI='N' AND SUBSTR(PRD_DESKRIPSIPANJANG,1,1)<>'*' THEN 'IGR_OMI'
						WHEN PRD_FLAGIGR ='Y' AND PRD_FLAGIDM='N' AND PRD_FLAGOMI='N' AND PRD_FLAGOBI='Y' AND SUBSTR(PRD_DESKRIPSIPANJANG,1,1)<>'*' THEN 'IGR_ONLY' /* IGR_OBI */
						WHEN PRD_FLAGIGR ='Y' AND PRD_FLAGIDM='Y' AND PRD_FLAGOMI='Y' AND PRD_FLAGOBI='Y' AND SUBSTR(PRD_DESKRIPSIPANJANG,1,1)<>'*' THEN 'IGR_IDM_OMI_OBI'
						WHEN PRD_FLAGIGR ='Y' AND PRD_FLAGIDM='Y' AND PRD_FLAGOMI='Y' AND PRD_FLAGOBI='N' AND SUBSTR(PRD_DESKRIPSIPANJANG,1,1)<>'*' THEN 'IGR_IDM_OMI'
						WHEN PRD_FLAGIGR ='Y' AND PRD_FLAGIDM='Y' AND PRD_FLAGOMI='N' AND PRD_FLAGOBI='Y' AND SUBSTR(PRD_DESKRIPSIPANJANG,1,1)<>'*' THEN 'IGR_IDM' /*IGR_IDM_OBI*/
						WHEN PRD_FLAGIGR ='Y' AND PRD_FLAGIDM='N' AND PRD_FLAGOMI='Y' AND PRD_FLAGOBI='Y' AND SUBSTR(PRD_DESKRIPSIPANJANG,1,1)<>'*' THEN 'IGR_OMI_OBI'
						WHEN PRD_FLAGIGR ='N' AND PRD_FLAGIDM='Y' AND PRD_FLAGOMI='N' AND PRD_FLAGOBI='N' AND SUBSTR(PRD_DESKRIPSIPANJANG,1,1)<>'*' THEN 'IDM_ONLY'
						WHEN PRD_FLAGIGR ='N' AND PRD_FLAGIDM='Y' AND PRD_FLAGOMI='Y' AND PRD_FLAGOBI='N' AND SUBSTR(PRD_DESKRIPSIPANJANG,1,1)<>'*' THEN 'IDM_OMI'
						WHEN PRD_FLAGIGR ='N' AND PRD_FLAGIDM='Y' AND PRD_FLAGOMI='N' AND PRD_FLAGOBI='Y' AND SUBSTR(PRD_DESKRIPSIPANJANG,1,1)<>'*' THEN 'IDM_ONLY' /* IDM_OBI */
						WHEN PRD_FLAGIGR ='N' AND PRD_FLAGIDM='Y' AND PRD_FLAGOMI='Y' AND PRD_FLAGOBI='Y' AND SUBSTR(PRD_DESKRIPSIPANJANG,1,1)<>'*' THEN 'IDM_OMI_OBI'
						WHEN PRD_FLAGIGR ='N' AND PRD_FLAGIDM='N' AND PRD_FLAGOMI='Y' AND PRD_FLAGOBI='N' AND SUBSTR(PRD_DESKRIPSIPANJANG,1,1)<>'*' THEN 'OMI_ONLY'
						WHEN PRD_FLAGIGR ='N' AND PRD_FLAGIDM='N' AND PRD_FLAGOMI='Y' AND PRD_FLAGOBI='Y' AND SUBSTR(PRD_DESKRIPSIPANJANG,1,1)<>'*' THEN 'OMI_OBI'
						WHEN PRD_FLAGIGR ='N' AND PRD_FLAGIDM='N' AND PRD_FLAGOMI='N' AND PRD_FLAGOBI='Y' AND SUBSTR(PRD_DESKRIPSIPANJANG,1,1)<>'*' THEN 'OBI_ONLY'
						WHEN SUBSTR(PRD_DESKRIPSIPANJANG,1,1)='*' THEN 'NON AKTIF'
						ELSE 'BELUM TAU'
				  END FLAG,
				  FLOOR(PRD_AVGCOST/PRD_FRAC) ACOST,
				  LPP1,LPP2,LPP3,
				  ALAMAT_DPD,plano_DPD,
				  -- ALAMATTOKO,plano_TOKO,
				  ALAMAT_SK,plano_SK,
				  ALAMAT_HDH,plano_HDH
from tbmaster_prodmast
left join (select PRC_PLUIGR,PRC_PLUIDM,PRC_KODETAG from tbmaster_prodcrm)as l on prd_plumcg=prc_pluidm
left join (select pluidm PLUIDM2 from  depo_list_idm ) as k on prd_plumcg=PLUIDM2

left join (select st_prdcd PLUSTOCK1,  coalesce(st_saldoakhir,0) LPP1
           from tbmaster_stock where st_lokasi='01'
           )as j on prd_prdcd=PLUSTOCK1
left join (select st_prdcd PLUSTOCK2,  coalesce(st_saldoakhir,0) LPP2
           from tbmaster_stock where st_lokasi='02'
           )as h on prd_prdcd=PLUSTOCK2
left join (select st_prdcd PLUSTOCK3,  coalesce(st_saldoakhir,0) LPP3
           from tbmaster_stock where st_lokasi='03'
           ) as g on prd_prdcd=PLUSTOCK3
left join (select lks_prdcd PLURAK1, (lks_koderak||'.'||lks_kodesubrak||'.'||lks_tiperak||'.'||lks_shelvingrak||'.'||lks_nourut) ALAMAT_DPD,
                  lks_qty plano_DPD
           from tbmaster_lokasi where lks_koderak LIKE 'D%' and lks_tiperak LIKE 'B'
           ) as f on prd_prdcd=PLURAK1
-- left join (select PLURAK2,
--                   LISTAGG (ALAMAT_TOKO, ' - ') WITHIN GROUP(ORDER BY ALAMAT_TOKO) ALAMATTOKO,
--                   SUM(PLANO_TOKO) PLANO_TOKO

--                   from (
--                   select lks_prdcd PLURAK2, (lks_koderak||'.'||lks_kodesubrak||'.'||lks_tiperak||'.'||lks_shelVingrak||'.'||lks_nourut) ALAMAT_TOKO,
--                                     lks_qty plano_TOKO
--                              from tbmaster_lokasi where lks_koderak  not like 'D%'  and (lks_tiperak like 'B' or lks_tiperak like 'I%')
--                              ) as e WHERE PLURAK2 IS NOT NULL
--                              AND PLURAK2 = '0089010'
--                              GROUP BY PLURAK2
--            )as d on prd_prdcd=PLURAK2
left join (select lks_prdcd PLURAK3, (lks_koderak||'.'||lks_kodesubrak||'.'||lks_tiperak||'.'||lks_shelVingrak||'.'||lks_nourut) ALAMAT_SK,
                  lks_qty plano_SK
           from tbmaster_lokasi where lks_koderak like '%C'  and lks_tiperak like 'S'
           )as c on prd_prdcd=PLURAK3
left join (select lks_prdcd PLURAK4, (lks_koderak||'.'||lks_kodesubrak||'.'||lks_tiperak||'.'||lks_shelVingrak||'.'||lks_nourut) ALAMAT_HDH,
                  lks_qty plano_HDH
           from tbmaster_lokasi where lks_koderak like '%HDH%'  and lks_tiperak like 'B'
           )as b on prd_prdcd=PLURAK4
where prd_prdcd like '%0'
and   ( LPP1 < 0 or LPP2 < 0 or LPP3 < 0  )
)AS a
