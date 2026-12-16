SELECT DIV,DEPT,KATB,PLU,DESKRIPSI,TAG,FRAC,LCOST,ACOST,STOCK,RPHRETUR,KODE,SUPPLIER,PBAWAL,TGL_DISCONTINUE
      FROM (select prd_kodedivisi DIV,
                  prd_kodedepartement DEPT,
                  prd_kodekategoribarang KATB,
                  prd_prdcd PLU,
                  prd_deskripsipanjang DESKRIPSI,
                  prd_kodetag TAG ,
                  CASE WHEN COALESCE(prd_kodetag,'B') IN ('H','A','N','O','X') THEN PRD_TGLDISCONTINUE ELSE NULL END TGL_DISCONTINUE,
                  prd_frac FRAC,round(prd_lastcost,2) lcost,
                  round(st_avgcost::NUMERIC,2) ACOST,
                  st_saldoakhir stock,
                  case when prd_unit='KG' then st_saldoakhir*st_avgcost/prd_frac else
                  st_saldoakhir*st_avgcost end rphretur,
                  hgb_kodesupplier kode,
                  sup_namasupplier supplier
            from tbmaster_prodmast, tbmaster_stock, tbmaster_hargabeli,tbmaster_supplier
            where prd_prdcd=st_prdcd
                  and prd_prdcd=hgb_prdcd
                  and hgb_kodesupplier=sup_kodesupplier
                  and st_lokasi='03' and hgb_tipe='2'
                  and prd_kodedepartement<>'42'
            order by prd_kodedivisi,prd_kodedepartement,prd_kodekategoribarang)AS A
      LEFT JOIN (select distinct (mstd_prdcd),min(mstd_tgldoc)PBAWAL
                from tbtr_mstran_d group by mstd_prdcd) AS B
      ON PLU=MSTD_PRDCD where stock <> '0'
