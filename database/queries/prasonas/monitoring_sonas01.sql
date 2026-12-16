SELECT PRD_PRDCD plu,prd_deskripsipanjang desk,prd_frac,prd_kodetag,
st_avgcost acost,
ST_SALDOAKHIR lpp,
round(st_avgcost*ST_SALDOAKHIR) lpp_rph,
PLANO,
round(st_avgcost*PLANO) plano_rph,
coalesce(PLANO,0)-coalesce(ST_SALDOAKHIR,0) as SELISIH,
(coalesce(PLANO,0)*st_avgcost)-(coalesce(ST_SALDOAKHIR,0)*st_avgcost) as sel_rph
from tbmaster_prodmast
left join (select ST_PRDCD,st_avgcost,st_saldoakhir from TBMASTER_STOCK where ST_LOKASI='01') as D on PRD_PRDCD=ST_PRDCD
left join (
			select LKS_PRDCD,SUM(LKS_QTY) PLANO from (
			select * from (
			select lks_kodeigr,lks_koderak,lks_kodesubrak,lks_tiperak,lks_shelvingrak,lks_nourut,lks_prdcd,lks_qty
			from TBMASTER_lOKASI
			union
			SELECT lso_kodeigr,lso_koderak,lso_kodesubrak,lso_tiperak,lso_shelvingrak,lso_nourut,lso_prdcd,lso_qty
			FROM TBTR_LOKASI_SO where lso_lokasi='01' AND LSO_TGLSO::DATE = (SELECT MAX(LSO_TGLSO::DATE) FROM TBTR_LOKASI_SO)) as A) as B where LKS_PRDCD is not NULL group by LKS_PRDCD)as E on PRD_PRDCD=LKS_PRDCD
where prd_recordid is null and PRD_PRDCD like '%0'
