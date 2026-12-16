<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use stdClass;
use UnexpectedValueException;

class PbMonitoringExport extends TextColumnValueBinder implements FromCollection, WithEvents, WithHeadings, WithMapping
{
    /**
     * @var array<string, array{label: string, group: string|null}>
     */
    private const COLUMNS = [
        'namadept' => ['label' => 'Departemen', 'group' => null],
        'plu' => ['label' => 'PLU', 'group' => null],
        'desk' => ['label' => 'Deskripsi', 'group' => null],
        'frac' => ['label' => 'Frac', 'group' => null],
        'tagigr' => ['label' => 'Tag IGR', 'group' => null],
        'stockctn' => ['label' => 'Stok CTN', 'group' => null],
        'poout' => ['label' => 'POOUT', 'group' => null],
        'avgqty_6m' => ['label' => '6M', 'group' => 'avgqty'],
        'avgqty_3m' => ['label' => '3M', 'group' => 'avgqty'],
        'avgqty_cm' => ['label' => 'CM', 'group' => 'avgqty'],
        'avgqty_max' => ['label' => 'Max', 'group' => 'avgqty'],
        'avgmm_6m' => ['label' => '6M', 'group' => 'avgmm'],
        'avgmm_3m' => ['label' => '3M', 'group' => 'avgmm'],
        'avgmm_cm' => ['label' => 'CM', 'group' => 'avgmm'],
        'avgmm_max' => ['label' => 'Max', 'group' => 'avgmm'],
        'dsi_6m' => ['label' => '6M', 'group' => 'dsi'],
        'dsi_3m' => ['label' => '3M', 'group' => 'dsi'],
        'dsi_cm' => ['label' => 'CM', 'group' => 'dsi'],
        'dsistock' => ['label' => 'Stok', 'group' => 'dsi'],
        'dsi_hari' => ['label' => 'Hari', 'group' => 'dsi'],
        'saran_order' => ['label' => 'Saran Order', 'group' => null],
        'estimasi_dsi' => ['label' => 'Estimasi DSI', 'group' => null],
        'kodesupp' => ['label' => 'KODESUPP', 'group' => null],
        'supplier' => ['label' => 'SUPPLIER', 'group' => null],
    ];

    /**
     * @var array<string, string>
     */
    private const GROUP_LABELS = [
        'avgqty' => 'Avg Qty',
        'avgmm' => 'Avg Member',
        'dsi' => 'DSI',
    ];

    /** @var Collection<int, stdClass> */
    private readonly Collection $rows;

    /**
     * @var list<string>
     */
    private readonly array $columns;

    /**
     * @param  Collection<int, stdClass>  $rows
     * @param  list<string>  $pluOrder
     * @param  array<string, int>  $saranOrderOverrides
     * @param  list<string>  $columns
     */
    public function __construct(
        Collection $rows,
        array $pluOrder,
        array $saranOrderOverrides,
        array $columns,
    ) {
        $rowsByPlu = $rows->keyBy('plu');
        $this->rows = collect($pluOrder)->map(function (string $plu) use ($rowsByPlu, $saranOrderOverrides): stdClass {
            $row = $rowsByPlu->get($plu);

            if (! $row instanceof stdClass) {
                throw new UnexpectedValueException('PB monitoring export row was not found.');
            }

            $row = clone $row;
            $row->saran_order = $saranOrderOverrides[$plu] ?? $row->saran_order;

            return $row;
        });
        $this->columns = $columns;
    }

    /** @return list<string> */
    public static function columnKeys(): array
    {
        return array_keys(self::COLUMNS);
    }

    /** @return Collection<int, stdClass> */
    public function collection(): Collection
    {
        return $this->rows;
    }

    /** @return list<list<string>> */
    public function headings(): array
    {
        $topHeadings = [];
        $subHeadings = [];
        $lastGroup = null;

        foreach ($this->columns as $column) {
            $definition = self::COLUMNS[$column];
            $group = $definition['group'];
            $topHeadings[] = $group === null
                ? strtoupper($definition['label'])
                : ($group === $lastGroup ? '' : self::GROUP_LABELS[$group]);
            $subHeadings[] = $group === null ? '' : $definition['label'];
            $lastGroup = $group;
        }

        return [$topHeadings, $subHeadings];
    }

    /**
     * @return array<class-string, callable(AfterSheet): void>
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $columnIndex = 0;
                $columnCount = count($this->columns);

                while ($columnIndex < $columnCount) {
                    $column = Coordinate::stringFromColumnIndex($columnIndex + 1);
                    $group = self::COLUMNS[$this->columns[$columnIndex]]['group'];

                    if ($group === null) {
                        $sheet->mergeCells("{$column}1:{$column}2");
                        $columnIndex++;

                        continue;
                    }

                    $groupStart = $columnIndex;

                    while (
                        $columnIndex + 1 < $columnCount
                        && self::COLUMNS[$this->columns[$columnIndex + 1]]['group'] === $group
                    ) {
                        $columnIndex++;
                    }

                    if ($columnIndex > $groupStart) {
                        $firstColumn = Coordinate::stringFromColumnIndex($groupStart + 1);
                        $lastColumn = Coordinate::stringFromColumnIndex($columnIndex + 1);
                        $sheet->mergeCells("{$firstColumn}1:{$lastColumn}1");
                    }

                    $columnIndex++;
                }
            },
        ];
    }

    /**
     * @return list<mixed>
     */
    public function map(mixed $row): array
    {
        if (! $row instanceof stdClass) {
            throw new UnexpectedValueException('PB monitoring rows must be query result objects.');
        }

        return array_map(
            fn (string $column): mixed => $column === 'estimasi_dsi'
                ? $this->estimatedDsi($row)
                : $row->{$column},
            $this->columns,
        );
    }

    private function estimatedDsi(stdClass $row): ?float
    {
        $averageQty = (float) ($row->avgqty_3m ?? 0);

        if ($averageQty <= 0) {
            return null;
        }

        return round(
            (
                (float) ($row->stockctn ?? 0)
                + (float) ($row->poout ?? 0)
                + (float) ($row->saran_order ?? 0)
            ) / $averageQty,
            1,
        );
    }
}
