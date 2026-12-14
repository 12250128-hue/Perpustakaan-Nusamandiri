<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Pinjam;
use App\Models\PinjamDetail;
use App\Services\AdminExportResponder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DendaController extends Controller
{
    public function index(): View
    {
        ['tunggakan' => $tunggakan, 'jaminanTamu' => $jaminanTamu] = $this->buildDendaData();

        return view('admin.denda.index', compact('tunggakan', 'jaminanTamu'));
    }

    public function export(string $format): Response|BinaryFileResponse|StreamedResponse
    {
        ['tunggakan' => $tunggakan, 'jaminanTamu' => $jaminanTamu] = $this->buildDendaData();

        $tunggakanRows = [];
        $totalNominal = 0.0;
        foreach ($tunggakan as $index => $detail) {
            $totalDenda = (float) ($detail->totalDenda() ?? 0);
            $totalNominal += $totalDenda;
            $peminjam = ($detail->pinjam?->namaPeminjam() ?? '-')
                . ($detail->pinjam?->isTamu() ? ' (Tamu)' : '');

            $tunggakanRows[] = [
                $index + 1,
                $detail->no_pinjam,
                $peminjam,
                $detail->buku?->judul_buku ?? '-',
                ucfirst($detail->kondisi_buku ?? 'baik'),
                'Rp ' . number_format((float) ($detail->dendaKeterlambatan() ?? 0), 0, ',', '.'),
                'Rp ' . number_format((float) ($detail->denda_kerusakan ?? 0), 0, ',', '.'),
                'Rp ' . number_format($totalDenda, 0, ',', '.'),
            ];
        }

        $jaminanRows = [];
        foreach ($jaminanTamu as $index => $pinjam) {
            $books = $pinjam->pinjam_detail
                ->map(fn (PinjamDetail $detail): string => ($detail->buku?->judul_buku ?? '-') . " [{$detail->status}]")
                ->implode(', ');

            $jaminanRows[] = [
                $index + 1,
                $pinjam->no_pinjam,
                $pinjam->nama_tamu ?? '-',
                $pinjam->institusi_tamu ?? 'Umum',
                $pinjam->labelIdentitas() ?? '-',
                $books !== '' ? $books : '-',
                $pinjam->pinjam_detail->contains('status', 'Pinjam') ? 'Menunggu buku kembali' : 'Siap dikembalikan',
            ];
        }

        return AdminExportResponder::respond(
            $format,
            'tunggakan-denda-dan-jaminan-tamu',
            'Tunggakan Denda & Jaminan Identitas Tamu',
            'Rekap tunggakan belum lunas dan identitas tamu ditahan',
            [
                [
                    'title' => 'Tunggakan Denda Belum Lunas',
                    'headings' => ['No', 'No. Pinjam', 'Peminjam', 'Judul Buku', 'Kondisi', 'Denda Terlambat', 'Denda Kerusakan', 'Total Denda'],
                    'rows' => $tunggakanRows,
                ],
                [
                    'title' => 'Jaminan Identitas Tamu',
                    'headings' => ['No', 'No. Pinjam', 'Nama Tamu', 'Institusi', 'Identitas Jaminan', 'Buku Dipinjam', 'Status'],
                    'rows' => $jaminanRows,
                ],
            ],
            'Total Tunggakan Belum Lunas: Rp ' . number_format($totalNominal, 0, ',', '.')
                . ' | Jaminan Tamu Ditahan: ' . count($jaminanRows),
        );
    }

    /**
     * @return array{tunggakan: Collection<int, PinjamDetail>, jaminanTamu: Collection<int, Pinjam>}
     */
    private function buildDendaData(): array
    {
        $tunggakan = PinjamDetail::query()
            ->with(['pinjam.anggota', 'buku'])
            ->where('status', 'Kembali')
            ->where('denda_status', 'belum')
            ->orderByDesc('tgl_pengembalian')
            ->get()
            ->filter(fn (PinjamDetail $detail): bool => (float) ($detail->totalDenda() ?? 0) > 0)
            ->values();

        $jaminanTamu = Pinjam::query()
            ->with('pinjam_detail.buku')
            ->where('tipe_peminjam', 'tamu')
            ->whereNotNull('nomor_identitas')
            ->whereNull('identitas_dikembalikan_at')
            ->orderByDesc('tgl_pinjam')
            ->get();

        return compact('tunggakan', 'jaminanTamu');
    }

    public function lunasi(PinjamDetail $pinjamDetail): RedirectResponse
    {
        $pinjamDetail->update(['denda_status' => 'lunas']);

        ActivityLog::record(
            'denda',
            'Pelunasan Denda',
            "Melunasi denda pinjaman {$pinjamDetail->no_pinjam} sebesar Rp".number_format((float) ($pinjamDetail->totalDenda() ?? 0), 0, ',', '.').'.',
            $pinjamDetail
        );

        return redirect()->route('admin.transaksi.denda.index')
            ->with('success', "Denda untuk No. Pinjam {$pinjamDetail->no_pinjam} berhasil ditandai lunas.");
    }

    public function kembalikanIdentitas(Pinjam $pinjam): RedirectResponse
    {
        $pinjam->update(['identitas_dikembalikan_at' => now()]);

        ActivityLog::record(
            'denda',
            'Pengembalian Jaminan Identitas',
            "Menandai identitas jaminan tamu {$pinjam->nama_tamu} ({$pinjam->nomor_identitas}) sudah dikembalikan.",
            $pinjam
        );

        return redirect()->route('admin.transaksi.denda.index')
            ->with('success', "Jaminan identitas tamu {$pinjam->nama_tamu} telah ditandai dikembalikan.");
    }
}
