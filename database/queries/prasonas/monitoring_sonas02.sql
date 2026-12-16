SELECT * FROM (
SELECT PRD_PRDCD plu,prd_deskripsipanjang desk,prd_frac,prd_kodetag,
round(st_avgcost) acost,
ST_SALDOAKHIR lpp,
round(st_avgcost*ST_SALDOAKHIR) lpp_rph,
PLANO,
round(st_avgcost*PLANO) plano_rph,
coalesce(PLANO,0)-coalesce(ST_SALDOAKHIR,0) as SELISIH,
round(st_avgcost*(coalesce(PLANO,0)-coalesce(ST_SALDOAKHIR,0)))as sel_rph,
CASE WHEN PLANO IS NOT NULL OR ST_SALDOAKHIR IS NOT NULL THEN 'ADA' ELSE 'TIDAK' END AS KET
from tbmaster_prodmast
left join (select ST_PRDCD,st_avgcost,st_saldoakhir from TBMASTER_STOCK where ST_LOKASI='02' and ST_SALDOAKHIR<>0) as D on PRD_PRDCD=ST_PRDCD
left join (select LSO_PRDCD,SUM(LSO_QTY) PLANO from (
			SELECT lso_kodeigr,lso_koderak,lso_kodesubrak,lso_tiperak,lso_shelvingrak,lso_nourut,lso_prdcd,lso_qty
			FROM TBTR_LOKASI_SO where lso_lokasi='02' AND LSO_TGLSO::DATE = (SELECT MAX(LSO_TGLSO::DATE) FROM TBTR_LOKASI_SO)) as A
			GROUP BY LSO_PRDCD)AS B on PRD_PRDCD=LSO_PRDCD
			where prd_recordid is null and PRD_PRDCD like '%0') AS Z
			WHERE KET='ADA'
