WITH terbesar as (
SELECT
	ROW_NUMBER() OVER (ORDER BY LPP_TTL*ACOST DESC) AS no,
    DIV,
    DEPT,
    KATB,
    PLU,
    DESK,
    FRAC,
    --FLAG,
    ACOST,
    INTRANSIT,
    SPB+slp+picking trnst,
    SPB,
    SLP,
    PICKING,
    LPP_CTN,
    LPP_PCS,
    LPP_TTL,
    PLANO_CTN,
    PLANO_PCS,
    PLANO_TTL,
    SELISIH_CTN,
    SEL_PCS,
    LPP_TTL*ACOST lpp_rph,
    PLANO_TTL*ACOST plano_rph,
    SEL_TTL,
    SEL_RPH,
    DISPLAY FROM (
SELECT DISTINCT
	   PRD_KODEDIVISI DIV,
       PRD_KODEDEPARTEMENT DEPT,
       PRD_KODEKATEGORIBARANG KATB,
       substring(PRD_PRDCD,1,6)||0 PLU,
       PRD_DESKRIPSIPANJANG DESK,
       PRD_FRAC FRAC,
	   PRD_UNIT UNIT,
       --FLAG,
       ROUND(ACOST::numeric,0) ACOST,
       INTRANSIT,
       SPB,
       SLP,
       PICKING,
       FLOOR(ST_SALDOAKHIR/PRD_FRAC) LPP_CTN,
       MOD(ST_SALDOAKHIR,PRD_FRAC) LPP_PCS,
       ST_SALDOAKHIR LPP_TTL,
       FLOOR((coalesce(PLANO,0)+coalesce(SPB,0)+coalesce(SLP,0))/PRD_FRAC) as PLANO_CTN,
       MOD((coalesce(PLANO,0)::numeric +coalesce(SPB,0)::numeric+coalesce(SLP,0))::numeric,PRD_FRAC) as PLANO_PCS,
       (coalesce(PLANO,0)+coalesce(SPB,0)+coalesce(SLP,0)+coalesce(PICKING,0))as PLANO_TTL,
       CASE WHEN (coalesce(PLANO,0)+coalesce(SPB,0)+coalesce(SLP,0))-ST_SALDOAKHIR<0 THEN FLOOR(((coalesce(PLANO,0)+coalesce(SPB,0)+coalesce(SLP,0)+coalesce(PICKING,0))-ST_SALDOAKHIR)/-PRD_FRAC)*-1
            WHEN (coalesce(PLANO,0)+coalesce(SPB,0)+coalesce(SLP,0))-ST_SALDOAKHIR>0 THEN FLOOR(((coalesce(PLANO,0)+coalesce(SPB,0)+coalesce(SLP,0)+coalesce(PICKING,0))-ST_SALDOAKHIR)/PRD_FRAC) END SELISIH_CTN,
       --FLOOR((PLANO-ST_SALDOAKHIR)/-PRD_FRAC) SEL_CTN,
       MOD(((coalesce(PLANO,0)::numeric+coalesce(SPB,0)::numeric+coalesce(SLP,0)::numeric+coalesce(PICKING,0)::numeric)-ST_SALDOAKHIR),PRD_FRAC) SEL_PCS,
       (coalesce(PLANO,0)+coalesce(SPB,0)+coalesce(SLP,0)+coalesce(PICKING,0))-ST_SALDOAKHIR SEL_TTL,
       ROUND(((coalesce(PLANO,0)::numeric+coalesce(SPB,0)::numeric+coalesce(SLP,0)::numeric+coalesce(PICKING,0)::numeric)-ST_SALDOAKHIR::numeric)*ACOST::numeric,2) SEL_RPH
       ,DISPLAY
       FROM TBMASTER_PRODMAST
	   LEFT JOIN TBMASTER_PRODCRM ON PRD_PRDCD=PRC_PLUIGR
       LEFT JOIN (select LKS_PRDCD PLULOK,(LKS_KODERAK||'.'||LKS_KODESUBRAK||'.'||LKS_TIPERAK||'.'||LKS_SHELVINGRAK||'.'||LKS_NOURUT) DISPLAY
                    from tbmaster_lokasi where lks_tiperak='B' AND LKS_KODERAK<>'HDH') AS DISP ON PLULOK=PRD_PRDCD
       LEFT JOIN (SELECT ST_PRDCD PLU3, ST_AVGCOST ACOST,ST_SALDOAKHIR LPP
                   FROM TBMASTER_STOCK
                 WHERE ST_LOKASI='01' ) as j ON PRD_PRDCD=PLU3
       LEFT JOIN (select SPB_PRDCD PLUSPB,sum(spb_minus) spb from tbtemp_antrianspb
					WHERE coalesce(spb_recordid ,'0')='3' GROUP BY SPB_PRDCD) as i ON PRD_PRDCD=PLUSPB
       LEFT JOIN (SELECT SLP_PRDCD PLUSLP, SUM(SLP_QTYPCS) SLP
                   FROM TBTR_SLP
                  WHERE SLP_FLAG IS NULL GROUP BY SLP_PRDCD ) as h ON PRD_PRDCD=PLUSLP
       left join (SELECT substring(OBI_PRDCD,1,6)||0 PLUINT,SUM(OBI_QTYREALISASI) INTRANSIT FROM (                                --
                      SELECT OBI_PRDCD,OBI_QTYREALISASI
                      FROM TBTR_OBI_D
                           LEFT JOIN (SELECT OBI_NOTRANS NOTRANS,OBI_TGLTRANS TGLTRANS,OBI_RECID RECID FROM TBTR_OBI_H
                                 WHERE COALESCE(OBI_RECID,'1')='5') as e ON OBI_NOTRANS=NOTRANS AND OBI_TGLTRANS=TGLTRANS
                      WHERE RECID IS NOT null
                      and TO_CHAR(OBI_TGLTRANS::DATE,'MMYY')=TO_CHAR(CURRENT_DATE - interval '1 MONTH','MMYY')
                      ) as g GROUP BY substring(OBI_PRDCD,1,6)||0) as inT on PRD_PRDCD=PLUINT
       LEFT JOIN (SELECT substring(OBI_PRDCD,1,6)||0 PLUOBI,SUM(OBI_QTYREALISASI) PICKING FROM (                                --
                      SELECT OBI_PRDCD,OBI_QTYREALISASI
                      FROM TBTR_OBI_D
                           LEFT JOIN (SELECT OBI_NOTRANS NOTRANS,OBI_TGLTRANS TGLTRANS,OBI_RECID RECID FROM TBTR_OBI_H
                                 WHERE COALESCE(OBI_RECID,'1') IN ('1','2','3')) as e ON OBI_NOTRANS=NOTRANS AND OBI_TGLTRANS=TGLTRANS
                      WHERE RECID IS NOT NULL) as g GROUP BY substring(OBI_PRDCD,1,6)||0) as f ON PRD_PRDCD=PLUOBI
       LEFT JOIN (SELECT * FROM TBMASTER_STOCK WHERE ST_LOKASI='01') as d ON ST_PRDCD=PRD_PRDCD
       LEFT JOIN (SELECT LKS_PRDCD,SUM(LKS_QTY) PLANO FROM TBMASTER_LOKASI GROUP BY LKS_PRDCD) as c ON LKS_PRDCD=PRD_PRDCD
        WHERE PRD_PRDCD IN (SELECT PRD_PRDCD FROM TBMASTER_PRODMAST WHERE PRD_RECORDID IS NULL AND PRD_PRDCD LIKE '%0'))as b
        where (PLANO_TTL<>0 or LPP_TTL<>0)
--        ORDER BY CASE WHEN SEL_TTL<0 THEN 1
--                      WHEN SEL_TTL>0 THEN 2 end;
                      )
SELECT no,plu,desk,frac,acost,trnst,lpp_ttl,plano_ttl, sel_ttl,lpp_rph,plano_rph,sel_rph,display
from terbesar where no<=25
