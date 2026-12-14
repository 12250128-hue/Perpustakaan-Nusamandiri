<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingDetail;
use App\Models\Buku;
use App\Models\Temp;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class KeranjangController extends Controller
{
    private const MAXIMUM_BOOKS = 3;

    private const BOOK_LIMIT_MESSAGE = 'Total buku di keranjang, booking, dan sedang dipinjam tidak boleh lebih dari tiga.';

    private const DUPLICATE_BOOK_MESSAGE = 'Buku sudah dibooking atau sedang dipinjam.';

    public function index(Request $request): View|RedirectResponse
    {
        $items = $request->user()
            ->keranjang()
            ->with('buku.kategori')
            ->get();

        if ($items->isEmpty()) {
            return redirect()->route('member.index')->with('info', 'Tidak ada buku di keranjang.');
        }

        return view('Member.keranjang', [
            'items' => $items,
            'hasUnavailableBooks' => $items->contains(
                fn (Temp $item): bool => $item->buku === null || $item->buku->stok < 1,
            ),
        ]);
    }

    public function store(Request $request, Buku $buku): RedirectResponse
    {
        $result = DB::transaction(function () use ($request, $buku): ?string {
            $user = User::query()
                ->lockForUpdate()
                ->findOrFail($request->user()->id);

            if ($delinquencyMessage = $user->hasOverdueOrUnpaidFine()) {
                return $delinquencyMessage;
            }

            $book = Buku::query()->lockForUpdate()->findOrFail($buku->id);
            $pendingBookingDetails = $this->pendingBookingDetails($user);
            $borrowedBookIds = $this->borrowedBookIds($user);

            if ($user->keranjang()->where('id_buku', $book->id)->exists()) {
                return 'Buku sudah ada di keranjang.';
            }

            if ($pendingBookingDetails->contains('buku_id', $book->id) || $borrowedBookIds->contains($book->id)) {
                return self::DUPLICATE_BOOK_MESSAGE;
            }

            if ($book->stok < 1) {
                return 'Buku sedang tidak tersedia.';
            }

            if ($user->keranjang()->count() + $pendingBookingDetails->sum('jumlah') + $borrowedBookIds->count() >= self::MAXIMUM_BOOKS) {
                return self::BOOK_LIMIT_MESSAGE;
            }

            Temp::create([
                'id_buku' => $book->id,
                'id_user' => $user->id,
            ]);

            return null;
        });

        if ($result !== null) {
            return redirect()->route('member.index')->with('error', $result);
        }

        return redirect()->route('member.index')->with('success', 'Buku berhasil ditambahkan ke keranjang.');
    }

    public function destroy(Request $request, Buku $buku): RedirectResponse
    {
        $request->user()
            ->keranjang()
            ->where('id_buku', $buku->id)
            ->delete();

        return back()->with('success', 'Buku berhasil dihapus dari keranjang.');
    }

    public function checkout(Request $request): RedirectResponse
    {
        $booking = DB::transaction(function () use ($request): Booking {
            $user = User::query()
                ->lockForUpdate()
                ->findOrFail($request->user()->id);

            if ($delinquencyMessage = $user->hasOverdueOrUnpaidFine()) {
                throw ValidationException::withMessages([
                    'keranjang' => $delinquencyMessage,
                ]);
            }

            $cartItems = $user->keranjang()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'keranjang' => 'Tidak ada buku di keranjang.',
                ]);
            }

            $validated = Validator::make($request->all(), [
                'lama' => ['required', 'array', 'min:1'],
                'lama.*' => ['required', Rule::in(['7', '14', 'custom'])],
                'lama_khusus' => ['sometimes', 'array'],
                'lama_khusus.*' => ['nullable', 'integer', 'min:1', 'max:30'],
            ])->validate();

            $cartItemIds = $cartItems
                ->pluck('id')
                ->map(fn (int $id): string => (string) $id)
                ->sort()
                ->values();
            $durationItemIds = collect(array_keys($validated['lama']))
                ->map(fn (string|int $id): string => (string) $id)
                ->sort()
                ->values();

            if ($cartItemIds->all() !== $durationItemIds->all()) {
                throw ValidationException::withMessages([
                    'lama' => 'Pilih lama pinjam untuk setiap buku di keranjang.',
                ]);
            }

            $pendingBookingDetails = $this->pendingBookingDetails($user);
            $borrowedBookIds = $this->borrowedBookIds($user);
            $cartBookIds = $cartItems->pluck('id_buku');

            if (
                $cartBookIds->intersect($pendingBookingDetails->pluck('buku_id'))->isNotEmpty()
                || $cartBookIds->intersect($borrowedBookIds)->isNotEmpty()
            ) {
                throw ValidationException::withMessages([
                    'keranjang' => self::DUPLICATE_BOOK_MESSAGE,
                ]);
            }

            if (
                $cartItems->count() + $pendingBookingDetails->sum('jumlah') + $borrowedBookIds->count()
                > self::MAXIMUM_BOOKS
            ) {
                throw ValidationException::withMessages([
                    'keranjang' => self::BOOK_LIMIT_MESSAGE,
                ]);
            }

            $books = Buku::query()
                ->whereKey($cartItems->pluck('id_buku'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($books->count() !== $cartItems->count() || $books->contains(fn (Buku $book): bool => $book->stok < 1)) {
                throw ValidationException::withMessages([
                    'keranjang' => 'Ada buku yang stoknya kosong, silakan hapus terlebih dahulu.',
                ]);
            }

            $bookingDate = now();
            $booking = Booking::create([
                'id_booking' => (string) Str::uuid(),
                'user_id' => $user->id,
                'status' => 'pending',
                'tgl_booking' => $bookingDate,
                'batas_ambil' => $bookingDate->copy()->addDay(),
            ]);
            $booking->update([
                'id_booking' => 'B'.$bookingDate->format('ymd').str_pad((string) $booking->id, 3, '0', STR_PAD_LEFT),
            ]);

            foreach ($cartItems as $cartItem) {
                $book = $books->get($cartItem->id_buku);
                $selectedDuration = $validated['lama'][$cartItem->id];

                if ($selectedDuration === 'custom') {
                    $customDuration = $validated['lama_khusus'][$cartItem->id] ?? null;

                    if ($customDuration === null) {
                        throw ValidationException::withMessages([
                            'lama_khusus.'.$cartItem->id => 'Isi lama pinjam khusus antara 1 sampai 30 hari.',
                        ]);
                    }

                    $loanDuration = (int) $customDuration;
                } else {
                    $loanDuration = (int) $selectedDuration;
                }

                $updatedRows = Buku::query()
                    ->whereKey($book->id)
                    ->where('stok', '>', 0)
                    ->decrement('stok');

                if ($updatedRows !== 1) {
                    throw ValidationException::withMessages([
                        'keranjang' => 'Ada buku yang stoknya kosong, silakan hapus terlebih dahulu.',
                    ]);
                }

                $book->increment('dibooking');

                $booking->booking_detail()->create([
                    'buku_id' => $book->id,
                    'jumlah' => 1,
                    'lama_pinjam' => $loanDuration,
                ]);
            }

            $user->keranjang()->delete();

            return $booking;
        });

        return redirect()
            ->route('member.booking.show', $booking)
            ->with('success', 'Booking berhasil disimpan.');
    }

    /**
     * @return Collection<int, BookingDetail>
     */
    private function pendingBookingDetails(User $user): Collection
    {
        return BookingDetail::query()
            ->whereHas('booking', fn (Builder $query): Builder => $query
                ->whereBelongsTo($user, 'anggota')
                ->where('status', 'pending'))
            ->get(['buku_id', 'jumlah']);
    }

    /**
     * @return SupportCollection<int, int>
     */
    private function borrowedBookIds(User $user): SupportCollection
    {
        if (! Schema::hasTable('pinjam') || ! Schema::hasTable('pinjam_detail')) {
            return collect();
        }

        return DB::table('pinjam as pinjaman')
            ->join('pinjam_detail as detail', 'pinjaman.no_pinjam', '=', 'detail.no_pinjam')
            ->where('pinjaman.id_user', $user->id)
            ->where('detail.status', 'Pinjam')
            ->pluck('detail.id_buku');
    }
}
