<!DOCTYPE html> 
<html lang="id" data-theme="light">
 
<head> 
    <meta charset="utf-8"> 
    <meta name="viewport" content="width=device-width, initial-scale=1"> 
    <meta http-equiv="x-ua-compatible" content="ie=edge"> 
    <script>
        const savedTheme = localStorage.getItem('elib-theme');
        if (savedTheme === 'light' || savedTheme === 'dark') {
            document.documentElement.dataset.theme = savedTheme;
        }
    </script>
 
    <title>Perpustakaan Setara Nusa | @yield('title')</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/dist/img/logo-setara-nusa.png') }}">
 
    <!-- Theme style --> 
    <link rel="stylesheet" href="{{ asset('assets/dist/css/adminlte.min.css') }}"> 
    <link rel="stylesheet" href="{{ asset('assets/dist/css/elibrary-theme.css') }}?v={{ filemtime(public_path('assets/dist/css/elibrary-theme.css')) }}">
    <!-- Font Awesome --> 
    <link rel="stylesheet" href="{{ asset('assets/plugins/fontawesome-free/css/all.min.css') }}">
    <!-- Google Font: Source Sans Pro --> 
    <link 
href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700" 
rel="stylesheet"> 
    <!-- Toastr --> 
    <link rel="stylesheet" href="{{ asset('assets/plugins/toastr/toastr.min.css') 
}}"> 
    <!-- DataTables --> 
    <link rel="stylesheet" href="{{ asset('assets/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/datatables-responsive/css/responsive.bootstrap4.min.css') }}">
    <style> 
        .catalog-book-cover {
            width: auto;
            max-width: 100%;
            height: 200px;
            object-fit: contain;
        }

        .detail-book-cover {
            width: 100%;
            max-width: 160px;
            height: 220px;
            object-fit: contain;
        }

        .catalog-chat-launcher {
            position: fixed;
            right: 24px;
            bottom: 24px;
            z-index: 1040;
            border-radius: 2rem;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.25);
        }

        .catalog-chat-widget {
            position: fixed;
            right: 24px;
            bottom: 24px;
            z-index: 1040;
        }

        .catalog-chat-widget > .catalog-chat-launcher {
            position: relative;
            right: auto;
            bottom: auto;
        }

        .catalog-chat-panel {
            position: absolute;
            right: calc(100% + 12px);
            bottom: 0;
            display: flex;
            flex-direction: column;
            width: min(400px, calc(100vw - 120px));
            height: min(520px, calc(100vh - 40px));
            overflow: hidden;
            color: var(--elib-text);
            background: var(--elib-surface);
            border: 1px solid var(--elib-border);
            border-radius: 0.5rem;
            box-shadow: var(--elib-shadow);
        }

        .catalog-chat-header {
            display: flex;
            flex: 0 0 auto;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1rem;
            padding: 0.85rem 1rem;
            background: var(--elib-surface-soft);
            border-bottom: 1px solid var(--elib-border);
            cursor: move;
            touch-action: none;
        }

        .catalog-chat-header .modal-title {
            margin-bottom: 0.2rem;
        }

        .catalog-chat-header small {
            color: var(--elib-muted);
        }

        .catalog-chat-close {
            flex: 0 0 auto;
            color: var(--elib-muted);
            text-shadow: none;
        }

        .catalog-chat-messages {
            display: flex;
            flex: 1 1 auto;
            flex-direction: column;
            gap: 0.75rem;
            min-height: 0;
            overflow-y: auto;
            padding: 1rem;
            background: var(--elib-surface-soft);
        }

        .catalog-chat-compose {
            flex: 0 0 auto;
            padding: 1rem;
            background: var(--elib-surface);
        }

        .catalog-chat-compose .form-group {
            margin-bottom: 0.75rem;
        }

        @media (max-width: 575.98px) {
            .catalog-chat-widget {
                right: 16px;
                bottom: 16px;
            }

            .catalog-chat-widget > .catalog-chat-launcher {
                right: auto;
                bottom: auto;
            }

            .catalog-chat-panel {
                position: fixed;
                right: 16px;
                bottom: calc(16px + 38px + 12px);
                width: min(400px, calc(100vw - 32px));
                height: min(520px, calc(100vh - 82px));
            }
        }

        .catalog-chat-message {
            max-width: 85%;
            padding: 0.65rem 0.85rem;
            border-radius: 0.75rem;
            overflow-wrap: anywhere;
        }

        .catalog-chat-message-member {
            align-self: flex-end;
            color: #fff;
            background: #007bff;
        }

        .catalog-chat-message-admin {
            align-self: flex-start;
            background: #fff;
            border: 1px solid #dee2e6;
        }
 
        .img-pinjam { 
            height: 100px;
            object-fit: cover; 
        } 
 
        .profil-img { 
            height: 40px; 
            width: 40px; 
            object-fit: cover; 
        } 
 
        html, 
        body { 
            height: 100%; 
            margin: 0; 
        } 
 
        body { 
            display: flex; 
            flex-direction: column; 
        } 
 
        .content { 
            flex: 1; 
        } 
 
        .footer { 
            background-color: #343a40; 
            color: white; 
        } 
    </style> 
