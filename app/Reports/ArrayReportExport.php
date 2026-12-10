<?php

namespace App\Reports;

use Maatwebsite\Excel\Concerns\FromArray;

class ArrayReportExport implements FromArray
{
    /** @param array<int, array<int, mixed>> $rows */
    public function __construct(private readonly array $rows) {}

    /** @return array<int, array<int, mixed>> */
    public function array(): array
    {
        return $this->rows;
    }
}
