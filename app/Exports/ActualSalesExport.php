<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use stdClass;
use UnexpectedValueException;

class ActualSalesExport extends TextColumnValueBinder implements FromCollection, WithHeadings, WithMapping
{
    /** @var list<string> */
    private const COLUMNS = [
        'nopb',
        'tglpb',
        'trjd_cus_kodemember',
        'trjd',
        'jh',
        'header_amt',
        'detail_amt',
        'selisih',
        'status_perbandingan',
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
                throw new UnexpectedValueException('Actual sales export row was not found.');
            }

            return $row;
        });
    }

    /** @return list<string> */
    public function headings(): array
    {
        return [
            'NOPB',
            'TGL PB',
            'KD MEMBER',
            'TRJD',
            'JH',
            'HEADER AMT',
            'DETAIL AMT',
            'SELISIH',
            'STATUS PERBANDINGAN',
        ];
    }

    /** @return list<mixed> */
    public function map(mixed $row): array
    {
        if (! $row instanceof stdClass) {
            throw new UnexpectedValueException('Actual sales rows must be query result objects.');
        }

        return array_map(
            static fn (string $column): mixed => $row->{$column},
            self::COLUMNS,
        );
    }
}
