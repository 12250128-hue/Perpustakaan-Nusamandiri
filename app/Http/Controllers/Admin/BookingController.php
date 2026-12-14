<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\AdminExportResponder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

    public function export(string $format): Response|BinaryFileResponse|StreamedResponse
    {
        $bookings = Booking::query()
            ->where('status', 'pending')
            ->with(['anggota', 'booking_detail.buku'])
            ->orderByDesc('tgl_booking')
            ->get();

        $rows = [];
        foreach ($bookings as $index => $booking) {
            $titles = $booking->booking_detail
                ->map(fn ($detail): string => $detail->buku?->judul_buku ?? '-')
                ->implode(', ');

            $rows[] = [
                $index + 1,
                $booking->id_booking,
                $booking->tgl_booking?->format('d/m/Y H:i') . ' WIB',
                $booking->batas_ambil?->format('d/m/Y H:i') . ' WIB',
                $booking->anggota?->nama ?? '-',
                $titles !== '' ? $titles : '-',
                $booking->batas_ambil?->isPast() ? 'Kedaluwarsa' : 'Menunggu diambil',
            ];
        }

        return AdminExportResponder::respond(
            $format,
            'data-pemesanan-booking',
            'Data Pemesanan Buku (Booking Pending)',
            'Seluruh data pemesanan berstatus pending',
            [[
                'title' => 'Data Pemesanan',
                'headings' => ['No', 'ID Booking', 'Tanggal Booking', 'Batas Ambil', 'Anggota', 'Judul Buku', 'Status'],
                'rows' => $rows,
            ]],
            'Total Data Pemesanan Pending: ' . count($rows),
        );
    }

    public function show(Booking $booking): View
    {
        abort_unless($booking->status === 'pending', 404);

        $booking->load(['anggota', 'booking_detail.buku.kategori']);

        return view('admin.booking.show', compact('booking'));
    }

    public function verifyQr(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:100'],
        ]);

        $rawCode = trim($validated['kode']);
        $bookingCode = str_starts_with(strtoupper($rawCode), 'BOOKING|')
            ? trim(substr($rawCode, 8))
            : $rawCode;

        $booking = Booking::query()
            ->where('id_booking', $bookingCode)
            ->where('status', 'pending')
            ->first();

        if (! $booking) {
            return response()->json([
                'message' => "Booking dengan kode \"{$bookingCode}\" tidak ditemukan atau sudah diproses.",
            ], 404);
        }

        return response()->json([
            'message' => 'Booking ditemukan.',
            'redirect' => route('admin.transaksi.booking.show', $booking),
        ]);
    }
}
