<?php

namespace App\Models\FrontEnd;

use App\Models\ExportModel\PromotionCheck;
use App\Models\ExportModel\SalesReport;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

class MemberInfo extends Model
{
    protected $table = 'tbmaster_customer';

    public $timestamps = false;

    /** @return Collection<int, stdClass> */
    public function searchMembers(string $search, ?string $connectionName = null): Collection
    {
        $connection = DB::connection($connectionName);
        $memberIgrCode = PromotionCheck::memberIgrCode($connection->getName());
        $pattern = '%'.mb_strtolower(trim($search)).'%';

        return $connection->table($this->getTable().' as customer')
            ->select([
                'customer.cus_kodemember as member_code',
                'customer.cus_namamember as member_name',
                'customer.cus_hpmember as phone',
            ])
            ->whereNotNull('customer.cus_tglregistrasi')
            ->whereNull('customer.cus_recordid')
            ->where('customer.cus_flagmemberkhusus', 'Y')
            ->where('customer.cus_kodeigr', $memberIgrCode)
            ->where(function ($query) use ($pattern): void {
                $query->whereRaw('LOWER(customer.cus_kodemember) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(customer.cus_namamember) LIKE ?', [$pattern])
                    ->orWhereRaw("COALESCE(customer.cus_hpmember, '') LIKE ?", [$pattern]);
            })
            ->orderBy('customer.cus_kodemember')
            ->limit(20)
            ->get();
    }

    /** @return array<string, mixed>|null */
    public function findByCode(string $memberCode, ?string $connectionName = null): ?array
    {
        $connection = DB::connection($connectionName);
        $memberIgrCode = PromotionCheck::memberIgrCode($connection->getName());
        $member = $connection
            ->table($this->getTable().' as customer')
            ->leftJoin('tbmaster_outlet as outlet', 'customer.cus_kodeoutlet', '=', 'outlet.out_kodeoutlet')
            ->leftJoin('tbmaster_suboutlet as suboutlet', 'customer.cus_kodesuboutlet', '=', 'suboutlet.sub_kodesuboutlet')
            ->leftJoin('tbmaster_customercrm as crm', 'customer.cus_kodemember', '=', 'crm.crm_kodemember')
            ->leftJoin('tbmaster_cabang as branch', 'customer.cus_kodeigr', '=', 'branch.cab_kodecabang')
            ->leftJoin('tbmaster_segmentasi as segment', 'crm.crm_idsegment', '=', 'segment.seg_id')
            ->select([
                'customer.cus_kodemember as member_code',
                'customer.cus_namamember as member_name',
                'customer.cus_tglregistrasi as registered_at',
                'customer.cus_hpmember as phone',
                'customer.cus_recordid as record_status',
                'branch.cab_namacabang as branch',
            ])
            ->selectRaw("COALESCE(customer.cus_alamatmember5, '') AS address")
            ->selectRaw("COALESCE(customer.cus_alamatmember6, '') AS city")
            ->selectRaw("COALESCE(customer.cus_kodeoutlet, '') || ' / ' || COALESCE(outlet.out_namaoutlet, '') AS outlet")
            ->selectRaw("COALESCE(customer.cus_kodesuboutlet, '') || ' / ' || COALESCE(suboutlet.sub_namasuboutlet, '') AS suboutlet")
            ->selectRaw("COALESCE(CAST(crm.crm_idsegment AS TEXT), '') || ' / ' || COALESCE(segment.seg_nama, '') AS segment")
            ->selectRaw('crm.crm_email AS email')
            ->selectRaw("CASE WHEN customer.cus_flagmemberkhusus = 'Y' THEN 'MERAH' ELSE 'BIRU' END AS member_type")
            ->selectRaw("CASE WHEN COALESCE(customer.cus_recordid, '2') = '1' THEN 'NON AKTIF' ELSE 'AKTIF' END AS status")
            ->where('customer.cus_kodemember', $memberCode)
            ->where('customer.cus_kodeigr', $memberIgrCode)
            ->first();

        if ($member === null) {
            return null;
        }

        return [
            ...(array) $member,
            'points' => $this->pointSummary($memberCode, $connectionName),
        ];
    }

