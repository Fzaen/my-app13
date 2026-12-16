<?php

namespace Tests\Feature;

use App\Exports\PbMonitoringExport;
use App\Models\Auth\DatabaseUser;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class MonitoringPbTest extends TestCase
{
    private const DATABASE_SITE = 'spi1m_banjarbaru_sim';

    public function test_guest_is_redirected_to_login_from_monitoring_pb(): void
    {
        $this->get(route('monitoring.pb'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_receives_the_complete_monitoring_pb_table(): void
    {
        $user = (new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']);

        $queries = DB::connection(self::DATABASE_SITE)->pretend(function () use ($user): void {
            $this->actingAs($user)
                ->withSession(['selected_database' => self::DATABASE_SITE])
                ->get(route('monitoring.pb'))
                ->assertOk();
        });

        $monitoringQuery = collect($queries)->first(
            fn (array $query): bool => str_contains(strtolower($query['query']), 'sales_base'),
        );

        $this->assertNotNull($monitoringQuery);
        $sql = strtolower($monitoringQuery['query']);
        $this->assertStringContainsString('from raw_calc', $sql);
        $this->assertStringContainsString('as poout', $sql);
        $this->assertStringContainsString('stockctn_raw + poout_raw', $sql);
        $this->assertStringContainsString("coalesce(tp.prd_kodetag, 'b') not in ('h', 'a', 'n', 'o', 'x')", $sql);
        $this->assertStringContainsString('as avgqty_cm', $sql);
        $this->assertStringContainsString('as avgmm_cm', $sql);
        $this->assertStringContainsString('as dsi_cm', $sql);
        $this->assertStringNotContainsString('as avgqty_1m', $sql);
        $this->assertStringContainsString(
            "tj.trjd_transactiondate >= (date_trunc('month', current_date) - interval '12 months')",
            $sql,
        );
        $this->assertStringContainsString(
            "tj.trjd_transactiondate < (date_trunc('month', current_date) + interval '1 month')",
            $sql,
        );
        $this->assertStringContainsString("where hgb_tipe = '2'", $sql);
        $this->assertStringContainsString('hgb_kodesupplier as kodesupp', $sql);
        $this->assertStringContainsString('sup_namasupplier as supplier', $sql);
        $this->assertStringContainsString('as saran_order', $sql);
        $this->assertStringContainsString('kodesupp', $sql);
        $this->assertStringContainsString('supplier', $sql);
    }

    public function test_monitoring_pb_export_rejects_negative_order_quantities(): void
    {
        $this->actingAs((new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']))
            ->postJson(route('monitoring.pb.export'), [
                'plu_order' => ['1234560'],
                'saran_order' => ['1234560' => -1],
                'columns' => ['plu', 'saran_order'],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['saran_order.1234560']);
    }

    public function test_authenticated_user_can_export_the_monitoring_pb_table(): void
    {
        Excel::fake();
        $user = (new DatabaseUser)->forceFill(['userid' => 'SIM-TEST']);

        DB::connection(self::DATABASE_SITE)->pretend(function () use ($user): void {
            $this->actingAs($user)
                ->withSession(['selected_database' => self::DATABASE_SITE])
                ->post(route('monitoring.pb.export'), [
                    'plu_order' => [],
                    'saran_order' => [],
                    'columns' => PbMonitoringExport::columnKeys(),
                ])
                ->assertOk();
        });

        Excel::assertDownloaded(
            'monitoring-pb.xlsx',
            fn (PbMonitoringExport $export): bool => array_slice($export->headings()[0], -2)
                === ['KODESUPP', 'SUPPLIER'],
        );
    }

    public function test_monitoring_pb_excel_export_has_merged_group_headers_and_selected_columns(): void
    {
        $columns = ['namadept', 'plu', 'avgqty_6m', 'avgqty_cm', 'avgmm_6m', 'dsi_6m', 'saran_order'];
        $row = (object) array_fill_keys(PbMonitoringExport::columnKeys(), 1);
        $row->plu = '1234560';
        $row->namadept = 'GROCERY';
        $export = new PbMonitoringExport(collect([$row]), ['1234560'], [], $columns);
        $tempPath = tempnam(sys_get_temp_dir(), 'pb-monitoring-');

        $this->assertNotFalse($tempPath);

        try {
            file_put_contents($tempPath, Excel::raw($export, ExcelFormat::XLSX));
            $sheet = IOFactory::load($tempPath)->getActiveSheet();

            $this->assertSame('Avg Qty', $sheet->getCell('C1')->getValue());
            $this->assertSame('CM', $sheet->getCell('D2')->getValue());
            $this->assertSame('GROCERY', $sheet->getCell('A3')->getValue());
            $this->assertSame('1234560', $sheet->getCell('B3')->getValue());
            $this->assertSame('G', $sheet->getHighestColumn());
            $this->assertArrayHasKey('C1:D1', $sheet->getMergeCells());
            $this->assertArrayHasKey('A1:A2', $sheet->getMergeCells());
        } finally {
            unlink($tempPath);
        }
    }

    public function test_guest_is_redirected_to_login_from_monitoring_pb_export(): void
    {
        $this->post(route('monitoring.pb.export'), [
            'plu_order' => [],
            'saran_order' => [],
        ])->assertRedirect(route('login'));
    }
}
