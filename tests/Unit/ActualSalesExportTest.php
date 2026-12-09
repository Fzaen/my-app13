<?php

namespace Tests\Unit;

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
}
