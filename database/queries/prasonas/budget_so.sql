SELECT BULAN ,BLN,MPP,NBH,SOIC,coalesce(MPP,0)+coalesce(NBH,0)+coalesce(SOIC,0) as TOTAL,SALES,ROUND(SALES*0.000375) as BUDGET,
ROUND((coalesce(MPP,0)+coalesce(NBH,0)+coalesce(SOIC,0))+(SALES*0.000375)) as SISA from (
select
to_char(TRJD_TRANSACTIONDATE,'YY-MM') BULAN,
to_char(TRJD_TRANSACTIONDATE,'MON-YY') BLN,
SUM(ROUND( CASE WHEN TRJD_TRANSACTIONTYPE='S' AND TRJD_TRANSACTIONDATE::DATE >='01-APR-22'
              THEN ( CASE WHEN TRJD_FLAGTAX2 ='Y' AND TRJD_CREATE_BY not in ('IDM','RT1','ID1','ID2') THEN TRJD_NOMINALAMT/(1+11/100.0)
              WHEN TRJD_FLAGTAX2 ='Y' AND TRJD_CREATE_BY in ('IDM','RT1','ID1','ID2') THEN TRJD_NOMINALAMT
              ELSE TRJD_NOMINALAMT END)
              WHEN TRJD_TRANSACTIONTYPE='R' AND TRJD_TRANSACTIONDATE::DATE >='01-APR-22'
              THEN (( CASE WHEN TRJD_FLAGTAX2 ='Y' AND TRJD_CREATE_BY not in ('IDM','RT1','ID1','ID2') THEN TRJD_NOMINALAMT/(1+11/100.0)
              WHEN TRJD_FLAGTAX2 ='Y' AND TRJD_CREATE_BY in ('IDM','RT1','ID1','ID2') THEN TRJD_NOMINALAMT
              ELSE TRJD_NOMINALAMT END) * -1)
              ELSE 0
              END,2)) SALES
from (
select * from TBTR_JUALDETAIL
union select * from tmp.TBTR_JUALDETAIL) as jd
				where TRJD_TRANSACTIONDATE::date
				BETWEEN ?::date AND ?::date
				-- BETWEEN '2024-10-01' AND '2025-09-30'
				group by to_char(TRJD_TRANSACTIONDATE,'YY-MM') ,
				to_char(TRJD_TRANSACTIONDATE,'MON-YY')) as Z
left join (SELECT to_char(MSTD_TGLDOC,'YY-MM') BLN1,
				SUM(case when MSTD_TYPETRN='H' then MSTD_GROSS END ) NBH,
				SUM(case when MSTD_TYPETRN='X' then MSTD_GROSS END ) MPP
				FROM (
				select * from TBTR_MSTRAN_D
				union select * from tmp.MSTRAN_D) as mstrand
				WHERE MSTD_TYPETRN in ('H','X') AND MSTD_RECORDID IS NULL
				AND MSTD_TGLDOC::date
				-- BETWEEN '2024-10-01' AND '2025-09-30'
				BETWEEN ?::date AND ?::date
				group by to_char(MSTD_TGLDOC,'YY-MM')) as A on BLN1=BULAN
left join (select * from (select to_char(rso_tglso,'YY-MM') BLN2,
				sum(rso_qtyreset*rso_avgcostreset) SOIC
				from tbtr_reset_soic
				where rso_tglsO::date
				BETWEEN ?::date AND ?::date
				-- BETWEEN '2024-10-01' AND '2025-09-30'
				group by to_char(rso_tglso,'YY-MM')order by 1)as ic25
				union
				(select to_char(tgl,'YY-MM') BLN2,
				sum(hasilreset) soic
				from tmp.soic_2024
				where tgl::date
				BETWEEN ?::date AND ?::date
				-- BETWEEN '2024-10-01' AND '2025-09-30'
				group by to_char(tgl,'YY-MM')))
					as B on BLN2=BULAN
ORDER BY BULAN
