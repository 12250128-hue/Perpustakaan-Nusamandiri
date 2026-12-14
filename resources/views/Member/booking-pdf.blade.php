<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Data Booking {{ $booking->id_booking }}</title>
    <style>
        body {
            color: #212529;
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            margin: 32px;
        }

        h1 {
            font-size: 20px;
            margin: 0 0 18px;
            text-align: center;
        }

        table {
            border-collapse: collapse;
        }

        table.summary {
            margin: 0 auto 36px;
            width: 62%;
        }

        .summary th,
        .summary td {
            border: 1px solid #d5d9dc;
            padding: 8px 6px;
            text-align: center;
            vertical-align: middle;
        }

        .summary th {
            background-color: #e8e8e8;
            font-size: 10px;
        }

        table.books {
            width: 100%;
        }

        .books th,
        .books td {
            border: 1px solid #777;
            padding: 7px 6px;
            text-align: left;
            vertical-align: middle;
        }

        .books thead th {
            background-color: #48ad55;
            border-color: #3b9847;
            color: #fff;
            font-size: 10px;
        }

        .books tbody tr:nth-child(even) {
            background-color: #f0f3f5;
        }

        .books td {
            font-size: 10px;
        }

        .books th {
            text-align: center;
        }

        .footer {
            color: #777;
            font-size: 9px;
            line-height: 1.5;
            margin-top: 24px;
            text-align: center;
        }
    </style>
</head>

<body>
    <h1>Data Booking</h1>

    @isset($qrBase64)
        <div style="text-align: center; margin-bottom: 16px;">
            <img src="data:image/png;base64,{{ $qrBase64 }}" alt="QR Code Booking" style="width: 90px; height: 90px;">
            <div style="font-size: 9px; color: #555; margin-top: 4px;">QR Verifikasi Booking: {{ $booking->id_booking }}</div>
        </div>
    @endisset

    <table class="summary">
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

    <table class="books">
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

    <div class="footer">
        <img src="{{ public_path('assets/dist/img/logo-setara-nusa.png') }}" alt="Logo Perpustakaan Setara Nusa"
            style="width: 42px; height: 42px; display: block; margin: 0 auto 6px;">
        <strong>Perpustakaan<br><span style="white-space: nowrap;">Setara Nusa</span></strong><br>
        Universitas Nusa Mandiri
    </div>
</body>

</html>
