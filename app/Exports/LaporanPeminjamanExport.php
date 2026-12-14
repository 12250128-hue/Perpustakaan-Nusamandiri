<?php

namespace App\Exports;

use App\Models\PinjamDetail;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LaporanPeminjamanExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    public function __construct(private readonly array $filters) {}

    public function query(): Builder
    {
        return PinjamDetail::query()
            ->with(['pinjam.anggota', 'buku'])
            ->when($this->filters['tgl_mulai'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($this->filters['tgl_akhir'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->when($this->filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->orderByDesc('created_at');
    }

    public function headings(): array
    {
        return [
            'No. Pinjam',
            'Anggota',
            'Judul Buku',
            'Tgl. Pinjam',
            'Batas Kembali',
            'Tgl. Pengembalian',
            'Status',
            'Lama Pinjam',
            'Denda/Hari (Rp)',
            'Total Denda (Rp)',
        ];
    }

    public function map($row): array
    {
        /** @var PinjamDetail $row */
        $peminjam = $row->pinjam?->namaPeminjam() ?? '-';
        if ($row->pinjam?->isTamu()) {
            $identitas = $row->pinjam->labelIdentitas();
            $peminjam .= $identitas ? " (Tamu - {$identitas})" : ' (Tamu)';
        }

        return [
            $row->no_pinjam,
            $peminjam,
            $row->buku->judul_buku ?? '-',
            $row->pinjam->tgl_pinjam->format('d/m/Y'),
            $row->tgl_kembali?->format('d/m/Y') ?? '-',
            $row->tgl_pengembalian?->format('d/m/Y') ?? '-',
            $row->status,
            $row->lama_pinjam . ' hari',
            number_format((float) $row->denda, 0, ',', '.'),
            number_format((float) ($row->totalDenda() ?? 0), 0, ',', '.'),
        ];
    }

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
