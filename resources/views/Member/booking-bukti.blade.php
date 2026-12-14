@extends('Member.Layout.main')

@section('title', 'Data Booking')
@section('content')
    <main class="container pt-4 pb-5">
        <div class="alert alert-info no-print" role="alert">
            Waktu pengambilan buku 1x24 jam dari booking. Jika tidak diambil sampai batas waktu, booking akan dibatalkan otomatis.
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-end no-print">
                <button type="button" class="btn btn-outline-primary" onclick="window.print()">
                    <i class="fas fa-print" aria-hidden="true"></i> Cetak
                </button>
                <a href="{{ route('member.booking.pdf', $booking) }}" class="btn btn-outline-danger ml-2">
                    <i class="fas fa-file-pdf" aria-hidden="true"></i> Unduh PDF
                </a>
            </div>
            <div class="card-body">
                <h2 class="receipt-title">Data Booking</h2>

                @isset($qrBase64)
                    <div class="text-center mb-4">
                        <div class="d-inline-block p-2 bg-white border rounded">
                            <img src="data:image/png;base64,{{ $qrBase64 }}" alt="QR Code Verifikasi Booking" style="width: 120px; height: 120px;">
                        </div>
                        <div class="small text-muted mt-1">Tunjukkan QR Code ini ke petugas untuk verifikasi pengambilan buku.</div>
                    </div>
                @endisset

                <div class="table-responsive receipt-summary-wrap">
                    <table class="table table-bordered receipt-summary">
                        <thead>
                            <tr>
                                <th>ID Booking</th>
                                <th>Tanggal Booking</th>
                                <th>Batas Ambil</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>{{ $booking->id_booking }}</td>
                                <td>
                                    {{ $booking->tgl_booking?->format('Y-m-d') ?? '-' }}<br>
                                    {{ $booking->tgl_booking?->format('H:i:s') ?? '-' }}
                                </td>
                                <td>
                                    {{ $booking->batas_ambil?->format('Y-m-d') ?? '-' }}<br>
                                    {{ $booking->batas_ambil?->format('H:i:s') ?? '-' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered receipt-details">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>ID Booking</th>
                                <th>Judul Buku</th>
                                <th>Pengarang</th>
                                <th>Penerbit</th>
                                <th>Tahun Terbit</th>
                                <th>Kategori</th>
                                <th>Lama Pinjam</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($booking->booking_detail as $detail)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $booking->id_booking }}</td>
                                    <td>{{ $detail->buku->judul_buku }}</td>
                                    <td>{{ $detail->buku->pengarang }}</td>
                                    <td>{{ $detail->buku->penerbit }}</td>
                                    <td>{{ $detail->buku->tahun_terbit }}</td>
                                    <td>{{ $detail->buku->kategori?->nama_kategori ?? 'Belum dikategorikan' }}</td>
                                    <td>{{ $detail->lama_pinjam }} hari</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <footer class="receipt-footer">
                    <img src="{{ asset('assets/dist/img/logo-setara-nusa.png') }}" alt="Logo Perpustakaan Setara Nusa"
                        class="d-block mx-auto mb-2" style="width: 48px; height: 48px;">
                    <strong>Perpustakaan<br><span style="white-space: nowrap;">Setara Nusa</span></strong><br>
                    Universitas Nusa Mandiri
                </footer>
            </div>
        </div>
    </main>

    <style>
        .receipt-title {
            color: var(--elib-text);
            font-size: 1.6rem;
            font-weight: 700;
            margin: 0 0 1.5rem;
            text-align: center;
        }

        .receipt-summary-wrap {
            margin: 0 auto 2rem;
            max-width: 560px;
        }

        .receipt-summary,
        .receipt-details {
            margin: 0;
            min-width: 0;
        }

        .receipt-summary th,
        .receipt-summary td {
            text-align: center;
        }

        .receipt-details thead th {
            background-color: #48ad55 !important;
            border-color: #3b9847 !important;
            color: #fff !important;
        }

        .receipt-details tbody tr:nth-of-type(even) {
            background-color: #f0f3f5;
        }

        .receipt-footer {
            color: var(--elib-muted);
            font-size: 0.75rem;
            line-height: 1.5;
            margin-top: 1.5rem;
            text-align: center;
        }

        @media print {
            .no-print,
            .main-header,
            .footer,
            .navbar {
                display: none !important;
            }

            body,
            .content,
            .content-wrapper,
            .content-header,
            .card,
            .card-body,
            .table,
            .table th,
            .table td {
                background: #fff !important;
                color: #000 !important;
                border-color: #aaa !important;
                box-shadow: none !important;
            }

            .card {
                border: 0 !important;
                box-shadow: none !important;
            }

            .table {
                min-width: 0 !important;
            }

            .receipt-summary-wrap {
                max-width: 560px !important;
            }

            .receipt-details thead th {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .receipt-details tbody tr:nth-of-type(even) {
                background-color: #f0f3f5 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
@endsection
