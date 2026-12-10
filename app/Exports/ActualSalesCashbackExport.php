<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use stdClass;
use UnexpectedValueException;

class ActualSalesCashbackExport extends TextColumnValueBinder implements FromCollection, WithHeadings, WithMapping
{
    /** @var list<string> */
    private const COLUMNS = [
        'kode_member',
        'tglpb',
        'nopb',
        'pbstruk',
        'tgl_trans',
        'total_cborder_klikigr',
        'total_cbreal_klikigr',
        'total_cbmpromosi',
        'total_cb_promosi',
        'total_qtymcb',
        'status_perbandingan_total',
    ];

    /**
     * @param  Collection<int, stdClass>  $rows
     * @param  list<string>  $rowKeys
     */
    public function __construct(
        private readonly Collection $rows,
        private readonly array $rowKeys,
    ) {}

    /** @return Collection<int, stdClass> */
    public function collection(): Collection
    {
        $rowsByKey = $this->rows->keyBy('row_key');

        return collect($this->rowKeys)->map(function (string $rowKey) use ($rowsByKey): stdClass {
            $row = $rowsByKey->get($rowKey);

            if (! $row instanceof stdClass) {
                throw new UnexpectedValueException('Actual sales cashback export row was not found.');
            }

            return $row;
        });
    }

    /** @return list<string> */
    public function headings(): array
    {
        return [
            'KODE MEMBER',
            'TGL PB',
            'NOPB',
            'PBSTRUK',
            'TGL TRANS',
            'CBORDER KLIKIGR',
            'CBREAL KLIKIGR',
            'CBMPROMOSI',
            'CB PROMOSI',
            'QTY MCB',
            'STATUS PERBANDINGAN TOTAL',
        ];
    }

    /** @return list<mixed> */
    public function map(mixed $row): array
    {
        if (! $row instanceof stdClass) {
            throw new UnexpectedValueException('Actual sales cashback rows must be query result objects.');
        }

        return array_map(
            static fn (string $column): mixed => $row->{$column},
            self::COLUMNS,
        );
    }
}
