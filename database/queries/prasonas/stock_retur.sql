SELECT DISTINCT DIV,DEPT,KATB,PLU,DESKRIPSI,TAG,FRAC,LCOST,ACOST,STOCK,RPHRETUR
,KODE,SUPPLIER,TGL_DISCONTINUE,PBAWAL,LAST_NRB,status,
case when btb_invno is not null then 'BISA' ELSE 'BELUM' END AS KET
,BPBTERAKHIR,SUPPL ,NAMASUPPL,KETBPB
      FROM (select prd_kodedivisi DIV,
                  prd_kodedepartement DEPT,
                  prd_kodekategoribarang KATB,
                  prd_prdcd PLU,
                  prd_deskripsipanjang DESKRIPSI,
                  prd_kodetag TAG ,
                  CASE WHEN coalesce(prd_kodetag,'B') IN ('H','A','N','O','X') THEN PRD_TGLDISCONTINUE ELSE NULL END TGL_DISCONTINUE,
                  prd_frac FRAC,
                  round(prd_lastcost,2) lcost,
                  round(st_avgcost) as ACOST,
                  st_saldoakhir stock,
                  round(st_saldoakhir*st_avgcost) as rphretur,
                  prd_perlakuanbarang status,
                  hgb_kodesupplier kode,
                  sup_namasupplier supplier
            from tbmaster_prodmast, tbmaster_stock, tbmaster_hargabeli,tbmaster_supplier
            where prd_prdcd=st_prdcd
                  and prd_prdcd=hgb_prdcd
                  and hgb_kodesupplier=sup_kodesupplier
                  and st_lokasi='02' and hgb_tipe='2'
                  and prd_kodedepartement<>'42'
            order by prd_kodedivisi,prd_kodedepartement,prd_kodekategoribarang) AS A
      LEFT JOIN (select distinct (mstd_prdcd),min(mstd_tgldoc)PBAWAL
                from tbtr_mstran_d group by mstd_prdcd) AS B
      ON PLU=MSTD_PRDCD
      LEFT JOIN (SELECT * FROM TBTR_MSTRAN_BTB
            LEFT JOIN (
             SELECT  PLUB, MAX(BTB_TGLDOC) TGL FROM (
                SELECT BTB_PRDCD PLUB,BTB_TGLDOC FROM TBTR_MSTRAN_BTB WHERE BTB_KODESUPPLIER!='I0637' AND BTB_INVNO IS NOT NULL)
                AS MAXINV
                GROUP BY PLUB
            ) AS MAXTGL ON PLUB=BTB_PRDCD AND BTB_TGLDOC=TGL
             WHERE PLUB IS NOT NULL AND TGL IS NOT NULL)AS BTB ON PLU=BTB_PRDCD
      LEFT JOIN (SELECT MSTD_PRDCD PLU7, TO_CHAR(MAX(MSTD_TGLDOC),'DD-MON-YY') LAST_NRB
                   FROM TBTR_mstran_d WHERE MSTD_TYPETRN='K' GROUP BY MSTD_PRDCD ) AS C ON PLU=PLU7
      LEFT JOIN (SELECT MSTD_PRDCD PLUL,MSTD_KODESUPPLIER SUPPL,SUP_NAMASUPPLIER NAMASUPPL,TO_CHAR(MSTD_TGLDOC,'DD-MON-YY') BPBTERAKHIR
                FROM TBTR_MSTRAN_D
                LEFT JOIN ( SELECT MSTD_PRDCD PLU,MAX(MSTD_TGLDOC) TGL FROM TBTR_MSTRAN_D
						WHERE MSTD_TYPETRN='B'
                        GROUP BY MSTD_PRDCD) AS BPBTERAKHIR ON MSTD_PRDCD=PLU AND MSTD_TGLDOC=TGL
                        LEFT JOIN TBMASTER_SUPPLIER ON MSTD_KODESUPPLIER=SUP_KODESUPPLIER
                        WHERE PLU IS NOT NULL AND MSTD_TYPETRN='B') AS LASTBPB ON PLUL=PLU
      LEFT JOIN (SELECT PLUQTY,CASE WHEN SUPPLIER > 0 THEN 'SUDAH BPB SUPPLIER' ELSE 'BELUM PERNAH BPB SUPPLIER' END KETBPB
                FROM (
                SELECT MSTD_PRDCD PLUQTY,
                SUM(CASE WHEN MSTD_KODESUPPLIER='I0637' THEN MSTD_QTY ELSE 0 END ) INDORGORSIR,
                SUM(CASE WHEN MSTD_KODESUPPLIER!='I0637' THEN MSTD_QTY ELSE 0 END ) SUPPLIER
                FROM TBTR_MSTRAN_D
                WHERE MSTD_TYPETRN='B'
                GROUP BY MSTD_PRDCD) AS QTYB) AS KETE ON PLUQTY=PLU
      where stock <> '0'
      order by SUPPLIER,ketbpb,kode,deskripsi
