<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>QR Pass Tamu — {{ $visit->kode_tamu }}</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/dist/img/logo-setara-nusa.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/fontawesome-free/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/dist/css/adminlte.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/dist/css/elibrary-theme.css') }}?v={{ filemtime(public_path('assets/dist/css/elibrary-theme.css')) }}">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card shadow-sm card-outline card-success text-center">
                    <div class="card-header">
                        <h4 class="font-weight-bold mb-0"><i class="fas fa-id-badge mr-1 text-success"></i> QR Pass Tamu Perpustakaan</h4>
                    </div>
                    <div class="card-body">
                        @if (session('success'))
                            <div class="alert alert-success small">{{ session('success') }}</div>
                        @endif

                        <div class="d-inline-block p-3 bg-white border rounded mb-3">
                            <img src="data:image/png;base64,{{ $qrBase64 }}" alt="QR Pass {{ $visit->kode_tamu }}" style="width: 180px; height: 180px;">
                        </div>

                        <h5 class="font-weight-bold mb-1">{{ $visit->nama_tamu }}</h5>
                        <div class="text-muted small mb-2">{{ $visit->institusi ?: 'Umum' }} &bull; {{ $visit->keperluan }}</div>

                        <div class="mb-3">
                            <span class="badge badge-dark px-2 py-1">{{ $visit->kode_tamu }}</span>
                            @if ($visit->status_verifikasi === 'terverifikasi')
                                <span class="badge badge-success px-2 py-1">Terverifikasi ({{ $visit->verified_at?->format('H:i') }} WIB)</span>
                            @elseif ($visit->status_verifikasi === 'selesai')
                                <span class="badge badge-secondary px-2 py-1">Selesai / Check-out ({{ $visit->checkout_at?->format('H:i') }} WIB)</span>
                            @else
                                <span class="badge badge-warning px-2 py-1">Menunggu Verifikasi Petugas</span>
                            @endif
                        </div>

                        <p class="small text-muted mb-0">
                            Tunjukkan QR Code ini ke petugas meja layanan untuk verifikasi kunjungan. Jika ingin meminjam buku lebih dari 2 hari (luar wilayah), siapkan KTP atau Kartu Pelajar.
                        </p>
                    </div>
                    <div class="card-footer d-flex justify-content-between">
                        <a href="{{ route('tamu.create') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-plus mr-1"></i> Tamu Baru
                        </a>
                        <button type="button" onclick="window.print()" class="btn btn-success btn-sm">
                            <i class="fas fa-print mr-1"></i> Cetak / Simpan
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
