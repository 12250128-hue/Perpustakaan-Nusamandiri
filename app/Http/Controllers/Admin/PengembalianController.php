<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Buku;
use App\Models\Pinjam;
use App\Models\PinjamDetail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

class PengembalianController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->input('q', ''));

        $pinjaman = PinjamDetail::query()
            ->where('status', 'Pinjam')
            ->with(['pinjam.anggota', 'buku'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('no_pinjam', 'like', "%{$search}%")
                        ->orWhereHas('pinjam.anggota', fn ($aq) => $aq->where('nama', 'like', "%{$search}%")->orWhere('id', $search))
                        ->orWhereHas('buku', fn ($bq) => $bq->where('judul_buku', 'like', "%{$search}%")->orWhere('isbn', 'like', "%{$search}%"));
                });
            })
            ->orderBy('tgl_kembali')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.pengembalian.index', compact('pinjaman', 'search'));
    }

    public function store(Request $request, PinjamDetail $pinjamDetail): RedirectResponse
    {
        $validated = $request->validate([
            'kondisi_buku' => ['nullable', 'in:baik,rusak,hilang'],
            'catatan_kondisi' => ['nullable', 'string', 'max:255'],
            'denda_status' => ['nullable', 'in:belum,lunas'],
        ]);

        $kondisi = $validated['kondisi_buku'] ?? 'baik';
        $dendaStatus = $validated['denda_status'] ?? 'belum';

        $returned = DB::transaction(function () use ($request, $pinjamDetail, $kondisi, $validated, $dendaStatus): bool {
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
                'denda_status' => $dendaStatus,
                'id_petugas_kembali' => (string) $request->user()->id,
            ]);

            // Jika buku tidak hilang, kembalikan stok. Jika hilang, stok fisik tidak bertambah.
            if ($kondisi !== 'hilang') {
                $book->update([
                    'stok' => $book->stok + 1,
                    'dipinjam' => $book->dipinjam - 1,
                ]);
            } else {
                $book->update([
                    'dipinjam' => $book->dipinjam - 1,
                ]);
            }

            $totalFine = $loan->pinjam_detail()
                ->get()
                ->sum(fn (PinjamDetail $loanDetail): float => $loanDetail->totalDenda() ?? 0);
            $loan->update(['total_denda' => $totalFine]);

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
