<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pengingat Jatuh Tempo Peminjaman Buku</title>
    <style>
        body { font-family: sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 20px; background-color: #f7f9fa; }
        .card { max-width: 580px; margin: 0 auto; background: #fff; border-radius: 8px; border: 1px solid #e0e0e0; overflow: hidden; }
        .header { background: #28a745; color: #fff; padding: 20px; text-align: center; }
        .header h2 { margin: 0; font-size: 20px; }
        .body { padding: 24px; }
        .info-box { background: #fdf7e7; border-left: 4px solid #f0ad4e; padding: 12px 16px; margin: 16px 0; border-radius: 4px; }
        .details { width: 100%; border-collapse: collapse; margin: 16px 0; }
        .details td { padding: 8px 6px; border-bottom: 1px solid #eee; }
        .details td.label { font-weight: bold; width: 40%; color: #666; }
        .footer { text-align: center; font-size: 12px; color: #888; padding: 16px; background: #f1f1f1; }
    </style>
</head>
<body>
    <div class="card">
        <div class="header">
            <img src="{{ isset($message) ? $message->embed(public_path('assets/dist/img/logo-setara-nusa.png')) : asset('assets/dist/img/logo-setara-nusa.png') }}"
                alt="Logo Perpustakaan Setara Nusa" style="width: 52px; height: 52px; display: block; margin: 0 auto 8px;">
            <h2 style="line-height: 1.25;">Perpustakaan<br><span style="white-space: nowrap;">Setara Nusa</span></h2>
            <p style="margin: 4px 0 0; font-size: 13px;">Pengingat Batas Waktu Pengembalian Buku</p>
        </div>
        <div class="body">
            <p>Halo, <strong>{{ $detail->pinjam->anggota->nama }}</strong>,</p>
            <p>Ini adalah pengingat otomatis bahwa masa peminjaman buku berikut akan segera berakhir <strong>besok</strong>:</p>

            <table class="details">
                <tr>
                    <td class="label">Judul Buku:</td>
                    <td><strong>{{ $detail->buku->judul_buku }}</strong></td>
                </tr>
                <tr>
                    <td class="label">No. Peminjaman:</td>
                    <td>{{ $detail->no_pinjam }}</td>
                </tr>
                <tr>
                    <td class="label">Tanggal Pinjam:</td>
                    <td>{{ $detail->pinjam->tgl_pinjam->format('d/m/Y') }}</td>
                </tr>
                <tr>
                    <td class="label">Batas Pengembalian:</td>
                    <td style="color: #d9534f; font-weight: bold;">{{ $detail->tgl_kembali?->format('d/m/Y H:i') ?? '-' }}</td>
                </tr>
                <tr>
                    <td class="label">Tarif Denda:</td>
                    <td>Rp{{ number_format((float) $detail->denda, 0, ',', '.') }} / hari keterlambatan</td>
                </tr>
            </table>

            <div class="info-box">
                💡 <strong>Tips:</strong> Anda dapat memperpanjang masa pinjam secara mandiri melalui menu <em>Sedang Pinjam</em> di situs Perpustakaan Setara Nusa sebelum batas waktu berakhir, atau segera kembalikan buku ke meja perpustakaan untuk menghindari sanksi denda.
            </div>

            <p style="margin-top: 24px;">Terima kasih atas kerja sama Anda dalam menjaga dan merawat koleksi perpustakaan.</p>
        </div>
        <div class="footer">
            Email ini dikirim secara otomatis oleh Sistem Informasi Perpustakaan Setara Nusa.
        </div>
    </div>
</body>
</html>
