<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kartu Anggota — {{ $user->nama }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        @page {
            size: 243pt 153pt;
            margin: 0;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 8px;
            width: 243pt;
            height: 153pt;
            background: #ffffff;
            margin: 0;
            padding: 4pt;
        }
        .card-container {
            width: 100%;
            height: 100%;
            border: 1.5px solid #28a745;
            border-radius: 5pt;
            overflow: hidden;
            border-collapse: collapse;
        }
        .left-col {
            width: 65pt;
            background: #155724;
            color: #ffffff;
            text-align: center;
            vertical-align: middle;
            padding: 5pt 3pt;
        }
        .avatar-img {
            width: 36pt;
            height: 36pt;
            border-radius: 18pt;
            border: 1.5px solid #ffffff;
            margin: 0 auto 3pt auto;
            display: block;
        }
        .lib-logo {
            width: 20pt;
            height: 20pt;
            display: block;
            margin: 0 auto 2pt auto;
        }
        .lib-brand {
            font-size: 5.5pt;
            font-weight: bold;
            line-height: 1.2;
            color: #ffffff;
            text-transform: uppercase;
            letter-spacing: 0.2pt;
        }
        .badge-status {
            display: inline-block;
            background: #28a745;
            color: #fff;
            font-size: 5.5pt;
            font-weight: bold;
            padding: 1pt 4pt;
            border-radius: 3pt;
            margin-top: 3pt;
        }
        .right-col {
            vertical-align: top;
            padding: 5pt 6pt 4pt 7pt;
            background: #ffffff;
        }
        .card-header {
            font-size: 7.5pt;
            font-weight: bold;
            color: #155724;
            border-bottom: 1px solid #28a745;
            padding-bottom: 2pt;
            margin-bottom: 4pt;
            text-transform: uppercase;
            letter-spacing: 0.3pt;
        }
        .user-info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 3pt;
        }
        .user-info-table td {
            font-size: 7pt;
            padding: 1pt 0;
            vertical-align: top;
        }
        .info-label {
            width: 42pt;
            color: #666;
        }
        .info-val {
            font-weight: bold;
            color: #111;
        }
        .codes-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 3pt;
            border-top: 1px dashed #ddd;
            padding-top: 3pt;
        }
        .codes-table td {
            vertical-align: middle;
            text-align: center;
        }
        .barcode-1d-img {
            max-width: 95pt;
            height: 22pt;
            display: block;
            margin: 0 auto;
        }
        .barcode-num {
            font-family: 'Courier New', monospace;
            font-size: 6.5pt;
            font-weight: bold;
            letter-spacing: 1pt;
            color: #222;
            margin-top: 1pt;
        }
        .qr-img {
            width: 28pt;
            height: 28pt;
            display: block;
            margin: 0 auto;
        }
        .joined-date {
            font-size: 5.5pt;
            color: #888;
            margin-top: 1pt;
        }
    </style>
</head>
<body>
    <table class="card-container">
        <tr>
            <td class="left-col">
                @if ($user->image && file_exists(storage_path('app/public/' . $user->image)))
                    <img class="avatar-img" src="{{ storage_path('app/public/' . $user->image) }}" alt="Foto">
                @elseif (file_exists(storage_path('app/public/profil-pic/default.jpg')))
                    <img class="avatar-img" src="{{ storage_path('app/public/profil-pic/default.jpg') }}" alt="Foto">
                @else
                    <img class="avatar-img" src="{{ public_path('assets/dist/img/default-avatar.png') }}" alt="Foto">
                @endif
                <img class="lib-logo" src="{{ public_path('assets/dist/img/logo-setara-nusa.png') }}" alt="Logo">
                <div class="lib-brand">Perpustakaan<br><span style="white-space: nowrap;">Setara Nusa</span></div>
                <div class="badge-status">ANGGOTA</div>
            </td>
            <td class="right-col">
                <div class="card-header">Kartu Anggota Perpustakaan</div>
                <table class="user-info-table">
                    <tr>
                        <td class="info-label">ID Anggota</td>
                        <td class="info-val">: {{ $memberCode }}</td>
                    </tr>
                    <tr>
                        <td class="info-label">Nama</td>
                        <td class="info-val">: {{ \Illuminate\Support\Str::limit($user->nama, 22) }}</td>
                    </tr>
                    <tr>
                        <td class="info-label">Email</td>
                        <td class="info-val" style="font-size: 6.5pt;">: {{ \Illuminate\Support\Str::limit($user->email, 24) }}</td>
                    </tr>
                </table>

                <table class="codes-table">
                    <tr>
                        <td style="width: 72%; text-align: center; padding-right: 3pt;">
                            {{-- 1. Barcode 1D Garis Linear Code 128 --}}
                            <img class="barcode-1d-img" src="data:image/png;base64,{{ $barcode1dBase64 }}" alt="Barcode Anggota">
                            <div class="barcode-num">{{ $memberCode }}</div>
                        </td>
                        <td style="width: 28%; text-align: center; border-left: 1px dotted #ccc; padding-left: 3pt;">
                            {{-- 2. QR Code 2D --}}
                            <img class="qr-img" src="data:image/png;base64,{{ $qrBase64 }}" alt="QR Code">
                            <div class="joined-date">{{ $user->created_at ? $user->created_at->format('d/m/Y') : date('d/m/Y') }}</div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
