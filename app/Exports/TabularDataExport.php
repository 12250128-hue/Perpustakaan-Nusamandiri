<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TabularDataExport implements FromArray, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    /**
     * Create a reusable tabular export for Excel and CSV downloads.
     *
     * @param  array<int, string>  $sheetHeadings
     * @param  array<int, array<int, scalar|null>>  $rows
     */
    public function __construct(
        private readonly string $sheetTitle,
        private readonly array $sheetHeadings,
        private readonly array $rows,
    ) {}

    /**
     * @return array<int, array<int, scalar|null>>
     */
    public function array(): array
    {
        return $this->rows;
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return $this->sheetHeadings;
    }

    public function title(): string
    {
        $sanitized = preg_replace('/[\\\\\\/\\?\\*\\[\\]:]/', '-', $this->sheetTitle) ?: 'Data';

        return mb_substr($sanitized, 0, 31);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '28A745']],
            ],
        ];
    }
}
