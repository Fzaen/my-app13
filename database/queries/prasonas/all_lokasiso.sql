SELECT (lso_koderak||'.'||lso_kodesubrak||'.'||lso_tiperak||'.'||lso_shelvingrak||'.'||lso_nourut) LOKASI,
lso_prdcd PLU,
prd_deskripsipanjang desk,
prd_frac frac,
lso_qty qty,
TO_CHAR(lso_modify_dt,'DD-MON-YY HH24:MI:SS') MODIFY,
lso_modify_BY user
from tbtr_lokasi_so
left join tbmaster_prodmast on lso_prdcd=prd_prdcd
WHERE lso_PRDCD IS NOT NULL
ORDER BY 1
