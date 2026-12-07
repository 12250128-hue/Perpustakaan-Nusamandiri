<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Buku;
use App\Models\Pengaturan;
use App\Models\Pinjam;
use App\Models\PinjamDetail;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class WalkInController extends Controller
{
    public function create(): View
    {
        $members = User::query()
            ->where('role_id', 2)
            ->where('is_active', 1)
            ->orderBy('nama')
            ->get();

        $books = Buku::query()
            ->with('kategori')
            ->where('stok', '>', 0)
            ->orderBy('judul_buku')
            ->get();

        $dendaDefault = (int) Pengaturan::getNilai('denda_per_hari', 1000);
        $durasiDefault = (int) Pengaturan::getNilai('durasi_pinjam_default', 7);
        $maksBuku = (int) Pengaturan::getNilai('maks_buku_pinjam', 3);

        return view('admin.transaksi.walkin', compact('members', 'books', 'dendaDefault', 'durasiDefault', 'maksBuku'));
    }

    public function store(Request $request): RedirectResponse
    {
        $maksBuku = (int) Pengaturan::getNilai('maks_buku_pinjam', 3);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'buku_ids' => ['required', 'array', 'min:1', 'max:' . $maksBuku],
            'buku_ids.*' => ['required', 'integer', 'distinct', 'exists:buku,id'],
            'lama_pinjam' => ['required', 'integer', 'min:1', 'max:30'],
            'denda' => ['required', 'numeric', 'min:0'],
        ], [
            'user_id.required' => 'Pilih anggota perpustakaan.',
            'buku_ids.required' => 'Pilih minimal 1 buku yang akan dipinjam.',
            'buku_ids.max' => "Maksimal peminjaman adalah {$maksBuku} buku.",
            'buku_ids.*.distinct' => 'Buku yang dipilih tidak boleh duplikat.',
        ]);

        $member = User::query()->findOrFail($validated['user_id']);
        $currentLoanCount = $member->totalSedangPinjam();

        if ($currentLoanCount + count($validated['buku_ids']) > $maksBuku) {
            throw ValidationException::withMessages([
                'buku_ids' => "Anggota ini sudah meminjam {$currentLoanCount} buku. Maksimal peminjaman bersamaan adalah {$maksBuku} buku.",
            ]);
        }

        $loan = DB::transaction(function () use ($request, $member, $validated): Pinjam {
            $books = Buku::query()
                ->whereKey($validated['buku_ids'])
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($validated['buku_ids'] as $bukuId) {
                $book = $books->get($bukuId);
                if (! $book || $book->availableStock() < 1) {
                    throw new RuntimeException("Buku \"{$book?->judul_buku}\" stok tidak mencukupi untuk dipinjam.");
                }
            }

            $loanDate = now();
            $loan = Pinjam::create([
                'no_pinjam' => (string) Str::uuid(),
                'tgl_pinjam' => $loanDate,
                'id_booking' => null,
                'id_user' => $member->id,
                'id_petugas_pinjam' => (string) $request->user()->id,
                'total_denda' => 0,
            ]);

            $loan->update([
                'no_pinjam' => 'P' . $loanDate->format('ymd') . str_pad((string) $loan->id, 3, '0', STR_PAD_LEFT),
            ]);

            $loanDuration = (int) $validated['lama_pinjam'];

            foreach ($validated['buku_ids'] as $bukuId) {
                $book = $books->get($bukuId);

                PinjamDetail::create([
                    'no_pinjam' => $loan->no_pinjam,
                    'id_buku' => $book->id,
                    'tgl_kembali' => $loanDate->copy()->addDays($loanDuration),
                    'tgl_pengembalian' => null,
                    'status' => 'Pinjam',
                    'denda' => $validated['denda'],
                    'denda_status' => 'belum',
                    'kondisi_buku' => 'baik',
                    'lama_pinjam' => $loanDuration,
                    'id_petugas_kembali' => null,
                ]);

                $book->update([
                    'stok' => $book->stok - 1,
                    'dipinjam' => $book->dipinjam + 1,
                ]);
            }

            return $loan;
        });

        return redirect()
            ->route('admin.transaksi.pengembalian.index')
            ->with('success', "Peminjaman langsung (No: {$loan->no_pinjam}) untuk anggota {$member->nama} berhasil dicatat.");
    }
}
