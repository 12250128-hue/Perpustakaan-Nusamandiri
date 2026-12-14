<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\BukuTamu;
use App\Models\User;
use App\Services\AdminExportResponder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BukuTamuController extends Controller
{
    public function index(Request $request): View
    {
        $tanggal = $request->input('tanggal', now()->format('Y-m-d'));

        $kunjungan = BukuTamu::query()
            ->with(['user', 'pinjaman.pinjam_detail.buku'])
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

    public function export(Request $request, string $format): Response|BinaryFileResponse|StreamedResponse
    {
        $tanggal = $request->input('tanggal');

        $visits = BukuTamu::query()
            ->with(['user', 'pinjaman'])
            ->when($tanggal, fn ($q) => $q->whereDate('created_at', $tanggal))
            ->orderByDesc('id')
            ->get();

        $rows = [];
        foreach ($visits as $index => $visit) {
            $loans = $visit->pinjaman->pluck('no_pinjam')->implode(', ');
            $rows[] = [
                $index + 1,
                $visit->created_at?->format('d/m/Y H:i') . ' WIB',
                $visit->kode_tamu ?? '-',
                $visit->user?->nama ?? ($visit->nama_tamu ?? '-'),
                $visit->user ? 'Anggota' : ($visit->institusi ?: 'Umum / Tamu Luar'),
                $visit->keperluan ?? '-',
                ucfirst((string) ($visit->status_verifikasi ?? 'terverifikasi')),
                $visit->checkout_at ? $visit->checkout_at->format('H:i') . ' WIB' : '-',
                $loans !== '' ? $loans : '-',
            ];
        }

        $subtitle = $tanggal
            ? 'Tanggal: ' . \Carbon\Carbon::parse($tanggal)->format('d/m/Y')
            : 'Seluruh Riwayat Kunjungan';

        return AdminExportResponder::respond(
            $format,
            'riwayat-buku-tamu' . ($tanggal ? "-{$tanggal}" : ''),
            'Riwayat Kunjungan & Buku Tamu Perpustakaan',
            $subtitle,
            [[
                'title' => 'Buku Tamu',
                'headings' => ['No', 'Waktu Masuk (WIB)', 'Kode Tamu', 'Nama Pengunjung', 'Status / Institusi', 'Keperluan', 'Verifikasi', 'Check-out', 'No. Pinjam'],
                'rows' => $rows,
            ]],
            'Total Kunjungan: ' . count($rows),
        );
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

        $visit = BukuTamu::create([
            'user_id' => $userId,
            'nama_tamu' => $namaTamu,
            'institusi' => $validated['institusi'] ?? null,
            'keperluan' => $validated['keperluan'],
            'status_verifikasi' => 'terverifikasi',
            'verified_at' => now(),
        ]);

        ActivityLog::record('buku_tamu', 'Catat Presensi', "Mencatat kunjungan {$validated['tipe_tamu']}.", $visit);

        return redirect()->route('admin.transaksi.buku-tamu.index')
            ->with('success', 'Presensi kunjungan perpustakaan berhasil dicatat.');
    }

    public function verifyQr(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:128'],
        ]);

        $raw = trim($validated['kode']);
        if (! str_starts_with(strtoupper($raw), 'TAMU|')) {
            return response()->json([
                'message' => 'Format QR tamu tidak dikenali.',
            ], 422);
        }

        $kodeTamu = trim(substr($raw, 5));
        $visit = BukuTamu::query()->where('kode_tamu', $kodeTamu)->first();

        if (! $visit) {
            return response()->json([
                'message' => "QR Pass tamu \"{$kodeTamu}\" tidak ditemukan.",
            ], 404);
        }

        if ($visit->status_verifikasi === 'menunggu') {
            $visit->update([
                'status_verifikasi' => 'terverifikasi',
                'verified_at' => now(),
            ]);
            ActivityLog::record('buku_tamu', 'Verifikasi QR Tamu', "Memverifikasi QR Pass tamu {$visit->nama_tamu} ({$visit->kode_tamu}).", $visit);
        }

        return response()->json([
            'message' => "Tamu {$visit->nama_tamu} ({$visit->kode_tamu}) berhasil diverifikasi.",
            'visit' => [
                'id' => $visit->id,
                'nama_tamu' => $visit->nama_tamu,
                'status_verifikasi' => $visit->status_verifikasi,
            ],
        ]);
    }

    public function checkout(BukuTamu $bukuTamu): RedirectResponse
    {
        $bukuTamu->update([
            'status_verifikasi' => 'selesai',
            'checkout_at' => now(),
        ]);

        ActivityLog::record('buku_tamu', 'Check-out Pengunjung', "Mencatat check-out pengunjung #{$bukuTamu->id}.", $bukuTamu);

        return back()->with('success', 'Check-out pengunjung berhasil dicatat.');
    }
}
