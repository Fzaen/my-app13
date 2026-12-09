<?php

namespace Tests\Feature;

use App\Exports\SalesReportExport;
use App\Models\Auth\DatabaseUser;
use App\Models\ExportModel\LogisticsReport;
use App\Models\ExportModel\PromotionReport;
use App\Models\ExportModel\PurchaseOrderReport;
use App\Models\ExportModel\ReportCatalog;
use App\Models\ExportModel\SalesReport;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ExportPageTest extends TestCase
{
    public function test_guest_is_redirected_to_login_from_export_page(): void
    {
        $this->get('/data/export/sales')->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_open_export_page_with_sales_and_pb_reports(): void
    {
        $user = (new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']);

        $this->actingAs($user)
            ->get('/data/export/sales')
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('Data/Export/Export')
                    ->where('reportOptions', ReportCatalog::options())
                    ->etc()
            );
    }

    public function test_export_report_options_only_advertise_supported_filters(): void
    {
        $options = collect(ReportCatalog::options())->keyBy('value');

        $this->assertSame(
            ['plu', 'supplier'],
            $options->get('log-stock')['filters'],
        );
        $this->assertSame(
            [],
            $options->get('log-stock')['requiredFilters'],
        );
        $this->assertSame(
            ['member'],
            $options->get('promo-detail-mypoint')['requiredFilters'],
        );
        $this->assertSame(null, $options->get('pb-peritem'));
        $this->assertSame(1, $options->get('sales-perstruk')['maxPeriodMonths']);
        $this->assertSame(6, $options->get('pb-proses')['maxPeriodMonths']);
        $this->assertSame(1, $options->get('log-bpb-all')['maxPeriodMonths']);
        $this->assertNull($options->get('sales-permember')['maxPeriodMonths']);
        $this->assertSame(12, $options->get('sales-permember')['warningPeriodMonths']);
        $this->assertSame('Target Sales Member', $options->get('target-sales-member')['label']);
        $this->assertSame(['tglstart', 'tglend'], $options->get('target-sales-member')['filters']);
        $this->assertSame(['tglstart', 'tglend'], $options->get('target-sales-member')['requiredFilters']);
    }

    public function test_target_sales_member_export_only_contains_months_in_the_selected_period(): void
    {
        Excel::fake();

        $user = (new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']);
        $fileName = 'target-sales-member_2026-10-01_2026-12-31.xlsx';

        $this->actingAs($user)
            ->withSession(['selected_database' => 'spi1m_banjarbaru_sim'])
            ->post(route('sales.export.download'), [
                'laporan' => 'target-sales-member',
                'tglstart' => '2026-10-01',
                'tglend' => '2026-12-31',
            ])
            ->assertOk();

        Excel::assertDownloaded($fileName, function (SalesReportExport $export): bool {
            $query = $export->query();
            $sql = $query->toSql();
            $bindings = $query->getBindings();

            return $query->getConnection() === DB::connection('spi1m_banjarbaru_sim')
                && str_contains(strtolower($sql), '"tbmaster_customer"')
                && str_contains(strtolower($sql), '"tbmaster_user"')
                && str_contains(strtolower($sql), 'tm.tgt_kdmember as kdmember')
                && str_contains(strtolower($sql), 'tc.cus_namamember as nama')
                && str_contains(strtolower($sql), 'tc.cus_pic_member as idpic')
                && str_contains(strtolower($sql), 'tu.username as namapic')
                && str_contains(strtolower($sql), 'tm.tgt_tipe as tipe')
                && str_contains(strtolower($sql), 'tm.tgt_target as target')
                && str_contains(strtolower($sql), 'tm.tgt_tglawal as tglawal')
                && str_contains(strtolower($sql), 'tm.tgt_tglakhir as tglakhir')
                && str_contains(strtolower($sql), 'cus_kodeigr')
                && in_array('1M', $bindings, true)
                && str_contains($sql, '"SALES_OCT-26"')
                && str_contains($sql, '"SALES_NOV-26"')
                && str_contains($sql, '"SALES_DES-26"')
                && ! str_contains($sql, '"SALES_SEP-26"')
                && str_contains(strtolower($sql), "substr(jd.trjd_prdcd, 1, 6) || '0' not in")
                && str_contains(strtolower($sql), 'tbmaster_plunonpromo')
                && in_array('2026-10-01', $bindings, true)
                && in_array('2026-12-31', $bindings, true)
                && array_slice($export->headings(), 0, 8) === [
                    'KDMEMBER',
                    'NAMA',
                    'IDPIC',
                    'NAMAPIC',
                    'TIPE',
                    'TARGET',
                    'TGLAWAL',
                    'TGLAKHIR',
                ]
                && array_slice($export->headings(), 8) === [
                    'KUNJUNGAN_OCT-26', 'STRUK_OCT-26', 'PRODMIX_OCT-26', 'SALES_OCT-26', 'STATUS_OCT-26',
                    'KUNJUNGAN_NOV-26', 'STRUK_NOV-26', 'PRODMIX_NOV-26', 'SALES_NOV-26', 'STATUS_NOV-26',
                    'KUNJUNGAN_DES-26', 'STRUK_DES-26', 'PRODMIX_DES-26', 'SALES_DES-26', 'STATUS_DES-26',
                ]
                && count($query->columns) === count($export->headings());
        });
    }

    public function test_every_export_report_query_has_ordering_for_excel_chunking(): void
    {
        $filters = [
            'tglstart' => '2026-09-01',
            'tglend' => '2026-09-02',
            'member' => 'GJ8500',
        ];

        foreach (ReportCatalog::types() as $report) {
            $query = ReportCatalog::query($report, $filters, 'spi1m_banjarbaru_sim');

            $this->assertNotEmpty(
                $query->orders ?: $query->unionOrders,
                "The [{$report}] export query must define ordering before chunking.",
            );
        }
    }

    public static function previouslyFailingReports(): array
    {
        return [
            'active gift promotions' => ['promo-gift-aktif'],
            'restricted items' => ['promo-item-larangan'],
        ];
    }

    #[DataProvider('previouslyFailingReports')]
    public function test_previously_failing_reports_generate_an_xlsx(string $report): void
    {
        $export = new class($report, [], 'spi1m_banjarbaru_sim') extends SalesReportExport
        {
            public function query(): Builder
            {
                return parent::query()->limit(1);
            }
        };

        $xlsx = Excel::raw($export, \Maatwebsite\Excel\Excel::XLSX);

        $this->assertStringStartsWith('PK', $xlsx);
    }

    public function test_authenticated_user_can_download_sales_per_item_xlsx_with_distinct_member_and_supplier_filters(): void
    {
        Excel::fake();

        $user = (new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']);
        $fileName = 'sales-peritem_2026-09-01_2026-09-02.xlsx';

        $this->actingAs($user)
            ->withSession(['selected_database' => 'spi1m_banjarbaru_sim'])
            ->post(route('sales.export.download'), [
                'laporan' => 'sales-peritem',
                'tglstart' => '2026-09-01',
                'tglend' => '2026-09-02',
                'member' => 'GJ8500',
                'supplier' => 'S1483',
            ])
            ->assertOk();

        Excel::assertDownloaded($fileName, function (SalesReportExport $export): bool {
            $query = $export->query();
            $sql = strtolower($query->toSql());
            $bindings = $query->getBindings();

            return $query->getConnection() === DB::connection('spi1m_banjarbaru_sim')
                && str_contains($sql, 'trjd_cus_kodemember')
                && str_contains($sql, 'prd_kodesupplier')
                && in_array('GJ8500', $bindings, true)
                && in_array('S1483', $bindings, true)
                && count($query->columns) === count($export->headings());
        });
    }

    public static function otherSalesReports(): array
    {
        return [
            'sales per item member' => ['sales-peritem-member'],
            'member item detail' => ['exportmember-peritem'],
            'sales item per date' => ['sales-peritem-pertgl'],
            'sales item per month' => ['sales-peritem-perbulan'],
            'sales per member' => ['sales-permember'],
            'sales per member per month' => ['sales-permember-perbulan'],
            'sales per AWB' => ['sales-awb'],
            'sales per receipt' => ['sales-perstruk'],
            'sales armada by member' => ['seles-armada-month-bytglpb-member'],
            'sales armada by month' => ['seles-armada-month-bytglpb'],
            'sales per supplier' => ['sales-persupplier'],
            'sales per department' => ['sales-perdepartement'],
        ];
    }

    public static function purchaseOrderReports(): array
    {
        return [
            'PB per transaction date' => ['pb-pertanggal'],
            'PB orders in process' => ['pb-proses'],
            'PB process item detail' => ['pb-proses-item'],
            'PB shipping list' => ['pb-kirim-list'],
            'PB orders without PIN' => ['pb-belum-pin'],
            'PB pickup orders' => ['pb-ambil-spi'],
            'PB shipping requests' => ['pb-request-kirim'],
            'PB picking per date' => ['pb-picking-pertanggal'],
            'PB shipping per date' => ['pb-kirim-pertanggal'],
            'PB entry time' => ['pb-jam-masuk'],
            'PB backorder items' => ['pb-bark'],
            'PB handover status' => ['pb-sertim'],
        ];
    }

    public static function legacyMenuPurchaseOrderReports(): array
    {
        return [
            'PB orders in process' => ['pb-proses'],
            'PB process item detail' => ['pb-proses-item'],
            'PB shipping list' => ['pb-kirim-list'],
            'PB orders without PIN' => ['pb-belum-pin'],
            'PB pickup orders' => ['pb-ambil-spi'],
            'PB shipping requests' => ['pb-request-kirim'],
        ];
    }

    #[DataProvider('legacyMenuPurchaseOrderReports')]
    public function test_legacy_menu_pb_reports_execute_on_the_simulation_database(string $report): void
    {
        $filters = [
            'tglstart' => '2026-09-01',
            'tglend' => '2026-09-01',
        ];
        $rows = ReportCatalog::query($report, $filters, 'spi1m_banjarbaru_sim')
            ->limit(1)
            ->get();

        $this->assertInstanceOf(Collection::class, $rows);
    }

    public function test_pb_process_report_uses_an_indexable_inclusive_date_range(): void
    {
        $query = PurchaseOrderReport::forExport('pb-proses', [
            'tglstart' => '2026-09-01',
            'tglend' => '2026-09-01',
        ], 'spi1m_banjarbaru_sim');
        $sql = $query->toSql();

        $this->assertStringContainsString('"order_header"."obi_tglpb" >= ?', $sql);
        $this->assertStringContainsString('"order_header"."obi_tglpb" < ?', $sql);
        $this->assertContains('2026-09-01', $query->getBindings());
        $this->assertContains('2026-09-02', $query->getBindings());
    }

    public static function promotionReports(): array
    {
        return [
            'active cashback' => ['promo-cb-aktif'],
            'cashback by period' => ['promo-cb-periode'],
            'member MyPoint details' => ['promo-detail-mypoint'],
            'active gift' => ['promo-gift-aktif'],
            'all HO gifts' => ['promo-gift-allho'],
            'gift by period' => ['promo-gift-periode'],
            'restricted items' => ['promo-item-larangan'],
            'MyPoint balance' => ['promo-mypoint'],
            'transaction restrictions' => ['promo-pembatasan'],
            'items without promotion' => ['promo-tidak-ada-promo'],
        ];
    }

    public static function logisticsReports(): array
    {
        return [
            'all BPB items' => ['log-bpb-all'],
            'BPB from ICC' => ['log-bpb-icc'],
            'BPB noodles' => ['log-bpb-nodles'],
            'BPB supplier contact' => ['log-bpb-picsupplier'],
            'freshness and supplier returns' => ['log-kesegaran'],
            'SPI master' => ['log-master-spi'],
            'PB to MD' => ['log-pb-md'],
            'PO by all PLU' => ['log-po-all-plu'],
            'supplier service level' => ['log-sl-supplier'],
            'stock analysis' => ['log-stock'],
            'TAC by period' => ['log-tac'],
        ];
    }

    #[DataProvider('purchaseOrderReports')]
    public function test_authenticated_user_can_download_each_purchase_order_report(string $report): void
    {
        Excel::fake();

        $user = (new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']);
        $fileName = $this->expectedExportFileName($report, '2026-09-01', '2026-09-02');

        $this->actingAs($user)
            ->withSession(['selected_database' => 'spi1m_banjarbaru_sim'])
            ->post(route('sales.export.download'), [
                'laporan' => $report,
                'tglstart' => '2026-09-01',
                'tglend' => '2026-09-02',
            ])
            ->assertOk();

        Excel::assertDownloaded($fileName, function (SalesReportExport $export): bool {
            $query = $export->query();

            return $query->toSql() !== ''
                && count($query->columns) === count($export->headings());
        });
    }

    #[DataProvider('promotionReports')]
    public function test_authenticated_user_can_download_each_promotion_report(string $report): void
    {
        Excel::fake();

        $user = (new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']);
        $fileName = $this->expectedExportFileName($report, '2026-09-01', '2026-09-02');

        $this->actingAs($user)
            ->withSession(['selected_database' => 'spi1m_banjarbaru_sim'])
            ->post(route('sales.export.download'), [
                'laporan' => $report,
                'tglstart' => '2026-09-01',
                'tglend' => '2026-09-02',
                'member' => 'GJ8500',
            ])
            ->assertOk();

        Excel::assertDownloaded($fileName, function (SalesReportExport $export): bool {
            $query = $export->query();

            return $query->getConnection() === DB::connection('spi1m_banjarbaru_sim')
                && $query->toSql() !== ''
                && count($query->columns) === count($export->headings());
        });
    }

    #[DataProvider('logisticsReports')]
    public function test_authenticated_user_can_download_each_logistics_report(string $report): void
    {
        Excel::fake();

        $user = (new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']);
        $fileName = $this->expectedExportFileName($report, '2026-09-01', '2026-09-30');

        $this->actingAs($user)
            ->withSession(['selected_database' => 'spi1m_banjarbaru_sim'])
            ->post(route('sales.export.download'), [
                'laporan' => $report,
                'tglstart' => '2026-09-01',
                'tglend' => '2026-09-30',
                'plu' => '1234560',
                'member' => 'GJ8500',
            ])
            ->assertOk();

        Excel::assertDownloaded($fileName, function (SalesReportExport $export): bool {
            $query = $export->query();

            return $query->getConnection() === DB::connection('spi1m_banjarbaru_sim')
                && $query->toSql() !== ''
                && count($query->columns) === count($export->headings());
        });
    }

    public function test_stock_report_uses_the_latest_three_completed_months(): void
    {
        $this->travelTo('2026-10-14 09:00:00');

        $query = LogisticsReport::forExport('log-stock', [
            'tglstart' => '2026-09-01',
            'tglend' => '2026-09-30',
        ], 'spi1m_banjarbaru_sim');
        $sql = $query->toSql();

        $this->assertStringContainsString('RSL_QTY_07 + RSL_QTY_08 + RSL_QTY_09', $sql);
        $this->assertStringContainsString("SLV_PERIODE = '202609'", $sql);
        $this->assertStringContainsString("pid = '092026'", $sql);
        $this->assertStringContainsString('cus_kodeigr = ?', strtolower($sql));
        $this->assertContains('1M', $query->getBindings());
        $this->assertStringNotContainsString('202309', $sql);
        $this->assertSame(89, count($query->columns));
        $this->travelBack();
    }

    public function test_stock_export_downloads_without_dates_and_applies_supported_filters(): void
    {
        Excel::fake();

        $user = (new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']);

        $this->actingAs($user)
            ->withSession(['selected_database' => 'spi1m_banjarbaru_sim'])
            ->post(route('sales.export.download'), [
                'laporan' => 'log-stock',
                'plu' => '1234560',
                'supplier' => 'S1483',
            ])
            ->assertOk();

        Excel::assertDownloaded('log-stock.xlsx', function (SalesReportExport $export): bool {
            $bindings = $export->query()->getBindings();

            return in_array('1234560', $bindings, true)
                && in_array('S1483', $bindings, true)
                && ! in_array('2026-09-01', $bindings, true)
                && ! in_array('2026-09-30', $bindings, true);
        });
    }

    public function test_logistics_report_binds_dates_and_supplier_filter_values(): void
    {
        $maliciousSupplier = "S1483' OR 1=1 --";
        $query = LogisticsReport::forExport('log-tac', [
            'tglstart' => '2026-09-01',
            'tglend' => '2026-09-30',
            'supplier' => $maliciousSupplier,
        ], 'spi1m_banjarbaru_sim');

        $this->assertStringNotContainsString($maliciousSupplier, $query->toSql());
        $this->assertContains('2026-09-01', $query->getBindings());
        $this->assertContains('2026-09-30', $query->getBindings());
        $this->assertContains($maliciousSupplier, $query->getBindings());
    }

    #[DataProvider('otherSalesReports')]
    public function test_authenticated_user_can_download_each_additional_sales_report(string $report): void
    {
        Excel::fake();

        $user = (new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']);
        $fileName = sprintf('%s_2026-09-01_2026-09-02.xlsx', $report);

        $this->actingAs($user)
            ->withSession(['selected_database' => 'spi1m_banjarbaru_sim'])
            ->post(route('sales.export.download'), [
                'laporan' => $report,
                'tglstart' => '2026-09-01',
                'tglend' => '2026-09-02',
                'member' => 'GJ8500',
            ])
            ->assertOk();

        Excel::assertDownloaded($fileName, function (SalesReportExport $export): bool {
            $query = $export->query();

            return $query->getConnection() === DB::connection('spi1m_banjarbaru_sim')
                && $query->toSql() !== ''
                && count($query->columns) === count($export->headings());
        });
    }

    public function test_sales_export_writes_columns_with_matching_headings_as_text(): void
    {
        $export = new SalesReportExport('sales-peritem', [], 'spi1m_banjarbaru_sim');
        $worksheet = (new Spreadsheet)->getActiveSheet();
        $textHeadings = [
            'PLU',
            'PRDCD',
            'PRD_PRDCD',
            'KTP',
            'DEPT',
            'KATB',
            'DEP',
            'TRJD_PRDCD',
            'DIV',
            'MEMBER',
            'NOPB',
            'NOSTRUK',
            'KODESUPPLIER',
            'PB',
            'NOTRANS',
            'OBI_NOSJ',
            'OBI_COD_PINCODE',
            'POBI_NOCONTAINER',
            'OBI_URUT_PICK',
        ];

        foreach (range('A', 'S') as $index => $column) {
            $worksheet->setCellValue($column.'1', 'EXPORT_'.$textHeadings[$index].'_CODE');
            $cell = $worksheet->getCell($column.'2');

            $this->assertTrue($export->bindValue($cell, '001234'));
            $cell = $worksheet->getCell($column.'2');
            $this->assertSame(DataType::TYPE_STRING, $cell->getDataType());
            $this->assertSame('001234', $cell->getValue());
        }

        $worksheet->setCellValue('T1', 'QTY');
        $numericCell = $worksheet->getCell('T2');

        $export->bindValue($numericCell, 123);
        $numericCell = $worksheet->getCell('T2');

        $this->assertSame(DataType::TYPE_NUMERIC, $numericCell->getDataType());
        $this->assertSame(123, $numericCell->getValue());
    }

    public function test_mypoint_export_preserves_transaction_and_phone_identifiers_as_text(): void
    {
        $export = new SalesReportExport('promo-detail-mypoint', [], 'spi1m_banjarbaru_sim');
        $worksheet = (new Spreadsheet)->getActiveSheet();

        foreach (['TRX', 'NO_HP', 'TOKO'] as $index => $heading) {
            $column = chr(ord('A') + $index);
            $worksheet->setCellValue($column.'1', $heading);
            $cell = $worksheet->getCell($column.'2');

            $this->assertTrue($export->bindValue($cell, '001234'));
            $this->assertSame(DataType::TYPE_STRING, $cell->getDataType());
            $this->assertSame('001234', $cell->getValue());
        }
    }

    public function test_sales_export_rejects_an_end_date_before_the_start_date(): void
    {
        $user = (new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']);

        $this->actingAs($user)
            ->withSession(['selected_database' => 'spi1m_banjarbaru_sim'])
            ->post(route('sales.export.download'), [
                'laporan' => 'sales-peritem',
                'tglstart' => '2026-09-02',
                'tglend' => '2026-09-01',
            ])
            ->assertSessionHasErrors(['tglstart', 'tglend']);
    }

    public function test_sales_per_receipt_export_rejects_periods_longer_than_one_month(): void
    {
        $user = (new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']);

        $this->actingAs($user)
            ->withSession(['selected_database' => 'spi1m_banjarbaru_sim'])
            ->post(route('sales.export.download'), [
                'laporan' => 'sales-perstruk',
                'tglstart' => '2025-07-01',
                'tglend' => '2025-08-01',
            ])
            ->assertSessionHasErrors([
                'tglend' => 'Rentang laporan ini maksimal 1 bulan. Pilih tanggal yang lebih pendek.',
            ]);
    }

    public function test_aggregate_sales_per_member_export_allows_long_periods(): void
    {
        Excel::fake();

        $user = (new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']);

        $this->actingAs($user)
            ->withSession(['selected_database' => 'spi1m_banjarbaru_sim'])
            ->post(route('sales.export.download'), [
                'laporan' => 'sales-permember',
                'tglstart' => '2025-01-01',
                'tglend' => '2026-11-13',
            ])
            ->assertOk();

        Excel::assertDownloaded('sales-permember_2025-01-01_2026-11-13.xlsx');
    }

    public function test_sales_export_requires_dates_for_period_reports(): void
    {
        $user = (new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']);

        $this->actingAs($user)
            ->withSession(['selected_database' => 'spi1m_banjarbaru_sim'])
            ->post(route('sales.export.download'), [
                'laporan' => 'sales-peritem',
            ])
            ->assertSessionHasErrors(['tglstart', 'tglend']);
    }

    public function test_sales_export_rejects_a_report_that_is_not_supported(): void
    {
        $user = (new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']);

        $this->actingAs($user)
            ->withSession(['selected_database' => 'spi1m_banjarbaru_sim'])
            ->post(route('sales.export.download'), [
                'laporan' => 'not-a-sales-report',
                'tglstart' => '2026-09-01',
                'tglend' => '2026-09-02',
            ])
            ->assertSessionHasErrors(['laporan']);
    }

    public function test_member_item_detail_requires_a_member_code(): void
    {
        $user = (new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']);

        $this->actingAs($user)
            ->withSession(['selected_database' => 'spi1m_banjarbaru_sim'])
            ->post(route('sales.export.download'), [
                'laporan' => 'exportmember-peritem',
                'tglstart' => '2026-09-01',
                'tglend' => '2026-09-02',
            ])
            ->assertSessionHasErrors(['member']);
    }

    public function test_mypoint_detail_export_requires_a_member_code(): void
    {
        $user = (new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']);

        $this->actingAs($user)
            ->withSession(['selected_database' => 'spi1m_banjarbaru_sim'])
            ->post(route('sales.export.download'), [
                'laporan' => 'promo-detail-mypoint',
                'tglstart' => '2026-09-01',
                'tglend' => '2026-09-02',
            ])
            ->assertSessionHasErrors(['member']);
    }

    public function test_mypoint_report_binds_date_and_member_filters_as_values(): void
    {
        $query = PromotionReport::forExport('promo-mypoint', [
            'tglstart' => '2026-09-01',
            'tglend' => '2026-09-30',
            'member' => 'GJ8500',
        ], 'spi1m_banjarbaru_sim');

        $this->assertContains('2026-09-01', $query->getBindings());
        $this->assertContains('2026-09-30', $query->getBindings());
        $this->assertContains('GJ8500', $query->getBindings());
        $this->assertSame(11, count($query->columns));
    }

    public function test_sales_report_query_uses_the_currently_selected_connection(): void
    {
        $previousConnection = DB::getDefaultConnection();
        DB::setDefaultConnection('spi1m_banjarbaru_sim');

        try {
            $query = SalesReport::salesPerItem([
                'tglstart' => '2026-09-01',
                'tglend' => '2026-09-02',
            ]);

            $this->assertSame(DB::connection('spi1m_banjarbaru_sim'), $query->getConnection());
        } finally {
            DB::setDefaultConnection($previousConnection);
        }
    }

    public function test_purchase_order_report_query_uses_the_currently_selected_connection(): void
    {
        $previousConnection = DB::getDefaultConnection();
        DB::setDefaultConnection('spi1m_banjarbaru_sim');

        try {
            $query = PurchaseOrderReport::forExport('pb-pertanggal', [
                'tglstart' => '2026-09-01',
                'tglend' => '2026-09-02',
            ]);

            $this->assertSame(DB::connection('spi1m_banjarbaru_sim'), $query->getConnection());
        } finally {
            DB::setDefaultConnection($previousConnection);
        }
    }

    private function expectedExportFileName(string $report, string $startDate, string $endDate): string
    {
        $period = ReportCatalog::supportsFilter($report, 'tglstart')
            ? sprintf('_%s_%s', $startDate, $endDate)
            : '';

        return $report.$period.'.xlsx';
    }
}
