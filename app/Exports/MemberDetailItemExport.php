<?php

namespace App\Exports;

use App\Models\FrontEnd\MemberInfo;
use Illuminate\Database\Query\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithCustomChunkSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use UnexpectedValueException;

class MemberDetailItemExport extends TextColumnValueBinder implements FromQuery, WithCustomChunkSize, WithHeadings, WithMapping
{
    public function __construct(
        private readonly string $memberCode,
        private readonly string $connectionName,
        private readonly ?string $transactionCode = null,
    ) {}

    public function query(): Builder
    {
        return (new MemberInfo)->salesItemDetails(
            $this->memberCode,
            $this->connectionName,
            $this->transactionCode,
        );
    }

    public function chunkSize(): int
    {
        return 500;
    }

    /** @return list<string> */
    public function headings(): array
    {
        return [
            'KODE',
            'NAMA',
            'PLU',
            'DESKRIPSI',
            'KASIR',
            'KASSA',
            'STRUK',
            'QTY',
            'RUPIAH',
            'MARGIN',
            'TANGGAL BELANJA',
        ];
    }

    /** @return list<mixed> */
    public function map(mixed $row): array
    {
        if (! $row instanceof \stdClass) {
            throw new UnexpectedValueException('Member item rows must be query result objects.');
        }

        return array_values(get_object_vars($row));
    }
}
