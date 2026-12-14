<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class MultiSectionSheetExport implements Export, WithMultipleSheets
{
    /**
     * Create a multi-sheet Excel export composed of TabularDataExport sheets.
     *
     * @param  array<int, array{title: string, headings: array<int, string>, rows: array<int, array<int, scalar|null>>}>  $sections
     */
    public function __construct(
        private readonly array $sections,
    ) {}

    /**
     * @return array<int, TabularDataExport>
     */
    public function sheets(): array
    {
        $sheets = [];
        foreach ($this->sections as $section) {
            $sheets[] = new TabularDataExport(
                $section['title'],
                $section['headings'],
                $section['rows'],
            );
        }

        return $sheets;
    }
}
