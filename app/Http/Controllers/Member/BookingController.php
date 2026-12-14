<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\QrCodeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function index(Request $request): View
    {
        $bookings = Booking::query()
            ->whereBelongsTo($request->user(), 'anggota')
            ->with('booking_detail.buku.kategori')
            ->orderByDesc('tgl_booking')
            ->orderByDesc('id')
            ->paginate(10);

        return view('Member.booking', compact('bookings'));
    }

    public function show(Request $request, Booking $booking, QrCodeService $qrCodeService): View
    {
        $booking = $this->bookingForMember($request, $booking);
        $qrBase64 = $qrCodeService->generateQrPngBase64('BOOKING|'.$booking->id_booking, 140);

        return view('Member.booking-bukti', compact('booking', 'qrBase64'));
    }

    public function pdf(Request $request, Booking $booking, QrCodeService $qrCodeService): Response
    {
        $booking = $this->bookingForMember($request, $booking);
        $qrBase64 = $qrCodeService->generateQrPngBase64('BOOKING|'.$booking->id_booking, 120);

        return Pdf::loadView('Member.booking-pdf', compact('booking', 'qrBase64'))
            ->setPaper('a4')
            ->download('bukti-booking-'.$booking->id_booking.'.pdf');
    }

    private function bookingForMember(Request $request, Booking $booking): Booking
    {
        return Booking::query()
            ->whereBelongsTo($request->user(), 'anggota')
            ->with(['anggota', 'booking_detail.buku.kategori'])
            ->findOrFail($booking->id);
    }
}
