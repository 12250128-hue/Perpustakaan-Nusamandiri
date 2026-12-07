<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Buku;
use App\Models\PinjamDetail;
use App\Models\Ulasan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UlasanController extends Controller
{
    public function store(Request $request, Buku $buku): RedirectResponse
    {
        $user = $request->user();

        // Cek apakah member sudah pernah menyelesaikan peminjaman buku ini
        $hasReturnedBook = PinjamDetail::query()
            ->where('id_buku', $buku->id)
            ->where('status', 'Kembali')
            ->whereHas('pinjam', fn ($query) => $query->where('id_user', $user->id))
            ->exists();

        if (! $hasReturnedBook) {
            return back()->with('error', 'Anda hanya dapat memberikan ulasan untuk buku yang sudah pernah selesai Anda pinjam dan kembalikan.');
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'komentar' => ['nullable', 'string', 'max:1000'],
        ], [
            'rating.required' => 'Pilih bintang rating (1-5).',
            'rating.min' => 'Rating minimal 1 bintang.',
            'rating.max' => 'Rating maksimal 5 bintang.',
        ]);

        Ulasan::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'buku_id' => $buku->id,
            ],
            [
                'rating' => $validated['rating'],
                'komentar' => $validated['komentar'] ? trim($validated['komentar']) : null,
            ]
        );

        return back()->with('success', 'Ulasan dan rating Anda untuk buku ini berhasil disimpan!');
    }

    public function destroy(Request $request, Ulasan $ulasan): RedirectResponse
    {
        if ($ulasan->user_id !== $request->user()->id) {
            abort(403, 'Akses tidak sah.');
        }

        $ulasan->delete();

        return back()->with('success', 'Ulasan Anda berhasil dihapus.');
    }
}