</head> 
 
<body class="@yield('body_class')"> 
    <div class="content"> 
        {{-- Navbar Start --}} 
        @include('Member.Layout.navbar')
        {{-- Navbar End --}} 
 
        <header class="container pt-4"> 
            <h1>@yield('title')</h1> 
        </header> 
 
        {{-- Content Start --}} 
        @yield('content') 
        {{-- Content End --}} 
    </div> 
 
    {{-- Footer Start --}} 
    @include('Member.Layout.footer')
    {{-- Footer End --}} 
 
    <!-- jQuery --> 
 <script src="{{ asset('assets/plugins/jquery/jquery.min.js') }}"></script> 
    <!-- Bootstrap 4 --> 
    <script src="{{ asset('assets/plugins/bootstrap/js/bootstrap.bundle.min.js') 
}}"></script> 
    <!-- AdminLTE App --> 
    {{-- <script src="{{ asset('assets/dist/js/adminlte.min.js') }}"></script> --}} 
    <!-- Toastr --> 
    <script src="{{ asset('assets/plugins/toastr/toastr.min.js') }}"></script> 
    <!-- bs-custom-file-input --> 
    <script src="{{ asset('assets/plugins/bs-custom-file-input/bs-custom-file-input.min.js') }}"></script>
    <!-- DataTables --> 
    <script src="{{ asset('assets/plugins/datatables/jquery.dataTables.min.js') 
}}"></script> 
    <script src="{{ asset('assets/plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/datatables-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/datatables-responsive/js/responsive.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/dist/js/elibrary-theme.js') }}"></script>
 
    @stack('scripts') 
 
    <script> 
        const APP_URL = {!! json_encode(url('/')) !!} 
        toastr.options = { 
            "closeButton": true, 
            "debug": false, 
            "newestOnTop": true, 
            "progressBar": true, 
            "positionClass": "toast-top-right", 
            "preventDuplicates": false, 
            "onclick": null, 
            "showDuration": "300", 
            "hideDuration": "1000", 
            "timeOut": "5000", // Default 5 seconds 
            "extendedTimeOut": "1000", 
            "showEasing": "swing", 
            "hideEasing": "linear", 
            "showMethod": "fadeIn", 
            "hideMethod": "fadeOut" 
        } 
 
        @if (Session::has('error')) 
            toastr.error("{{ Session::get('error') }}"); 
        @endif 
 
        @if (Session::has('success')) 
            toastr.success("{{ Session::get('success') }}"); 
        @endif

         @if (Session::has('info')) 
            toastr.info("{{ Session::get('info') }}"); 
        @endif 
    </script> 
</body> 
 
</html>