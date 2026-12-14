@extends('admin.layout.main')

@section('title', 'Data Pemesanan')
@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center" style="gap: 8px;">
                        <h3 class="card-title mb-0"><i class="fas fa-receipt mr-1"></i> Daftar Pemesanan Pending</h3>
                        <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                            @include('admin.partials.export-buttons', [
                                'pdfUrl' => route('admin.transaksi.booking.export', 'pdf'),
                                'xlsxUrl' => route('admin.transaksi.booking.export', 'xlsx'),
                                'csvUrl' => route('admin.transaksi.booking.export', 'csv'),
                            ])
                            <button type="button" class="btn btn-sm btn-info" data-toggle="modal" data-target="#scannerBookingModal">
                                <i class="fas fa-qrcode mr-1"></i> Scan QR Booking
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <table id="data-booking" class="table table-bordered table-striped">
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

    <div class="modal fade" id="scannerBookingModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title"><i class="fas fa-qrcode mr-1"></i> Scan QR Code Bukti Booking</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body text-center">
                    <p class="text-muted small">Arahkan kamera ke QR Code pada Bukti Booking anggota.</p>
                    <div id="booking-qr-reader" style="width: 100%; min-height: 250px;"></div>
                    <div id="booking-qr-results" class="mt-2 font-weight-bold text-info"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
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

        let bookingQrScanner = null;

        $('#scannerBookingModal').on('shown.bs.modal', function () {
            function onScanSuccess(decodedText) {
                let kode = decodedText.trim();
                $('#booking-qr-results').text('Memverifikasi: ' + kode);

                if (bookingQrScanner) {
                    bookingQrScanner.clear();
                }

                $.post(@json(route('admin.transaksi.booking.verifikasi-qr')), {
                    _token: @json(csrf_token()),
                    kode: kode
                }).done(function (response) {
                    $('#scannerBookingModal').modal('hide');
                    toastr.success(response.message);
                    if (response.redirect) {
                        window.location.assign(response.redirect);
                    }
                }).fail(function (xhr) {
                    const msg = xhr.responseJSON?.message || 'QR Booking tidak valid.';
                    $('#booking-qr-results').removeClass('text-info').addClass('text-danger').text(msg);
                    toastr.error(msg);
                });
            }

            bookingQrScanner = new Html5QrcodeScanner("booking-qr-reader", { fps: 10, qrbox: 200 });
            bookingQrScanner.render(onScanSuccess);
        });

        $('#scannerBookingModal').on('hidden.bs.modal', function () {
            if (bookingQrScanner) {
                bookingQrScanner.clear();
            }
        });
    </script>
@endpush