    public function hasMember(string $memberCode, ?string $connectionName = null): bool
    {
        $connection = DB::connection($connectionName);

        return $connection
            ->table($this->getTable())
            ->where('cus_kodemember', $memberCode)
            ->where('cus_kodeigr', PromotionCheck::memberIgrCode($connection->getName()))
            ->exists();
    }

    /** @return Collection<int, stdClass> */
    public function recentPurchases(string $memberCode, ?string $connectionName = null): Collection
    {
        return $this->salesDetails($connectionName)
            ->where('detail.trjd_cus_kodemember', $memberCode)
            ->selectRaw('detail.trjd_transactiondate::date AS purchase_date')
            ->selectRaw('SUM('.SalesReport::salesNetExpression().') AS amount')
            ->selectRaw(SalesReport::itemCountExpression().' AS products')
            ->selectRaw(SalesReport::receiptCountExpression().' AS receipts')
            ->groupByRaw('detail.trjd_transactiondate::date')
            ->orderByDesc('purchase_date')
            ->limit(5)
            ->get();
    }

    /** @return Collection<int, stdClass> */
    public function recentVisits(string $memberCode, ?string $connectionName = null): Collection
    {
        $temporarySchema = config('database.temporary_schema', 'tmp');

        return DB::connection($connectionName)
            ->table($temporarySchema.'.kunjungan_surveyor')
            ->select([
                'svy_surveyor as surveyor',
                'svy_jenis as type',
                'svy_kunjungan as status',
                'svy_keterangan as notes',
                'svy_tglkunjungan as visited_at',
                'svy_foto as photo',
                'svy_lat as latitude',
                'svy_long as longitude',
                'svy_tglinput as created_at',
            ])
            ->where('svy_mm', $memberCode)
            ->orderByDesc('svy_tglkunjungan')
            ->limit(10)
            ->get();
    }

    /** @return Collection<int, stdClass> */
    public function receipts(string $memberCode, ?string $connectionName = null): Collection
    {
        $connection = DB::connection($connectionName);
        $pickupOrders = $connection->table('tbtr_obi_h')
            ->where('obi_recid', '6')
            ->selectRaw("TO_CHAR(obi_tglpb, 'DD-MON-YY') AS pickup_date")
            ->selectRaw('SUBSTR(obi_nopb, 1, 7) AS order_number')
            ->selectRaw(
                "TO_CHAR(obi_tglstruk::date, 'YYYYMMDD') || obi_kdstation || obi_cashierid || obi_nostruk || obi_tipe AS transaction_key",
            );
        $transactionKey = $this->salesDetailTransactionKey();

        return $this->salesDetails($connection->getName())
            ->leftJoinSub($pickupOrders, 'pickup', function ($join) use ($transactionKey): void {
                $join->whereRaw('pickup.transaction_key = '.$transactionKey);
            })
            ->where('detail.trjd_cus_kodemember', $memberCode)
            ->selectRaw('pickup.pickup_date AS pickup_date')
            ->selectRaw('pickup.order_number AS order_number')
            ->selectRaw('detail.trjd_transactiondate AS transaction_date')
            ->selectRaw($transactionKey.' AS transaction_code')
            ->selectRaw('detail.trjd_cashierstation AS cashier_station')
            ->selectRaw('detail.trjd_create_by AS cashier_id')
            ->selectRaw('SUM('.SalesReport::grossExpression().') AS gross')
            ->groupBy(
                'pickup.pickup_date',
                'pickup.order_number',
                'detail.trjd_transactiondate',
                'detail.trjd_cashierstation',
                'detail.trjd_create_by',
                'detail.trjd_transactionno',
                'detail.trjd_transactiontype',
            )
            ->orderByDesc('detail.trjd_transactiondate')
            ->limit(50)
            ->get();
    }

