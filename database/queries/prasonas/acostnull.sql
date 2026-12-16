SELECT  PRD_KODEDIVISI,
                                    CASE 	WHEN ST_LOKASI = '01' THEN 'BAIK'
                                        WHEN ST_LOKASI = '02' THEN 'RETUR'
                                        WHEN ST_LOKASI = '03' THEN 'RUSAK'
                                        ELSE 'GAADA'
                                    END LOKASI,
                                    prd_prdcd PLU,
                                    PRD_DESKRIPSIPANJANG DESK,
                                    st_avgcost ACOST,
                                    KET,
                                    COALESCE(ST_SALDOAKHIR,'0')ST_SALDOAKHIR,
                                    prd_kodetag TAGIGR
                            from tbmaster_prodmast
                            LEFT JOIN TBMASTER_STOCK ON ST_PRDCD=SUBSTR(PRD_PRDCD,1,6)||0
                            LEFT JOIN (SELECT prd_prdcd PLUF, FLAGNAS||' '||FLAGIGR||' '||FLAGIDM||' '||FLAGOBI||' '||FLAGOMI KET
                                        FROM( select  prd_prdcd,
                                                    case when PRD_FLAGNAS ='Y' THEN 'NAS' ELSE '' END FLAGNAS,
                                                    case when PRD_FLAGIGR ='Y' THEN 'IGR' ELSE '' END FLAGIGR,
                                                    case when PRD_FLAGIDM ='Y' THEN 'IDM' ELSE '' END FLAGIDM,
                                                    case when PRD_FLAGOBI ='Y' THEN 'OBI' ELSE '' END FLAGOBI,
                                                    case when PRD_FLAGOMI ='Y' THEN 'OMI' ELSE '' END FLAGOMI
                                            from tbmaster_prodmast) AS B
                                            ) AS A ON PLUF=PRD_PRDCD
                            WHERE COALESCE(st_avgcost,0)=0 and prd_prdcd like '%0'
                            AND ST_SALDOAKHIR !=0
                            order by 1,2
