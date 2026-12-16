SELECT * FROM(
SELECT  PLU,
        DESK,
        TAG,
        FRAC,
        ACOST,
        LCOST,
        SELISIH*100||'%' SLH ,
        CASE WHEN SELISIH >= 0.25 THEN 'DIATAS 25%'
              WHEN SELISIH <= -0.25 THEN 'DIBAWAH -25%'
        ELSE 'AMAN' END KET,
		STOCK
FROM( SELECT  ST_PRDCD PLU,
              PRD_DESKRIPSIPANJANG DESK,
              PRD_FRAC FRAC,
              PRD_KODETAG TAG,

			  ST_SALDOAKHIR STOCK,
              ST_AVGCOST ACOST,
              ST_LASTCOST LCOST,
              -- ROUND((ST_AVGCOST-ST_LASTCOST)/nullif(ST_AVGCOST,0),2) SELISIH
			  ROUND(((ST_AVGCOST - ST_LASTCOST) / NULLIF(ST_AVGCOST, 0))::numeric, 2) AS SELISIH
      FROM TBMASTER_STOCK
LEFT JOIN ( SELECT * FROM TBMASTER_PRODMAST
            left join (select PRC_PLUIGR,PRC_PLUIDM,PRC_KODETAG from tbmaster_prodcrm) as c on prd_plumcg=prc_pluidm
            left join (select pluidm PLUIDM2 from  depo_list_idm )as d on prd_plumcg=PLUIDM2
          ) as a ON ST_PRDCD = PRD_PRDCD

WHERE ST_LOKASI = '01') as f)as b
WHERE KET <>'AMAN'
AND STOCK <> 0