    /** @return array<string, int> */
    public function pointSummary(string $memberCode, ?string $connectionName = null): array
    {
        $connection = DB::connection($connectionName);
        $earning = $connection->table('tbtr_perolehanmypoin')
            ->where('por_kodemember', $memberCode)
            ->selectRaw("COALESCE(SUM(CASE WHEN COALESCE(por_flagupdate, 'N') = 'Y' THEN por_perolehanpoint ELSE 0 END), 0) AS earned")
            ->selectRaw("COALESCE(SUM(CASE WHEN COALESCE(por_flagupdate, 'N') <> 'Y' THEN por_perolehanpoint ELSE 0 END), 0) AS failed")
            ->selectRaw('COUNT(DISTINCT por_kodemypoin) AS earned_phone_count')
            ->first();
        $redemption = $connection->table('tbtr_penukaranmypoin')
            ->where('pot_kodemember', $memberCode)
            ->selectRaw('COALESCE(SUM(pot_penukaranpoint), 0) AS redeemed')
            ->selectRaw('COALESCE(SUM(pot_redeempoint), 0) AS redeemed_points')
            ->selectRaw('COUNT(DISTINCT pot_kodemypoin) AS redeemed_phone_count')
            ->first();

        $earned = (int) $earning->earned;
        $failed = (int) $earning->failed;
        $redeemed = (int) $redemption->redeemed;
        $redeemedPoints = (int) $redemption->redeemed_points;

        return [
            'earned' => $earned,
            'failed' => $failed,
            'earned_phone_count' => (int) $earning->earned_phone_count,
            'redeemed' => $redeemed,
            'redeemed_points' => $redeemedPoints,
            'redeemed_phone_count' => (int) $redemption->redeemed_phone_count,
            'balance' => $earned - $redeemed - $redeemedPoints,
        ];
    }

    /** @return Collection<int, stdClass> */
    public function pointTransactions(string $memberCode, ?string $connectionName = null): Collection
    {
        $connection = DB::connection($connectionName);
        $earnings = $connection->table('tbtr_perolehanmypoin')
            ->where('por_kodemember', $memberCode)
            ->selectRaw("'Perolehan' AS transaction_type")
            ->selectRaw('por_kodetransaksi AS transaction_code')
            ->selectRaw('por_perolehanpoint AS points')
            ->selectRaw('0 AS redeemed_points')
            ->selectRaw('por_kodemypoin AS phone')
            ->selectRaw('por_create_dt AS created_at')
            ->selectRaw("COALESCE(por_flagupdate, 'N') AS status");
        $redemptions = $connection->table('tbtr_penukaranmypoin')
            ->where('pot_kodemember', $memberCode)
            ->selectRaw("'Penukaran' AS transaction_type")
            ->selectRaw('pot_kodetransaksi AS transaction_code')
            ->selectRaw('pot_penukaranpoint AS points')
            ->selectRaw('pot_redeempoint AS redeemed_points')
            ->selectRaw('pot_kodemypoin AS phone')
            ->selectRaw('pot_create_dt AS created_at')
            ->selectRaw('NULL AS status');

        return $connection->query()
            ->fromSub($earnings->unionAll($redemptions), 'point_transaction')
            ->select([
                'transaction_type',
                'transaction_code',
                'points',
                'redeemed_points',
                'phone',
                'created_at',
                'status',
            ])
            ->orderByDesc('created_at')
            ->limit(500)
            ->get();
    }

    /** @return Collection<int, array{month: string, gross: float, sales: float, margin: float, variants: int, receipts: int}> */
    public function monthlySales(string $memberCode, ?string $connectionName = null): Collection
    {
        $monthExpression = "TO_CHAR(detail.trjd_transactiondate, 'YYYY-MM')";
        $currentMonth = today()->startOfMonth();
        $start = $currentMonth->copy()->subMonths(11);
        $salesByMonth = $this->salesDetails($connectionName)
            ->leftJoin('tbmaster_prodmast as product', 'detail.trjd_prdcd', '=', 'product.prd_prdcd')
            ->where('detail.trjd_cus_kodemember', $memberCode)
            ->whereBetween('detail.trjd_transactiondate', [$start, today()->endOfDay()])
            ->selectRaw($monthExpression.' AS month')
            ->selectRaw('SUM('.SalesReport::grossExpression().') AS gross')
            ->selectRaw('SUM('.SalesReport::salesNetExpression().') AS sales')
            ->selectRaw('SUM('.SalesReport::marginExpression().') AS margin')
            ->selectRaw(SalesReport::itemCountExpression().' AS variants')
            ->selectRaw(SalesReport::receiptCountExpression().' AS receipts')
            ->groupByRaw($monthExpression)
            ->orderBy('month')
            ->get()
            ->keyBy('month');

        return collect(range(0, 11))->map(function (int $offset) use ($currentMonth, $salesByMonth): array {
            $month = $currentMonth->copy()->subMonths(11 - $offset);
            $row = $salesByMonth->get($month->format('Y-m'));

            return [
                'month' => $month->format('Y-m'),
                'gross' => (float) ($row->gross ?? 0),
                'sales' => (float) ($row->sales ?? 0),
                'margin' => (float) ($row->margin ?? 0),
                'variants' => (int) ($row->variants ?? 0),
                'receipts' => (int) ($row->receipts ?? 0),
            ];
        });
    }

