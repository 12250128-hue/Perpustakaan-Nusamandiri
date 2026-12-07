<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\PinjamDetail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReturnRequestController extends Controller
{
    public function store(Request $request, PinjamDetail $pinjamDetail): RedirectResponse
    {
        $returnRequested = DB::transaction(function () use ($request, $pinjamDetail): bool {
            $detail = PinjamDetail::query()
                ->whereKey($pinjamDetail->id)
                ->whereHas('pinjam', fn ($query) => $query->whereBelongsTo($request->user(), 'anggota'))
                ->lockForUpdate()
                ->firstOrFail();

            if ($detail->status !== 'Pinjam' || $detail->return_requested_at !== null) {
                return false;
            }

            $detail->update(['return_requested_at' => now()]);

            return true;
        });

        if (! $returnRequested) {
            return redirect()
                ->route('member.pinjam.index')
                ->with('info', 'Permintaan pengembalian buku ini sudah pernah diajukan atau buku telah dikembalikan.');
        }

        return redirect()
            ->route('member.pinjam.index')
            ->with('success', 'Permintaan pengembalian terkirim. Serahkan buku kepada petugas untuk konfirmasi.');
    }
}
