<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use App\Models\PinjamDetail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PerpanjanganController extends Controller
{
    public function store(Request $request, PinjamDetail $pinjamDetail): RedirectResponse
    {
        $user = $request->user();

        // Pastikan pinjamDetail ini milik anggota yang sedang login
        if ($pinjamDetail->pinjam->id_user !== $user->id) {
            abort(403, 'Akses tidak sah.');
        }

        if ($pinjamDetail->status !== 'Pinjam') {
            return back()->with('error', 'Buku ini sudah dikembalikan.');
        }

        if ($pinjamDetail->extended_at !== null) {
            return back()->with('error', 'Buku ini sudah pernah diperpanjang sebelumnya. Perpanjangan hanya dapat dilakukan 1 kali.');
        }

        if ($pinjamDetail->tgl_kembali && $pinjamDetail->tgl_kembali->isPast()) {
            return back()->with('error', 'Buku yang sudah melewati batas waktu pengembalian tidak dapat diperpanjang secara mandiri. Silakan hubungi petugas perpustakaan.');
        }

        $durasiPerpanjangan = (int) Pengaturan::getNilai('durasi_perpanjangan', 7);
        $tglKembaliBaru = ($pinjamDetail->tgl_kembali ?? now())->copy()->addDays($durasiPerpanjangan);

        $pinjamDetail->update([
            'tgl_kembali' => $tglKembaliBaru,
            'lama_pinjam' => $pinjamDetail->lama_pinjam + $durasiPerpanjangan,
            'extended_at' => now(),
        ]);

        return back()->with('success', "Peminjaman buku \"{$pinjamDetail->buku->judul_buku}\" berhasil diperpanjang {$durasiPerpanjangan} hari sampai " . $tglKembaliBaru->format('d/m/Y H:i') . '.');
    }
}
