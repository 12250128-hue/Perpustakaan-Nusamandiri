@extends('Member.Layout.main')

@section('title', 'Data Booking')
@section('content')
    <main class="container pt-4 pb-5">
        <div class="alert alert-info" role="alert">
            Waktu pengambilan buku maksimal 1x24 jam sejak booking dibuat. Booking yang melewati batas akan dibatalkan otomatis.
        </div>

        @forelse ($bookings as $booking)
            <div class="card">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <strong>ID Booking: {{ $booking->id_booking }}</strong><br>
                        <span>Tanggal Booking: {{ $booking->tgl_booking?->format('d/m/Y H:i') ?? '-' }}</span><br>
                        <span>Batas Ambil: {{ $booking->batas_ambil?->format('d/m/Y H:i') ?? '-' }}</span>
                    </div>
                    <a href="{{ route('member.booking.show', $booking) }}" class="btn btn-outline-primary">
                        Lihat Bukti Booking
                    </a>
                </div>
            </div>
        @empty
            <div class="alert alert-info">
                Tidak ada buku yang dibooking.
                <a href="{{ route('member.index') }}" class="alert-link">Lihat katalog buku</a>.
            </div>
        @endforelse

        {{ $bookings->links() }}
    </main>
@endsection
