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

<body class="hold-transition register-page">
    <button type="button" class="btn btn-light theme-toggle auth-theme-toggle" data-theme-toggle
        aria-label="Aktifkan tema gelap" aria-pressed="false">
        <i class="fas fa-moon" aria-hidden="true"></i>
        <span data-theme-label>Gelap</span>
    </button>
    <div class="register-box">
        <div class="register-logo">
            <div class="d-inline-flex align-items-center text-left">
                <img src="{{ asset('assets/dist/img/logo-setara-nusa.png') }}" alt="Logo Perpustakaan Setara Nusa"
                    class="mr-3" style="width: 72px; height: 72px;">
                <span style="line-height: 1.15;">
                    <span class="d-block" style="font-size: 1.35rem; font-weight: 400;">Perpustakaan</span>
                    <strong class="d-block" style="font-size: 1.75rem; font-weight: 700; white-space: nowrap;">Setara Nusa</strong>
                </span>
            </div>
        </div>

        <div class="card">
            <div class="card-body register-card-body">
                <p class="register-box-msg text-bold">Daftar sebagai anggota</p>

                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('register') }}">
                    @csrf

                    <div class="input-group mb-3">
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
                        <div class="input-group-append">
                            <div class="input-group-text">
                                <span class="fas fa-user"></span>
                            </div>
                        </div>
                        @error('nama')
                            <span class="invalid-feedback" role="alert">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="input-group mb-3">
                        <textarea
                            class="form-control @error('alamat') is-invalid @enderror"
                            placeholder="Alamat"
                            id="alamat"
                            name="alamat"
                            rows="3"
                            autocomplete="street-address"
                            required
                        >{{ old('alamat') }}</textarea>
                        @error('alamat')
                            <span class="invalid-feedback" role="alert">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="input-group mb-3">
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
                        <div class="input-group-append">
                            <div class="input-group-text">
                                <span class="fas fa-envelope"></span>
                            </div>
                        </div>
                        @error('email')
                            <span class="invalid-feedback" role="alert">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="input-group mb-3">
                        <input
                            type="password"
                            class="form-control @error('password') is-invalid @enderror"
                            placeholder="Password (minimal 8 karakter)"
                            id="password"
                            name="password"
                            autocomplete="new-password"
                            required
                        >
                        <div class="input-group-append">
                            <div class="input-group-text">
                                <span class="fas fa-lock"></span>
                            </div>
                        </div>
                        @error('password')
                            <span class="invalid-feedback" role="alert">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="input-group mb-3">
                        <input
                            type="password"
                            class="form-control"
                            placeholder="Konfirmasi password"
                            id="password_confirmation"
                            name="password_confirmation"
                            autocomplete="new-password"
                            required
                        >
                        <div class="input-group-append">
                            <div class="input-group-text">
                                <span class="fas fa-lock"></span>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-user-plus"></i> Daftar
                    </button>
                </form>

                <a href="{{ route('login') }}" class="d-block text-center mt-3">Sudah punya akun? Masuk</a>
                <a href="{{ route('member.index') }}" class="d-block text-center">Kembali ke katalog</a>
            </div>
        </div>
    </div>
    <script src="{{ asset('assets/dist/js/elibrary-theme.js') }}"></script>
</body>

</html>
