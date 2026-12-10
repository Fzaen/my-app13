<?php

namespace Tests\Unit;

use App\Exports\ActualSalesCashbackExport;
use App\Exports\ActualSalesExport;
use PHPUnit\Framework\TestCase;
use stdClass;

class ActualSalesExportTest extends TestCase
{
    public function test_export_rows_follow_the_visible_table_order(): void
    {
        $firstRow = $this->row('first', 'PB-001');
        $secondRow = $this->row('second', 'PB-002');
        $export = new ActualSalesExport(
            collect([$firstRow, $secondRow]),
            ['second', 'first'],
        );

        $rows = $export->collection();

        $this->assertSame(['second', 'first'], $rows->pluck('row_key')->all());
        $this->assertSame('PB-002', $export->map($rows->first())[0]);
    }

    public function test_cashback_export_rows_follow_the_visible_table_order(): void
    {
        $firstRow = $this->cashbackRow('first', 'PB-001');
        $secondRow = $this->cashbackRow('second', 'PB-002');
        $export = new ActualSalesCashbackExport(
            collect([$firstRow, $secondRow]),
            ['second', 'first'],
        );

        $rows = $export->collection();

        $this->assertSame(['second', 'first'], $rows->pluck('row_key')->all());
        $this->assertSame('PB-002', $export->map($rows->first())[3]);
    }

    private function row(string $rowKey, string $purchaseNumber): stdClass
    {
        return (object) [
            'row_key' => $rowKey,
            'nopb' => $purchaseNumber,
            'tglpb' => '05-Dec-26',
            'trjd_cus_kodemember' => 'MEMBER',
            'trjd' => 'TRX',
            'jh' => 'TRX',
            'header_amt' => 100,
            'detail_amt' => 100,
            'selisih' => 0,
            'status_perbandingan' => 'Sama',
        ];
    }

    private function cashbackRow(string $rowKey, string $receiptKey): stdClass
    {
        return (object) [
            'row_key' => $rowKey,
            'kode_member' => 'MEMBER',
            'tglpb' => '2026-12-05',
            'nopb' => 'PB-001',
            'pbstruk' => $receiptKey,
            'tgl_trans' => '2026-12-05',
            'total_cborder_klikigr' => 100,
            'total_cbreal_klikigr' => 100,
            'total_cbmpromosi' => 100,
            'total_cb_promosi' => 100,
            'total_qtymcb' => 1,
            'status_perbandingan_total' => 'SEMUA SAMA',
        ];
    }
}
