<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9.5px; color: #222; padding: 12px; }
        .header { text-align: center; margin-bottom: 14px; border-bottom: 2px solid #28a745; padding-bottom: 8px; }
        .header h1 { font-size: 15px; color: #155724; margin-bottom: 2px; }
        .header p { font-size: 9.5px; color: #555; }
        .meta { margin-bottom: 10px; font-size: 9px; color: #444; text-align: right; }
        .meta-left { float: left; }
        .clearfix { clear: both; }
        .section-title { font-size: 11px; font-weight: bold; color: #155724; margin: 12px 0 6px; border-left: 3px solid #28a745; padding-left: 6px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        thead th { background-color: #28a745; color: #fff; padding: 5px 5px; text-align: left; border: 1px solid #218838; }
        tbody tr:nth-child(even) { background-color: #f8f9fa; }
        tbody td { padding: 4px 5px; border: 1px solid #dee2e6; vertical-align: top; }
        .summary { margin-top: 8px; border-top: 1px solid #ccc; padding-top: 6px; text-align: right; font-weight: bold; font-size: 10px; }
        .footer { margin-top: 16px; font-size: 8.5px; color: #777; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <img src="{{ public_path('assets/dist/img/logo-setara-nusa.png') }}" alt="Logo Perpustakaan Setara Nusa"
            style="width: 40px; height: 40px; display: block; margin: 0 auto 5px;">
        <h1>{{ mb_strtoupper($title) }}</h1>
        <p>Perpustakaan Setara Nusa &mdash; Universitas Nusa Mandiri</p>
    </div>

    <div class="meta">
        <span class="meta-left"><strong>Keterangan:</strong> {{ $subtitle ?? '-' }}</span>
        <span><strong>Dicetak:</strong> {{ now()->format('d/m/Y H:i') }} WIB</span>
        <div class="clearfix"></div>
    </div>

    @foreach ($sections as $section)
        @if (count($sections) > 1 || !empty($section['title']))
            <div class="section-title">{{ $section['title'] }}</div>
        @endif
        <table>
            <thead>
                <tr>
                    @foreach ($section['headings'] as $heading)
                        <th>{{ $heading }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($section['rows'] as $row)
                    <tr>
                        @foreach ($row as $cell)
                            <td>{{ $cell ?? '-' }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($section['headings']) }}" style="text-align: center; color: #888; padding: 8px;">
                            Tidak ada data untuk ditampilkan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @endforeach

    @if (!empty($summaryText))
        <div class="summary">{{ $summaryText }}</div>
    @endif

    <div class="footer">
        Dokumen ini digenerate secara otomatis oleh sistem Perpustakaan Setara Nusa.
    </div>
</body>
</html>
