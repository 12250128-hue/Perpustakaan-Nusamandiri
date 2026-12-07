<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BukuTamu;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BukuTamuController extends Controller
{
    public function index(Request $request): View
    {
        $tanggal = $request->input('tanggal', now()->format('Y-m-d'));

        $kunjungan = BukuTamu::query()
            ->with('user')
            ->when($tanggal, fn ($q) => $q->whereDate('created_at', $tanggal))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'hariIni' => BukuTamu::query()->whereDate('created_at', now()->format('Y-m-d'))->count(),
            'bulanIni' => BukuTamu::query()->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count(),
            'total' => BukuTamu::query()->count(),
        ];

        $members = User::query()
            ->where('role_id', 2)
            ->where('is_active', 1)
            ->orderBy('nama')
            ->get();

        return view('admin.buku_tamu.index', compact('kunjungan', 'stats', 'tanggal', 'members'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tipe_tamu' => ['required', 'in:member,umum'],
            'user_id' => ['nullable', 'required_if:tipe_tamu,member', 'exists:users,id'],
            'nama_tamu' => ['nullable', 'required_if:tipe_tamu,umum', 'string', 'max:128'],
            'institusi' => ['nullable', 'string', 'max:128'],
            'keperluan' => ['required', 'string', 'max:255'],
        ], [
            'user_id.required_if' => 'Pilih anggota jika tipe tamu adalah Anggota Perpustakaan.',
            'nama_tamu.required_if' => 'Nama tamu wajib diisi jika pengunjung umum.',
            'keperluan.required' => 'Keperluan kunjungan wajib diisi.',
        ]);

        $userId = $validated['tipe_tamu'] === 'member' ? $validated['user_id'] : null;
        $namaTamu = $validated['tipe_tamu'] === 'umum' ? $validated['nama_tamu'] : null;

        BukuTamu::create([
            'user_id' => $userId,
            'nama_tamu' => $namaTamu,
            'institusi' => $validated['institusi'] ?? null,
            'keperluan' => $validated['keperluan'],
        ]);

        return redirect()->route('admin.transaksi.buku-tamu.index')
            ->with('success', 'Presensi kunjungan perpustakaan berhasil dicatat.');
    }
}
