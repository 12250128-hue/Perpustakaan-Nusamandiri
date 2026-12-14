<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Peminjaman</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #222; }
        .header { text-align: center; margin-bottom: 16px; border-bottom: 2px solid #28a745; padding-bottom: 10px; }
        .header h1 { font-size: 16px; color: #155724; }
        .header p { font-size: 10px; color: #555; margin-top: 2px; }
        .meta { display: flex; justify-content: space-between; margin-bottom: 12px; font-size: 9.5px; color: #444; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        thead th { background-color: #28a745; color: #fff; padding: 5px 4px; text-align: left; border: 1px solid #218838; }
        tbody tr:nth-child(even) { background-color: #f8f9fa; }
        tbody td { padding: 4px; border: 1px solid #dee2e6; vertical-align: top; }
        .text-danger { color: #dc3545; }
        .badge-kembali { background: #28a745; color: #fff; padding: 1px 5px; border-radius: 3px; font-size: 8.5px; }
        .badge-pinjam  { background: #17a2b8; color: #fff; padding: 1px 5px; border-radius: 3px; font-size: 8.5px; }
        .summary { margin-top: 10px; border-top: 1px solid #ccc; padding-top: 8px; text-align: right; }
        .summary strong { font-size: 11px; }
        .footer { margin-top: 20px; font-size: 8.5px; color: #888; text-align: center; }
    </style>
</head>
<body>

    <div class="header">
        <img src="{{ public_path('assets/dist/img/logo-setara-nusa.png') }}" alt="Logo Perpustakaan Setara Nusa"
            style="width: 44px; height: 44px; display: block; margin: 0 auto 6px;">
        <h1>LAPORAN PEMINJAMAN BUKU</h1>
        <p style="line-height: 1.35;">Perpustakaan<br><span style="white-space: nowrap;">Setara Nusa</span> — Universitas Nusa Mandiri</p>
    </div>

    <div class="meta">
        <div>
            <strong>Periode:</strong>
            {{ isset($filters['tgl_mulai']) ? \Carbon\Carbon::parse($filters['tgl_mulai'])->format('d/m/Y') : 'Semua' }}
            –
            {{ isset($filters['tgl_akhir']) ? \Carbon\Carbon::parse($filters['tgl_akhir'])->format('d/m/Y') : 'Sekarang' }}
        </div>
        <div>
            <strong>Status:</strong> {{ $filters['status'] ?? 'Semua' }}
            &nbsp;|&nbsp;
            <strong>Dicetak:</strong> {{ now()->format('d/m/Y H:i') }}
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:3%">No</th>
                <th style="width:12%">No. Pinjam</th>
                <th style="width:15%">Anggota</th>
                <th style="width:20%">Judul Buku</th>
                <th style="width:9%">Tgl. Pinjam</th>
                <th style="width:9%">Batas Kembali</th>
                <th style="width:9%">Tgl. Kembali</th>
                <th style="width:6%">Lama</th>
                <th style="width:9%">Denda/Hari</th>
                <th style="width:9%">Total Denda</th>
                <th style="width:7%">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($data as $i => $detail)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $detail->no_pinjam }}</td>
                    <td>
                        {{ $detail->pinjam?->namaPeminjam() ?? '-' }}
                        @if ($detail->pinjam?->isTamu())
                            <br><small style="color:#666;">Tamu{{ $detail->pinjam->labelIdentitas() ? ' — '.$detail->pinjam->labelIdentitas() : '' }}</small>
                        @endif
                    </td>
                    <td>{{ $detail->buku->judul_buku ?? '-' }}</td>
                    <td>{{ $detail->pinjam->tgl_pinjam->format('d/m/Y') }}</td>
                    <td>{{ $detail->tgl_kembali?->format('d/m/Y') ?? '-' }}</td>
                    <td>{{ $detail->tgl_pengembalian?->format('d/m/Y') ?? '-' }}</td>
                    <td>{{ $detail->lama_pinjam }} hr</td>
                    <td>Rp {{ number_format((float) $detail->denda, 0, ',', '.') }}</td>
                    <td>
                        @if ($detail->totalDenda() > 0)
                            <span class="text-danger">Rp {{ number_format($detail->totalDenda(), 0, ',', '.') }}</span>
                        @else
                            -
                        @endif
                    </td>
                    <td>
                        <span class="{{ $detail->status === 'Kembali' ? 'badge-kembali' : 'badge-pinjam' }}">
                            {{ $detail->status }}
                        </span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" style="text-align:center; color:#888;">Tidak ada data.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="summary">
        <strong>Total Denda Keseluruhan: Rp {{ number_format($totalDenda, 0, ',', '.') }}</strong>
        &nbsp;&nbsp;|&nbsp;&nbsp;
        Total Record: {{ $data->count() }}
    </div>

    <div class="footer">
        Dokumen ini digenerate secara otomatis oleh sistem Perpustakaan Setara Nusa.
    </div>

</body>
</html>
