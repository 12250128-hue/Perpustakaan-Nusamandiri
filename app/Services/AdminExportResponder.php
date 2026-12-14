<?php

namespace App\Services;

use App\Exports\MultiSectionSheetExport;
use App\Exports\TabularDataExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminExportResponder
{
    /**
     * Render a PDF, Excel (.xlsx), or CSV download from structured table sections.
     *
     * @param  array<int, array{title: string, headings: array<int, string>, rows: array<int, array<int, scalar|null>>}>  $sections
     */
    public static function respond(
        string $format,
        string $filenameBase,
        string $title,
        string $subtitle,
        array $sections,
        ?string $summaryText = null,
        string $orientation = 'landscape',
    ): Response|BinaryFileResponse|StreamedResponse {
        $normalized = strtolower($format);

        if ($normalized === 'pdf') {
            $pdf = Pdf::loadView('admin.exports.table-pdf', [
                'title' => $title,
                'subtitle' => $subtitle,
                'sections' => $sections,
                'summaryText' => $summaryText,
            ])->setPaper('A4', $orientation);

            return $pdf->download("{$filenameBase}.pdf");
        }

        if ($normalized === 'xlsx') {
            if (count($sections) === 1) {
                $only = $sections[0];

                return Excel::download(
                    new TabularDataExport($only['title'], $only['headings'], $only['rows']),
                    "{$filenameBase}.xlsx",
                );
            }

            return Excel::download(
                new MultiSectionSheetExport($sections),
                "{$filenameBase}.xlsx",
            );
        }

        if ($normalized === 'csv') {
            if (count($sections) === 1) {
                $only = $sections[0];

                return Excel::download(
                    new TabularDataExport($only['title'], $only['headings'], $only['rows']),
                    "{$filenameBase}.csv",
                    ExcelWriter::CSV,
                );
            }

            $flatRows = [];
            foreach ($sections as $index => $section) {
                if ($index > 0) {
                    $flatRows[] = [''];
                }
                $flatRows[] = ['=== ' . $section['title'] . ' ==='];
                $flatRows[] = $section['headings'];
                foreach ($section['rows'] as $row) {
                    $flatRows[] = $row;
                }
            }

            return Excel::download(
                new TabularDataExport($title, [$title], $flatRows),
                "{$filenameBase}.csv",
                ExcelWriter::CSV,
            );
        }

        abort(404);
    }
}
