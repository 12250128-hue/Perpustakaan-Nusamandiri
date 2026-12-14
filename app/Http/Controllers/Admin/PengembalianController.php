<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Buku;
use App\Models\Pinjam;
use App\Models\PinjamDetail;
use App\Models\ReservasiBuku;
use App\Services\AdminExportResponder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PengembalianController extends Controller
{
    public function index(Request $request): View
    {
        ['query' => $query, 'search' => $search, 'memberId' => $memberId] = $this->buildActiveLoansQuery($request);
        $pinjaman = $query->paginate(10)->withQueryString();

        return view('admin.pengembalian.index', compact('pinjaman', 'search', 'memberId'));
    }

    public function export(Request $request, string $format): Response|BinaryFileResponse|StreamedResponse
    {
        ['query' => $query, 'search' => $search, 'memberId' => $memberId] = $this->buildActiveLoansQuery($request);
        $items = $query->get();

        $rows = [];
        foreach ($items as $index => $detail) {
            $terlambat = $detail->hariTerlambat() ?? 0;
            $denda = $detail->totalDenda() ?? 0;
            $statusLabel = $terlambat > 0
                ? "Terlambat {$terlambat} hari (Denda Rp " . number_format((float) $denda, 0, ',', '.') . ')'
                : 'Sedang dipinjam';

            $rows[] = [
                $index + 1,
                $detail->no_pinjam,
                $detail->pinjam?->namaPeminjam() ?? '-',
                $detail->pinjam?->isTamu() ? 'Tamu' : 'Anggota',
                $detail->pinjam?->labelIdentitas() ?? '-',
                $detail->buku?->judul_buku ?? '-',
                $detail->pinjam?->tgl_pinjam?->format('d/m/Y H:i') ?? '-',
                $detail->tgl_kembali?->format('d/m/Y H:i') ?? '-',
                $detail->lama_pinjam . ' hari',
                'Rp ' . number_format((float) $detail->denda, 0, ',', '.'),
                $statusLabel,
            ];
        }

        $filterNote = $search !== ''
            ? "Filter pencarian: {$search}"
            : ($memberId !== null ? "Filter ID Anggota: {$memberId}" : 'Semua peminjaman aktif');

        return AdminExportResponder::respond(
            $format,
            'sirkulasi-pengembalian-aktif',
            'Data Peminjaman Aktif (Menunggu Pengembalian)',
            $filterNote,
            [[
                'title' => 'Pengembalian Aktif',
                'headings' => ['No', 'No. Pinjam', 'Peminjam', 'Tipe', 'Identitas Tamu', 'Judul Buku', 'Tgl. Pinjam', 'Batas Kembali', 'Lama', 'Denda/Hari', 'Status'],
                'rows' => $rows,
            ]],
            'Total Buku Sedang Dipinjam: ' . count($rows),
        );
    }

    /**
     * @return array{query: Builder<PinjamDetail>, search: string, memberId: int|null}
     */
    private function buildActiveLoansQuery(Request $request): array
    {
        $search = trim((string) $request->input('q', ''));
        $memberId = $this->resolveMemberIdFilter($request, $search);
        $bookId = $memberId === null ? $this->resolveBookIdFilter($search) : null;

        $query = PinjamDetail::query()
            ->where('status', 'Pinjam')
            ->with(['pinjam.anggota', 'buku'])
            ->when($memberId !== null, function ($query) use ($memberId): void {
                $query->whereHas('pinjam', fn ($loanQuery) => $loanQuery->where('id_user', $memberId));
            })
            ->when($bookId !== null, function ($query) use ($bookId): void {
                $query->where('id_buku', $bookId);
            })
            ->when($memberId === null && $bookId === null && $search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('no_pinjam', 'like', "%{$search}%")
                        ->orWhereHas('pinjam', fn ($pq) => $pq
                            ->where('nama_tamu', 'like', "%{$search}%")
                            ->orWhere('institusi_tamu', 'like', "%{$search}%")
                            ->orWhere('nomor_identitas', 'like', "%{$search}%"))
                        ->orWhereHas('pinjam.anggota', fn ($aq) => $aq->where('nama', 'like', "%{$search}%")->orWhere('id', $search))
                        ->orWhereHas('buku', fn ($bq) => $bq->where('judul_buku', 'like', "%{$search}%")->orWhere('isbn', 'like', "%{$search}%"));
                });
            })
            ->orderBy('tgl_kembali')
            ->orderBy('id');

        return compact('query', 'search', 'memberId');
    }

    private function resolveMemberIdFilter(Request $request, string $search): ?int
    {
        $explicitMemberId = $request->input('member_id');
        if ($explicitMemberId !== null && $explicitMemberId !== '' && ctype_digit((string) $explicitMemberId)) {
            return (int) $explicitMemberId;
        }

        if (preg_match('/^ANG-0*(\d+)$/i', $search, $matches) === 1) {
            return (int) $matches[1];
        }

        if (preg_match('/^(\d+)\|.+$/', $search, $matches) === 1) {
            return (int) $matches[1];
        }

        return null;
    }

    private function resolveBookIdFilter(string $search): ?int
    {
        if (preg_match('/^(?:BK|BUKU)-0*(\d+)$/i', $search, $matches) === 1) {
            return (int) $matches[1];
        }

        return null;
    }

    public function store(Request $request, PinjamDetail $pinjamDetail): RedirectResponse
    {
        $validated = $request->validate([
            'kondisi_buku' => ['nullable', 'in:baik,rusak,hilang'],
            'catatan_kondisi' => ['nullable', 'string', 'max:255'],
            'denda_kerusakan' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'denda_status' => ['nullable', 'in:belum,lunas'],
            'kembalikan_identitas' => ['nullable', 'boolean'],
        ]);

        $kondisi = $validated['kondisi_buku'] ?? 'baik';
        $dendaKerusakan = (float) ($validated['denda_kerusakan'] ?? 0);
        $dendaStatus = $validated['denda_status'] ?? 'belum';
        $returnIdentity = $request->boolean('kembalikan_identitas');

        $returned = DB::transaction(function () use ($request, $pinjamDetail, $kondisi, $validated, $dendaKerusakan, $dendaStatus, $returnIdentity): bool {
            $detail = PinjamDetail::query()
                ->whereKey($pinjamDetail->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($detail->status !== 'Pinjam') {
                return false;
            }

            $loan = Pinjam::query()
                ->where('no_pinjam', $detail->no_pinjam)
                ->lockForUpdate()
                ->firstOrFail();
            $book = Buku::query()
                ->whereKey($detail->id_buku)
                ->lockForUpdate()
                ->firstOrFail();

            if ($book->dipinjam < 1) {
                throw new RuntimeException('Jumlah buku yang tercatat dipinjam tidak sesuai dengan data pengembalian.');
            }

            $detail->update([
                'tgl_pengembalian' => now(),
                'status' => 'Kembali',
                'kondisi_buku' => $kondisi,
                'catatan_kondisi' => $validated['catatan_kondisi'] ?? null,
                'denda_kerusakan' => $dendaKerusakan,
                'denda_status' => $dendaStatus,
                'id_petugas_kembali' => (string) $request->user()->id,
            ]);

            // Jika buku tidak hilang, kembalikan stok. Jika hilang, stok fisik tidak bertambah.
            if ($kondisi !== 'hilang') {
                $book->update([
                    'stok' => $book->stok + 1,
                    'dipinjam' => $book->dipinjam - 1,
                ]);

                if (Schema::hasTable('reservasi_buku')) {
                    $nextQueue = ReservasiBuku::query()
                        ->where('buku_id', $book->id)
                        ->where('status', 'menunggu')
                        ->orderBy('id')
                        ->first();

                    if ($nextQueue) {
                        $nextQueue->update([
                            'status' => 'siap_diambil',
                            'notified_at' => now(),
                        ]);
                    }
                }
            } else {
                $book->update([
                    'dipinjam' => $book->dipinjam - 1,
                ]);
            }

            $totalFine = $loan->pinjam_detail()
                ->get()
                ->sum(fn (PinjamDetail $loanDetail): float => $loanDetail->totalDenda() ?? 0);

            $loanUpdate = ['total_denda' => $totalFine];
            if ($returnIdentity && $loan->isTamu() && $loan->identitas_dikembalikan_at === null) {
                $loanUpdate['identitas_dikembalikan_at'] = now();
            }

            $loan->update($loanUpdate);

            ActivityLog::record(
                'pengembalian',
                'Catat Pengembalian',
                "Pengembalian buku \"{$book->judul_buku}\" ({$loan->no_pinjam}) kondisi {$kondisi}.",
                $detail
            );

            return true;
        });

        if (! $returned) {
            return redirect()
                ->route('admin.transaksi.pengembalian.index')
                ->with('error', 'Buku ini sudah tercatat dikembalikan.');
        }

        return redirect()
            ->route('admin.transaksi.pengembalian.index')
            ->with('success', 'Pengembalian buku berhasil dicatat.');
    }
}
