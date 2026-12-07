<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingDetail;
use App\Models\Buku;
use App\Models\Pinjam;
use App\Models\PinjamDetail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class PinjamController extends Controller
{
    public function store(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'denda' => ['required', 'array', 'min:1'],
            'denda.*' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'lama' => ['prohibited'],
            'lama_khusus' => ['prohibited'],
        ]);

        $loan = DB::transaction(function () use ($request, $booking, $validated): ?Pinjam {
            $lockedBooking = Booking::query()
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedBooking->status !== 'pending') {
                throw ValidationException::withMessages([
                    'booking' => 'Booking ini sudah tidak dapat diproses.',
                ]);
            }

            if ($lockedBooking->batas_ambil <= now()) {
                return null;
            }

            $bookingDetails = BookingDetail::query()
                ->where('booking_id', $lockedBooking->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($bookingDetails->isEmpty()) {
                throw ValidationException::withMessages([
                    'booking' => 'Booking tidak memiliki buku untuk dipinjam.',
                ]);
            }

            $bookingDetailIds = $bookingDetails
                ->pluck('id')
                ->map(fn (int $id): string => (string) $id)
                ->sort()
                ->values();
            $penaltyDetailIds = collect(array_keys($validated['denda']))
                ->map(fn (string|int $id): string => (string) $id)
                ->sort()
                ->values();
            if ($bookingDetailIds->all() !== $penaltyDetailIds->all()) {
                throw ValidationException::withMessages([
                    'denda' => 'Denda harus diisi untuk setiap buku pada booking.',
                ]);
            }

            $books = Buku::query()
                ->whereKey($bookingDetails->pluck('buku_id')->unique())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($books->count() !== $bookingDetails->pluck('buku_id')->unique()->count()) {
                throw new RuntimeException('Buku pada booking tidak ditemukan.');
            }

            foreach ($bookingDetails as $detail) {
                $book = $books->get($detail->buku_id);

                if ($book->dibooking < $detail->jumlah) {
                    throw new RuntimeException('Jumlah buku yang dibooking tidak sesuai dengan data booking.');
                }
            }

            $loanDate = now();
            $loan = Pinjam::create([
                'no_pinjam' => (string) Str::uuid(),
                'tgl_pinjam' => $loanDate,
                'id_booking' => $lockedBooking->id_booking,
                'id_user' => $lockedBooking->user_id,
                'id_petugas_pinjam' => (string) $request->user()->id,
            ]);
            $loan->update([
                'no_pinjam' => 'P'.$loanDate->format('ymd').str_pad((string) $loan->id, 3, '0', STR_PAD_LEFT),
            ]);

            foreach ($bookingDetails as $detail) {
                $book = $books->get($detail->buku_id);
                $loanDuration = $detail->lama_pinjam;

                PinjamDetail::create([
                    'no_pinjam' => $loan->no_pinjam,
                    'id_buku' => $book->id,
                    'tgl_kembali' => $loanDate->copy()->addDays($loanDuration),
                    'tgl_pengembalian' => null,
                    'status' => 'Pinjam',
                    'denda' => $validated['denda'][$detail->id],
                    'lama_pinjam' => $loanDuration,
                    'id_petugas_kembali' => null,
                ]);

                $book->update([
                    'dibooking' => $book->dibooking - $detail->jumlah,
                    'dipinjam' => $book->dipinjam + $detail->jumlah,
                ]);
            }

            $lockedBooking->booking_detail()->delete();
            $lockedBooking->delete();

            return $loan;
        });

        if ($loan === null) {
            return redirect()
                ->route('admin.transaksi.booking.show', $booking)
                ->with('error', 'Booking sudah melewati batas waktu pengambilan.');
        }

        return redirect()
            ->route('admin.transaksi.booking.index')
            ->with('success', 'Data pinjaman berhasil disimpan dan booking telah dihapus.');
    }
}
