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
    <title>Perpustakaan Setara Nusa | Login</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/dist/img/logo-setara-nusa.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/fontawesome-free/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/icheck-bootstrap/icheck-bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/dist/css/adminlte.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/dist/css/elibrary-theme.css') }}?v={{ filemtime(public_path('assets/dist/css/elibrary-theme.css')) }}">
</head>

<body class="auth-illustrated-page">
    <button type="button" class="btn btn-light theme-toggle auth-theme-toggle" data-theme-toggle
        aria-label="Aktifkan tema gelap" aria-pressed="false" title="Aktifkan tema gelap">
        <i class="fas fa-moon" aria-hidden="true"></i>
    </button>

    <div class="auth-split-shell">
        <div class="auth-card-panel">
            <div class="auth-brand-header">
                <img src="{{ asset('assets/dist/img/logo-setara-nusa.png') }}" alt="Logo Perpustakaan Setara Nusa"
                    class="auth-brand-logo">
                <div class="auth-brand-text">
                    <span class="auth-brand-top">Perpustakaan</span>
                    <strong class="auth-brand-name">Setara Nusa</strong>
                </div>
            </div>

            <h1 class="auth-heading">Masuk ke Akun Anda</h1>
            <p class="auth-subheading">Gunakan email dan kata sandi untuk mengakses perpustakaan.</p>

            @if (session('success'))
                <div class="alert alert-success" role="alert">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="form-group mb-3">
                    <div class="auth-input-wrap @error('email') is-invalid @enderror">
                        <span class="fas fa-envelope auth-input-icon" aria-hidden="true"></span>
                        <input
                            type="email"
                            class="form-control @error('email') is-invalid @enderror"
                            placeholder="Email"
                            id="email"
                            name="email"
                            value="{{ old('email') }}"
                            autocomplete="email"
                            required
                            autofocus
                        >
                    </div>
                    @error('email')
                        <span class="invalid-feedback d-block" role="alert">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group mb-3">
                    <div class="auth-input-wrap @error('password') is-invalid @enderror">
                        <span class="fas fa-lock auth-input-icon" aria-hidden="true"></span>
                        <input
                            type="password"
                            class="form-control @error('password') is-invalid @enderror"
                            placeholder="Kata Sandi"
                            id="password"
                            name="password"
                            autocomplete="current-password"
                            required
                        >
                        <button type="button" class="auth-password-toggle" data-toggle-password="#password"
                            aria-label="Tampilkan kata sandi">
                            <i class="fas fa-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                    @error('password')
                        <span class="invalid-feedback d-block" role="alert">{{ $message }}</span>
                    @enderror
                </div>

                <button type="submit" class="btn btn-auth-primary">
                    Masuk
                </button>
            </form>

            <div class="auth-divider"><span>atau</span></div>

            <a href="{{ route('member.index') }}" class="btn-auth-outline">
                <i class="fas fa-book-open mr-2" aria-hidden="true"></i> Jelajahi Koleksi
            </a>

            <div class="auth-footer-links">
                Belum punya akun? <a href="{{ route('register') }}">Daftar di sini</a>
                <div class="mt-2">
                    Pengunjung luar? <a href="{{ route('tamu.create') }}">Isi Buku Tamu &amp; Ambil QR Pass</a>
                </div>
            </div>
        </div>
    </div>

    <script src="{{ asset('assets/dist/js/elibrary-theme.js') }}"></script>
    <script>
        document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const input = document.querySelector(btn.getAttribute('data-toggle-password'));
                const icon = btn.querySelector('i');
                if (!input) {
                    return;
                }
                const isPassword = input.type === 'password';
                input.type = isPassword ? 'text' : 'password';
                if (icon) {
                    icon.className = isPassword ? 'fas fa-eye-slash' : 'fas fa-eye';
                }
                btn.setAttribute('aria-label', isPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            });
        });
    </script>
</body>

</html>
