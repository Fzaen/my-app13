<?php

namespace Tests\Unit;

use App\Exports\PbMonitoringExport;
use PHPUnit\Framework\TestCase;
use stdClass;

class PbMonitoringExportTest extends TestCase
{
    public function test_saran_order_override_is_applied_only_to_the_exported_row(): void
    {
        $sourceRow = $this->row('1234560', 4);
        $export = new PbMonitoringExport(
            collect([$sourceRow]),
            ['1234560'],
            ['1234560' => 9],
            PbMonitoringExport::columnKeys(),
        );

        $exportedRow = $export->collection()->sole();

        $this->assertSame(9, $exportedRow->saran_order);
        $this->assertSame(4, $sourceRow->saran_order);
        $this->assertSame(9, $export->map($exportedRow)[20]);
        $this->assertSame(['S0001', 'SUPPLIER NAME'], array_slice($export->map($exportedRow), -2));
        $this->assertSame('POOUT', $export->headings()[0][6]);
        $this->assertSame(['KODESUPP', 'SUPPLIER'], array_slice($export->headings()[0], -2));
    }

    public function test_export_headings_follow_the_selected_column_order_and_grouping(): void
    {
        $export = new PbMonitoringExport(
            collect([$this->row('1234560', 4)]),
            ['1234560'],
            [],
            ['namadept', 'avgqty_6m', 'avgqty_cm', 'avgmm_3m', 'dsi_6m', 'saran_order'],
        );

        $this->assertSame([
            ['DEPARTEMEN', 'Avg Qty', '', 'Avg Member', 'DSI', 'SARAN ORDER'],
            ['', '6M', 'CM', '3M', '6M', ''],
        ], $export->headings());
        $this->assertSame(['GROCERY', 1, 1, 1, 1, 4], $export->map($export->collection()->sole()));
    }

    public function test_estimated_dsi_uses_the_exported_saran_order_override(): void
    {
        $row = $this->row('1234560', 4);
        $row->stockctn = 10;
        $row->poout = 5;
        $row->avgqty_3m = 2;
        $export = new PbMonitoringExport(
            collect([$row]),
            ['1234560'],
            ['1234560' => 9],
            ['estimasi_dsi'],
        );

        $this->assertSame(12.0, $export->map($export->collection()->sole())[0]);
    }

    public function test_estimated_dsi_is_blank_when_three_month_average_is_zero(): void
    {
        $row = $this->row('1234560', 4);
        $row->avgqty_3m = 0;
        $export = new PbMonitoringExport(
            collect([$row]),
            ['1234560'],
            [],
            ['estimasi_dsi'],
        );

        $this->assertNull($export->map($export->collection()->sole())[0]);
    }

    private function row(string $plu, int $saranOrder): stdClass
    {
        return (object) [
            'namadept' => 'GROCERY',
            'plu' => $plu,
            'desk' => 'PRODUCT',
            'frac' => 1,
            'tagigr' => 'A',
            'stockctn' => 1,
            'poout' => 2,
            'avgqty_6m' => 1,
            'avgqty_3m' => 1,
            'avgqty_cm' => 1,
            'avgqty_max' => 1,
            'avgmm_6m' => 1,
            'avgmm_3m' => 1,
            'avgmm_cm' => 1,
            'avgmm_max' => 1,
            'dsi_6m' => 1,
            'dsi_3m' => 1,
            'dsi_cm' => 1,
            'dsistock' => 1,
            'dsi_hari' => 1,
            'saran_order' => $saranOrder,
            'kodesupp' => 'S0001',
            'supplier' => 'SUPPLIER NAME',
        ];
    }
}
