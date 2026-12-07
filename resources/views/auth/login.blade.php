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

<body class="hold-transition login-page">
    <button type="button" class="btn btn-light theme-toggle auth-theme-toggle" data-theme-toggle
        aria-label="Aktifkan tema gelap" aria-pressed="false">
        <i class="fas fa-moon" aria-hidden="true"></i>
        <span data-theme-label>Gelap</span>
    </button>
    <div class="login-box">
        <div class="login-logo">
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
            <div class="card-body login-card-body">
                <p class="login-box-msg text-bold">Masuk ke akun Anda</p>

                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}">
                    @csrf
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
                            autofocus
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
                            placeholder="Password"
                            id="password"
                            name="password"
                            autocomplete="current-password"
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

                    <div class="row">
                        <div class="col-12 pb-2">
                            <button type="submit" class="btn btn-primary btn-block">
                                <i class="fas fa-sign-in-alt"></i> Masuk
                            </button>
                        </div>
                    </div>
                </form>

                <a href="{{ route('register') }}" class="d-block text-center mt-3">Belum punya akun? Daftar di sini</a>
                <a href="{{ route('member.index') }}" class="d-block text-center">Lihat Katalog Buku</a>
            </div>
        </div>
    </div>
    <script src="{{ asset('assets/dist/js/elibrary-theme.js') }}"></script>
</body>

</html>
