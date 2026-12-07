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
    <title>Perpustakaan Setara Nusa | Registrasi Anggota</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/dist/img/logo-setara-nusa.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/fontawesome-free/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/icheck-bootstrap/icheck-bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/dist/css/adminlte.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/dist/css/elibrary-theme.css') }}?v={{ filemtime(public_path('assets/dist/css/elibrary-theme.css')) }}">
</head>

<body class="auth-illustrated-page">
    <button type="button" class="btn btn-light theme-toggle auth-theme-toggle" data-theme-toggle
        aria-label="Aktifkan tema gelap" aria-pressed="false">
        <i class="fas fa-moon" aria-hidden="true"></i>
        <span data-theme-label>Gelap</span>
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

            <h1 class="auth-heading">Daftar sebagai anggota</h1>
            <p class="auth-subheading">Lengkapi data diri Anda untuk membuat akun anggota perpustakaan.</p>

            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('register') }}">
                @csrf

                <div class="form-group mb-3">
                    <div class="auth-input-wrap @error('nama') is-invalid @enderror">
                        <span class="fas fa-user auth-input-icon" aria-hidden="true"></span>
                        <input
                            type="text"
                            class="form-control @error('nama') is-invalid @enderror"
                            placeholder="Nama lengkap"
                            id="nama"
                            name="nama"
                            value="{{ old('nama') }}"
                            autocomplete="name"
                            required
                            autofocus
                        >
                    </div>
                    @error('nama')
                        <span class="invalid-feedback d-block" role="alert">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group mb-3">
                    <div class="auth-input-wrap @error('alamat') is-invalid @enderror">
                        <span class="fas fa-map-marker-alt auth-input-icon" aria-hidden="true"></span>
                        <textarea
                            class="form-control @error('alamat') is-invalid @enderror"
                            placeholder="Alamat"
                            id="alamat"
                            name="alamat"
                            rows="2"
                            autocomplete="street-address"
                            required
                        >{{ old('alamat') }}</textarea>
                    </div>
                    @error('alamat')
                        <span class="invalid-feedback d-block" role="alert">{{ $message }}</span>
                    @enderror
                </div>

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
                            placeholder="Password (minimal 8 karakter)"
                            id="password"
                            name="password"
                            autocomplete="new-password"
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

                <div class="form-group mb-3">
                    <div class="auth-input-wrap">
                        <span class="fas fa-lock auth-input-icon" aria-hidden="true"></span>
                        <input
                            type="password"
                            class="form-control"
                            placeholder="Konfirmasi password"
                            id="password_confirmation"
                            name="password_confirmation"
                            autocomplete="new-password"
                            required
                        >
                        <button type="button" class="auth-password-toggle" data-toggle-password="#password_confirmation"
                            aria-label="Tampilkan konfirmasi kata sandi">
                            <i class="fas fa-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-auth-primary">
                    Daftar
                </button>
            </form>

            <div class="auth-divider"><span>atau</span></div>

            <a href="{{ route('member.index') }}" class="btn-auth-outline">
                <i class="fas fa-book-open mr-2" aria-hidden="true"></i> Jelajahi Koleksi
            </a>

            <div class="auth-footer-links">
                Sudah punya akun? <a href="{{ route('login') }}">Masuk</a>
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
