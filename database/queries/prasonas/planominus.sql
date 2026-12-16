SELECT
                div,
                lks_prdcd,
                DESK,
                FRC,
                T_IGR,
                ket,
                LPP1,
                (lks_koderak||'.'||lks_kodesubrak||'.'||lks_tiperak||'.'||lks_shelVingrak||'.'||lks_nourut) ALAMAT,
                lks_qty PLANO
                from tbmaster_lokasi
                LEFT JOIN ( SELECT  DIV,
                                    PLUIGR,
                                    PLUIDM,
                                    DESK,
                                    FRC,
                                    T_IGR,
                                    LPP1
                                    FROM (
                                    SELECT  DISTINCT(case when prd_prdcd   is null then prc_pluigr else prd_prdcd end) PLUIGR,
                                            case when prd_plumcg  is null then prc_pluidm else prd_plumcg end PLUIDM,
                                            PRD_DESKRIPSIPANJANG DESK,
                                            PRD_FRAC FRC,
                                            PRD_KODEDIVISI DIV,
                                            PRD_KODETAG T_IGR,
                                            LPP1
                                    from tbmaster_prodmast
                                    left join (select PRC_PLUIGR,PRC_PLUIDM,PRC_KODETAG from tbmaster_prodcrm) as e on prd_plumcg=prc_pluidm
                                    left join (select pluidm PLUIDM2 from  depo_list_idm ) as d on prd_plumcg=PLUIDM2
                                    left join (select st_prdcd PLUSTOCK1,  COALESCE(st_saldoakhir,0) LPP1
                                            from tbmaster_stock where st_lokasi='01'
                                            ) as c on prd_prdcd=PLUSTOCK1
                                    where prd_prdcd like '%0'
                                    ) as a
                            ) as b ON lks_prdcd=PLUIGR
                left join tmp.wsn_flag on lks_prdcd=pluf
                where LKS_QTY < 0
