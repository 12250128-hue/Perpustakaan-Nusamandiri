<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script>
        const savedTheme = localStorage.getItem('elib-theme');
        if (savedTheme === 'light' || savedTheme === 'dark') {
            document.documentElement.dataset.theme = savedTheme;
        }
    </script>
    <title>Perpustakaan Setara Nusa | Buku Tamu Pengunjung</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/dist/img/logo-setara-nusa.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/fontawesome-free/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/dist/css/adminlte.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/dist/css/elibrary-theme.css') }}?v={{ filemtime(public_path('assets/dist/css/elibrary-theme.css')) }}">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-6">
                <div class="card shadow-sm card-outline card-success">
                    <div class="card-header text-center">
                        <img src="{{ asset('assets/dist/img/logo-setara-nusa.png') }}" alt="Logo Perpustakaan Setara Nusa"
                            style="width: 48px; height: 48px;" class="mb-2">
                        <h4 class="font-weight-bold mb-0">Buku Tamu Pengunjung Luar</h4>
                        <small class="text-muted">Perpustakaan Setara Nusa</small>
                    </div>
                    <form method="POST" action="{{ route('tamu.store') }}">
                        @csrf
                        <div class="card-body">
                            @if ($errors->any())
                                <div class="alert alert-danger">
                                    <ul class="mb-0">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <div class="form-group">
                                <label for="nama_tamu">Nama Lengkap <span class="text-danger">*</span></label>
                                <input type="text" id="nama_tamu" name="nama_tamu" class="form-control"
                                    value="{{ old('nama_tamu') }}" placeholder="Masukkan nama lengkap Anda" required autofocus>
                            </div>

                            <div class="form-group">
                                <label for="institusi">Asal Instansi / Sekolah / Wilayah</label>
                                <input type="text" id="institusi" name="institusi" class="form-control"
                                    value="{{ old('institusi') }}" placeholder="Contoh: Luar Wilayah Setara Nusa / Universitas">
                            </div>

                            <div class="form-group mb-0">
                                <label for="keperluan">Keperluan Kunjungan <span class="text-danger">*</span></label>
                                <select id="keperluan" name="keperluan" class="form-control" required>
                                    <option value="Membaca & Meminjam Buku">Membaca &amp; Meminjam Buku</option>
                                    <option value="Tugas Akhir / Skripsi / Penelitian">Tugas Akhir / Skripsi / Penelitian</option>
                                    <option value="Belajar Mandiri / Diskusi">Belajar Mandiri / Diskusi</option>
                                    <option value="Kunjungan & Studi Banding">Kunjungan &amp; Studi Banding</option>
                                    <option value="Lainnya">Lainnya</option>
                                </select>
                            </div>
                        </div>
                        <div class="card-footer d-flex justify-content-between align-items-center">
                            <a href="{{ route('login') }}" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left mr-1"></i> Login Member
                            </a>
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-qrcode mr-1"></i> Dapatkan QR Pass Tamu
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <script src="{{ asset('assets/dist/js/elibrary-theme.js') }}"></script>
</body>
</html>
