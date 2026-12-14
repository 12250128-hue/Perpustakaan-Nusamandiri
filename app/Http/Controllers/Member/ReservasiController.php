<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Buku;
use App\Models\ReservasiBuku;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReservasiController extends Controller
{
    public function index(Request $request): View
    {
        $reservasi = ReservasiBuku::query()
            ->where('user_id', $request->user()->id)
            ->with('buku.kategori')
            ->orderByDesc('id')
            ->paginate(10);

        return view('Member.reservasi', compact('reservasi'));
    }

    public function store(Request $request, Buku $buku): RedirectResponse
    {
        $user = $request->user();

        if ($buku->availableStock() > 0) {
            return back()->with('info', 'Buku sedang tersedia, Anda dapat langsung menambahkannya ke keranjang.');
        }

        $alreadyQueued = ReservasiBuku::query()
            ->where('user_id', $user->id)
            ->where('buku_id', $buku->id)
            ->whereIn('status', ['menunggu', 'siap_diambil'])
            ->exists();

        if ($alreadyQueued) {
            return back()->with('info', 'Anda sudah terdaftar dalam antrean untuk buku ini.');
        }

        ReservasiBuku::create([
            'user_id' => $user->id,
            'buku_id' => $buku->id,
            'status' => 'menunggu',
        ]);

        return back()->with('success', 'Berhasil masuk daftar antrean. Anda akan mendapat notifikasi saat buku tersedia.');
    }

    public function destroy(Request $request, ReservasiBuku $reservasiBuku): RedirectResponse
    {
        abort_unless((int) $reservasiBuku->user_id === (int) $request->user()->id, 403);

        $reservasiBuku->update(['status' => 'dibatalkan']);

        return back()->with('success', 'Antrean reservasi buku telah dibatalkan.');
    }
}
