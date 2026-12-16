SELECT (lks_koderak||'.'||lks_kodesubrak||'.'||lks_tiperak||'.'||lks_shelvingrak||'.'||lks_nourut) LOKASI,
lks_prdcd PLU,
prd_deskripsipanjang desk,
prd_frac frac,
lks_qty qty,
TO_CHAR(lks_modify_dt,'DD-MON-YY HH24:MI:SS') MODIFY,
lks_modify_BY user,
to_char(lks_expdate,'DD-MON-YY') EXPIRED
from tbmaster_lokasi
left join tbmaster_prodmast on lks_prdcd=prd_prdcd
WHERE LKS_PRDCD IS NOT NULL
ORDER BY 1
