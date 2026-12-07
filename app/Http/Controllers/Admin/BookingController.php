<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function index(): View
    {
        $bookings = Booking::query()
            ->where('status', 'pending')
            ->with('anggota')
            ->orderByDesc('tgl_booking')
            ->paginate(10);

        return view('admin.booking.index', compact('bookings'));
    }

    public function show(Booking $booking): View
    {
        abort_unless($booking->status === 'pending', 404);

        $booking->load(['anggota', 'booking_detail.buku.kategori']);

        return view('admin.booking.show', compact('booking'));
    }
}
