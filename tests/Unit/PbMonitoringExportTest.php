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
        $this->assertSame('POOUT', $export->headings()[0][6]);
    }

    public function test_export_headings_follow_the_selected_column_order_and_grouping(): void
    {
        $export = new PbMonitoringExport(
            collect([$this->row('1234560', 4)]),
            ['1234560'],
            [],
            ['namadept', 'avgqty_6m', 'avgqty_1m', 'avgmm_3m', 'dsi_6m', 'saran_order'],
        );

        $this->assertSame([
            ['DEPARTEMEN', 'Avg Qty', '', 'Avg Member', 'DSI', 'SARAN ORDER'],
            ['', '6M', '1M', '3M', '6M', ''],
        ], $export->headings());
        $this->assertSame(['GROCERY', 1, 1, 1, 1, 4], $export->map($export->collection()->sole()));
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
            'avgqty_1m' => 1,
            'avgqty_max' => 1,
            'avgmm_6m' => 1,
            'avgmm_3m' => 1,
            'avgmm_1m' => 1,
            'avgmm_max' => 1,
            'dsi_6m' => 1,
            'dsi_3m' => 1,
            'dsi_1m' => 1,
            'dsistock' => 1,
            'dsi_hari' => 1,
            'saran_order' => $saranOrder,
        ];
    }
}
