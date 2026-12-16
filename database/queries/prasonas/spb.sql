SELECT * FROM (
    SELECT (CASE WHEN SPB_LOKASITUJUAN LIKE 'D0%' THEN 'D-RAK'
                 WHEN SPB_LOKASITUJUAN LIKE 'DF%' THEN 'D-FLOOR'
                 ELSE 'STORAGE' END ) KET,
            SPB_ID,
           SPB_LOKASIASAL ASAL,
           SPB_LOKASITUJUAN TUJUAN,
           SPB_JENIS JENIS,
           SPB_PRDCD PLU,
           PRD_DESKRIPSIPANJANG DESK,
           CASE WHEN SPB_recordid is null THEN 'BELUM DI TURUNKAN'
                WHEN SPB_recordid='3' THEN 'BELUM REALISASI'
                ELSE 'SELESAI' END JOB,
                SPB_CREATE_BY,
           to_char(SPB_CREATE_DT,'DD-MON-YY') SPB_CREATE_DT,
             SPB_MODIFY_BY,
            SPB_MODIFY_DT,
			spb_minus qty
      FROM tbtemp_antrianspb LEFT JOIN TBMASTER_PRODMAST ON SPB_PRDCD=PRD_PRDCD
     WHERE coalesce(SPB_recordid,'0') in ('3','0') ORDER BY SPB_CREATE_DT DESC) as a
