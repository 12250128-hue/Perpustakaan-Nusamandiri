<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\PinjamDetail;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class PinjamController extends Controller
{
    public function index(Request $request): View
    {
        return view('Member.pinjam', [
            'pinjaman' => $this->pinjamanAnggota($request->user(), 'Pinjam'),
            'isHistory' => false,
        ]);
    }

    public function riwayat(Request $request): View
    {
        return view('Member.pinjam', [
            'pinjaman' => $this->pinjamanAnggota($request->user(), null),
            'isHistory' => true,
        ]);
    }

    private function pinjamanAnggota(User $user, ?string $status = 'Pinjam'): LengthAwarePaginator
    {
        return PinjamDetail::query()
            ->when($status !== null, fn (Builder $query): Builder => $query->where('status', $status))
            ->whereHas('pinjam', fn (Builder $query): Builder => $query
                ->whereBelongsTo($user, 'anggota'))
            ->with(['pinjam.petugas_pinjam', 'buku.kategori', 'petugas_kembali'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10);
    }
}
