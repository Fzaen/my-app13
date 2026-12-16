SELECT
lks_prdcd,
prd_deskripsipanjang desk,
prd_frac,
prd_kodetag,
(lks_koderak||'.'||lks_kodesubrak||'.'||lks_tiperak||'.'||lks_shelVingrak||'.'||lks_nourut) alamat,
lks_qty
from tbmaster_lokasi
left join tbmaster_prodmast on lks_prdcd=prd_prdcd
where lks_tiperak='S' and coalesce(lks_qty,0)<= 0 and lks_prdcd is not null
