@extends('admin.layout.main')

@section('title', 'Data Pemesanan')
@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <table id="data-booking" class="table table-bordered table-striped" data-enhanced-table>
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>ID Booking</th>
                                    <th>Tanggal Booking</th>
                                    <th>Batas Ambil</th>
                                    <th>Anggota</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($bookings as $booking)
                                    <tr>
                                        <td>{{ $bookings->firstItem() + $loop->index }}</td>
                                        <td>{{ $booking->id_booking }}</td>
                                        <td>{{ $booking->tgl_booking->format('d/m/Y H:i') }}</td>
                                        <td>{{ $booking->batas_ambil->format('d/m/Y H:i') }}</td>
                                        <td>{{ $booking->anggota->nama }}</td>
                                        <td>
                                            @if ($booking->batas_ambil->isPast())
                                                <span class="badge badge-danger">Kedaluwarsa</span>
                                            @else
                                                <span class="badge badge-warning">Menunggu diambil</span>
                                            @endif
                                        </td>
                                        <td>
                                            <a href="{{ route('admin.transaksi.booking.show', $booking) }}"
                                                class="btn btn-xs btn-primary" title="Detail booking">
                                                <i class="fas fa-eye"></i> Detail
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <div class="mt-3">
                            {{ $bookings->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            $("#data-booking").DataTable({
                "responsive": true,
                "autoWidth": false,
                "paging": false,
                "searching": true,
                "info": false,
            });
        });
    </script>
@endpush
