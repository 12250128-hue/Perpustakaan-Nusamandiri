<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Dashboard Analitik Perpustakaan Setara Nusa</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9.5px; color: #222; padding: 12px; }
        .header { text-align: center; margin-bottom: 12px; border-bottom: 2px solid #28a745; padding-bottom: 8px; }
        .header h1 { font-size: 15px; color: #155724; margin-bottom: 2px; }
        .header p { font-size: 9.5px; color: #555; }
        .meta { margin-bottom: 10px; font-size: 9px; color: #444; text-align: right; }
        .kpi-table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .kpi-table td { width: 25%; border: 1px solid #cbd5e1; padding: 6px 8px; background: #f8faf9; }
        .kpi-label { font-size: 8px; color: #555; text-transform: uppercase; }
        .kpi-val { font-size: 13px; font-weight: bold; color: #155724; margin-top: 2px; }
        .section-title { font-size: 10.5px; font-weight: bold; color: #155724; margin: 10px 0 5px; border-left: 3px solid #28a745; padding-left: 6px; }
        table.data-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.data-table thead th { background: #28a745; color: #fff; padding: 4px 5px; text-align: left; border: 1px solid #218838; }
        table.data-table tbody td { padding: 4px 5px; border: 1px solid #dee2e6; }
        table.data-table tbody tr:nth-child(even) { background: #f8f9fa; }
        .footer { margin-top: 14px; font-size: 8.5px; color: #777; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <img src="{{ public_path('assets/dist/img/logo-setara-nusa.png') }}" alt="Logo Perpustakaan Setara Nusa"
            style="width: 40px; height: 40px; display: block; margin: 0 auto 5px;">
        <h1>LAPORAN DASHBOARD &amp; ANALITIK PERPUSTAKAAN</h1>
        <p>Perpustakaan Setara Nusa &mdash; Universitas Nusa Mandiri</p>
    </div>

    <div class="meta">
        <strong>Tahun Analitik:</strong> {{ $analytics['tahun'] }} &nbsp;|&nbsp;
        <strong>Dicetak:</strong> {{ now()->format('d/m/Y H:i') }} WIB
    </div>

    <table class="kpi-table">
        <tr>
            <td><div class="kpi-label">Koleksi Buku</div><div class="kpi-val">{{ number_format($statistics['totalBooks']) }}</div></td>
            <td><div class="kpi-label">Anggota Aktif</div><div class="kpi-val">{{ number_format($statistics['totalMembers']) }}</div></td>
            <td><div class="kpi-label">Sedang Dipinjam</div><div class="kpi-val">{{ number_format($statistics['activeLoans']) }}</div></td>
            <td><div class="kpi-label">Pengajuan Kembali</div><div class="kpi-val">{{ number_format($statistics['returnRequests']) }}</div></td>
        </tr>
        <tr>
            <td><div class="kpi-label">Hari Teramai</div><div class="kpi-val">{{ $analytics['busiestDay']['hari'] }} ({{ $analytics['busiestDay']['total'] }})</div></td>
            <td><div class="kpi-label">Kategori Terfavorit</div><div class="kpi-val">{{ $analytics['favoriteCategories'][0]['nama_kategori'] ?? '-' }}</div></td>
            <td><div class="kpi-label">Denda Belum Lunas</div><div class="kpi-val">Rp {{ number_format($analytics['unpaidFinesTotal'], 0, ',', '.') }}</div></td>
            <td><div class="kpi-label">Jaminan Tamu Ditahan</div><div class="kpi-val">{{ number_format($analytics['pendingGuestIdentities']) }}</div></td>
        </tr>
    </table>

    <div class="section-title">Matriks Tingkat Kunjungan per Kuartal ({{ $analytics['tahun'] }})</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Kuartal</th>
                <th>Periode</th>
                <th>Anggota</th>
                <th>Tamu Umum</th>
                <th>Total Kunjungan</th>
                <th>Pertumbuhan (QoQ)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($analytics['quarterlyVisits'] as $q)
                <tr>
                    <td>{{ $q['kuartal'] }}</td>
                    <td>{{ $q['periode'] }}</td>
                    <td>{{ $q['member'] }}</td>
                    <td>{{ $q['tamu'] }}</td>
                    <td>{{ $q['total'] }}</td>
                    <td>{{ $q['pertumbuhan'] === null ? '-' : ($q['pertumbuhan'] >= 0 ? '+' : '') . $q['pertumbuhan'] . '%' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="section-title">Distribusi Kunjungan per Hari (Total: {{ $analytics['totalVisits'] }})</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Hari</th>
                <th>Jumlah Kunjungan</th>
                <th>Porsi (%)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($analytics['visitsByDay'] as $day)
                <tr>
                    <td>{{ $day['hari'] }}</td>
                    <td>{{ $day['total'] }}</td>
                    <td>{{ $day['persentase'] }}%</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="section-title">Jenis / Kategori Buku Terfavorit</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Kategori</th>
                <th>Jumlah Koleksi</th>
                <th>Frekuensi Dipinjam</th>
                <th>Wishlist</th>
                <th>Porsi Peminjaman</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($analytics['favoriteCategories'] as $cat)
                <tr>
                    <td>{{ $cat['nama_kategori'] }}</td>
                    <td>{{ $cat['jumlah_buku'] }}</td>
                    <td>{{ $cat['total_pinjam'] }}</td>
                    <td>{{ $cat['total_wishlist'] }}</td>
                    <td>{{ $cat['persentase'] }}%</td>
                </tr>
            @empty
                <tr><td colspan="5" style="text-align: center; color: #888;">Belum ada data kategori.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">Top 5 Buku Paling Sering Dipinjam</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>No</th>
                <th>Judul Buku</th>
                <th>Kategori</th>
                <th>Frekuensi Dipinjam</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($analytics['topBooks'] as $book)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $book->judul_buku }}</td>
                    <td>{{ $book->kategori?->nama_kategori ?? 'Umum' }}</td>
                    <td>{{ $book->pinjam_details_count }}x</td>
                </tr>
            @empty
                <tr><td colspan="4" style="text-align: center; color: #888;">Belum ada data buku.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Dokumen ini digenerate secara otomatis oleh sistem Perpustakaan Setara Nusa.
    </div>
</body>
</html>
