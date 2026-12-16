SELECT * FROM (
    SELECT (CASE WHEN SLP_KODERAK LIKE 'D0%'  THEN 'D-RAK'
                 WHEN SLP_KODERAK LIKE 'DF%'  THEN 'D-FLOOR'
                 ELSE 'STORAGE' END ) KET,
           SLP_ID,
           SLP_KODERAK RAK,
           SLP_KODESUBRAK SUB,
           SLP_TIPERAK TIPE,
           SLP_SHELVINGRAK SHLV,
           SLP_NOURUT NU,
           SLP_PRDCD PLU,
           to_char(SLP_CREATE_DT,'DD-MON-YY') SLP_CREATE_DT,
           PRD_DESKRIPSIPANJANG DESK,
           round((SLP_QTYPCS::numeric/SLP_FRAC),2) ctn,
           SLP_QTYPCS pcs,
		   to_char(slp_expdate,'DD-MON-YY') expt
    FROM TBTR_SLP LEFT JOIN TBMASTER_PRODMAST ON SLP_PRDCD=PRD_PRDCD
    WHERE SLP_FLAG IS NULL ) as a
