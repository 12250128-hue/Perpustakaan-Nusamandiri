<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Label Barcode Buku — {{ $buku->judul_buku }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 8.5px;
            background: #fff;
            padding: 10px;
        }
        .label-wrap {
            border: 1.5px dashed #28a745;
            border-radius: 6pt;
            padding: 10pt;
            width: 220pt;
            text-align: center;
            background: #ffffff;
        }
        .lib-title {
            font-size: 9pt;
            font-weight: bold;
            color: #155724;
            border-bottom: 1.5px solid #28a745;
            padding-bottom: 3pt;
            margin-bottom: 6pt;
            letter-spacing: 0.5pt;
        }
        .book-title {
            font-size: 9.5pt;
            font-weight: bold;
            margin-bottom: 2pt;
            color: #111;
            line-height: 1.3;
        }
        .author {
            font-size: 8pt;
            color: #555;
            margin-bottom: 2pt;
        }
        .meta-info {
            font-size: 7.5pt;
            color: #777;
            margin-bottom: 8pt;
        }
        .codes-table {
            width: 100%;
            margin-top: 6pt;
            border-collapse: collapse;
        }
        .codes-table td {
            vertical-align: middle;
            text-align: center;
            padding: 2pt;
        }
        .barcode-1d-img {
            max-width: 130pt;
            height: 38pt;
            display: block;
            margin: 0 auto;
        }
        .barcode-number {
            font-family: 'Courier New', monospace;
            font-size: 8pt;
            font-weight: bold;
            letter-spacing: 1.5pt;
            color: #222;
            margin-top: 2pt;
        }
        .qr-img {
            width: 52pt;
            height: 52pt;
            display: block;
            margin: 0 auto;
        }
        .qr-label {
            font-size: 6pt;
            color: #888;
            margin-top: 1pt;
        }
        .kategori {
            margin-top: 6pt;
            font-size: 7pt;
            font-weight: bold;
            color: #155724;
            background: #e8f5e9;
            border: 1px solid #c8e6c9;
            padding: 2pt 8pt;
            border-radius: 4pt;
            display: inline-block;
        }
    </style>
</head>
<body>
    <div class="label-wrap">
        <div class="lib-title">
            <img src="{{ public_path('assets/dist/img/logo-setara-nusa.png') }}" alt="Logo Perpustakaan Setara Nusa"
                style="width: 24pt; height: 24pt; display: block; margin: 0 auto 2pt;">
            Perpustakaan<br><span style="white-space: nowrap;">Setara Nusa</span>
        </div>
        <div class="book-title">{{ \Illuminate\Support\Str::limit($buku->judul_buku, 38) }}</div>
        <div class="author">{{ $buku->pengarang ?: '-' }}</div>
        <div class="meta-info">ISBN: {{ $buku->isbn ?: '-' }} &bull; Thn: {{ $buku->tahun_terbit ?: '-' }}</div>

        <table class="codes-table">
            <tr>
                <td style="width: 70%; text-align: center; border-right: 1px dotted #ccc;">
                    {{-- 1. Barcode Garis-Garis Linear (1D Code 128) --}}
                    <img class="barcode-1d-img" src="data:image/png;base64,{{ $barcode1dBase64 }}" alt="Barcode Garis Buku">
                    <div class="barcode-number">{{ $cleanBarcode }}</div>
                </td>
                <td style="width: 30%; text-align: center;">
                    {{-- 2. QR Code 2D --}}
                    <img class="qr-img" src="data:image/png;base64,{{ $qrBase64 }}" alt="QR Code Buku">
                    <div class="qr-label">Scan QR</div>
                </td>
            </tr>
        </table>

        @if ($buku->kategori)
            <div class="kategori">Rak / Kategori: {{ $buku->kategori->nama_kategori }}</div>
        @endif
    </div>
</body>
</html>
