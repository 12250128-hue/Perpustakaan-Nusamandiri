<?php

namespace App\Http\Controllers;

use App\Models\BukuTamu;
use App\Services\QrCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PublicBukuTamuController extends Controller
{
    public function create(): View
    {
        return view('tamu.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_tamu' => ['required', 'string', 'max:128'],
            'institusi' => ['nullable', 'string', 'max:128'],
            'keperluan' => ['required', 'string', 'max:255'],
        ], [
            'nama_tamu.required' => 'Nama lengkap wajib diisi.',
            'keperluan.required' => 'Keperluan kunjungan wajib dipilih.',
        ]);

        $kodeTamu = 'TAMU-'.now()->format('ymd').'-'.strtoupper(Str::random(5));

        $visit = BukuTamu::create([
            'user_id' => null,
            'nama_tamu' => trim($validated['nama_tamu']),
            'institusi' => $validated['institusi'] ?: 'Umum',
            'keperluan' => $validated['keperluan'],
            'kode_tamu' => $kodeTamu,
            'status_verifikasi' => 'menunggu',
        ]);

        return redirect()
            ->route('tamu.pass', $visit->kode_tamu)
            ->with('success', 'Pendaftaran kunjungan berhasil. Tunjukkan QR Pass ini kepada petugas.');
    }

    public function showPass(string $kodeTamu, QrCodeService $qrCodeService): View
    {
        $visit = BukuTamu::query()
            ->where('kode_tamu', $kodeTamu)
            ->firstOrFail();

        $qrBase64 = $qrCodeService->generateQrPngBase64('TAMU|'.$visit->kode_tamu, 180);

        return view('tamu.pass', compact('visit', 'qrBase64'));
    }
}