    public function salesDetails(?string $connectionName = null): Builder
    {
        $connection = DB::connection($connectionName);
        $temporarySchema = config('database.temporary_schema', 'tmp');
        $details = $connection->table('tbtr_jualdetail')
            ->union($connection->table($temporarySchema.'.tbtr_jualdetail'));

        return $connection->query()->fromSub($details, 'detail');
    }

    public function hasReceipt(
        string $memberCode,
        string $transactionCode,
        ?string $connectionName = null,
    ): bool {
        return $this->salesDetails($connectionName)
            ->where('detail.trjd_cus_kodemember', $memberCode)
            ->whereRaw($this->salesDetailTransactionKey().' = ?', [$transactionCode])
            ->exists();
    }

    public function salesItemDetails(
        string $memberCode,
        ?string $connectionName = null,
        ?string $transactionCode = null,
    ): Builder {
        $connection = DB::connection($connectionName);
        $memberIgrCode = PromotionCheck::memberIgrCode($connection->getName());
        $query = $this->salesDetails($connection->getName())
            ->leftJoin('tbmaster_prodmast as product', 'detail.trjd_prdcd', '=', 'product.prd_prdcd')
            ->leftJoin('tbmaster_customer as customer', function ($join) use ($memberIgrCode): void {
                $join->on('detail.trjd_cus_kodemember', '=', 'customer.cus_kodemember')
                    ->where('customer.cus_kodeigr', $memberIgrCode);
            })
            ->where('detail.trjd_cus_kodemember', $memberCode);

        if ($transactionCode !== null) {
            $query->whereRaw($this->salesDetailTransactionKey().' = ?', [$transactionCode]);
        }

        return $query
            ->selectRaw('detail.trjd_cus_kodemember AS kode')
            ->selectRaw('customer.cus_namamember AS nama')
            ->selectRaw('detail.trjd_prdcd AS plu')
            ->selectRaw('product.prd_deskripsipanjang AS deskripsi')
            ->selectRaw('detail.trjd_create_by AS kasir')
            ->selectRaw('detail.trjd_cashierstation AS kassa')
            ->selectRaw('detail.trjd_transactionno AS struk')
            ->selectRaw('detail.trjd_quantity AS qty')
            ->selectRaw('SUM('.SalesReport::salesNetExpression().') AS rupiah')
            ->selectRaw('SUM('.SalesReport::marginExpression().') AS margin')
            ->selectRaw('detail.trjd_transactiondate AS tanggalbelanja')
            ->groupBy(
                'detail.trjd_cus_kodemember',
                'customer.cus_namamember',
                'detail.trjd_prdcd',
                'product.prd_deskripsipanjang',
                'detail.trjd_create_by',
                'detail.trjd_cashierstation',
                'detail.trjd_transactionno',
                'detail.trjd_quantity',
                'detail.trjd_transactiondate',
            )
            ->orderByDesc('detail.trjd_transactiondate');
    }

    private function salesDetailTransactionKey(): string
    {
        return "TO_CHAR(detail.trjd_transactiondate, 'YYYYMMDD') || detail.trjd_cashierstation || detail.trjd_create_by || detail.trjd_transactionno || detail.trjd_transactiontype";
    }
}
