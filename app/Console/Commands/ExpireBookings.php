<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\Buku;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

#[Signature('bookings:expire')]
#[Description('Release stock and delete bookings past their pickup deadline')]
class ExpireBookings extends Command
{
    public function handle(): int
    {
        $expiredCount = 0;

        Booking::query()
            ->where('status', 'pending')
            ->whereNotNull('batas_ambil')
            ->where('batas_ambil', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($bookings) use (&$expiredCount): void {
                foreach ($bookings as $candidate) {
                    $wasExpired = DB::transaction(function () use ($candidate): bool {
                        $booking = Booking::query()
                            ->whereKey($candidate->id)
                            ->where('status', 'pending')
                            ->where('batas_ambil', '<=', now())
                            ->lockForUpdate()
                            ->with('booking_detail')
                            ->first();

                        if ($booking === null) {
                            return false;
                        }

                        $bookIds = $booking->booking_detail
                            ->pluck('buku_id')
                            ->unique()
                            ->sort()
                            ->values();
                        $books = Buku::query()
                            ->whereKey($bookIds)
                            ->orderBy('id')
                            ->lockForUpdate()
                            ->get()
                            ->keyBy('id');

                        foreach ($booking->booking_detail as $detail) {
                            $book = $books->get($detail->buku_id);

                            if ($book === null || $book->dibooking < $detail->jumlah) {
                                throw new RuntimeException('Jumlah buku yang dibooking tidak sesuai dengan data booking.');
                            }

                            $book->increment('stok', $detail->jumlah);
                            $book->decrement('dibooking', $detail->jumlah);
                        }

                        $booking->delete();

                        return true;
                    });

                    if ($wasExpired) {
                        $expiredCount++;
                    }
                }
            });

        $this->info("Expired {$expiredCount} booking(s).");

        return self::SUCCESS;
    }
}
