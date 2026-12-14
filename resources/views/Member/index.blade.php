@extends('Member.Layout.main')

@section('title', 'Katalog Buku')
@section('body_class', 'catalog-illustrated-page')
@section('content')
    <main class="container pt-4">
        <form method="GET" action="{{ route('member.index') }}" class="catalog-search-panel mb-4">
            <div class="form-row align-items-end">
                <div class="col-lg-4 col-md-6 form-group">
                    <label for="catalogSearch">Cari buku</label>
                    <div class="input-group">
                        <div class="input-group-prepend">
                            <span class="input-group-text" aria-hidden="true"><i class="fas fa-search"></i></span>
                        </div>
                        <input id="catalogSearch" type="search" name="q" value="{{ request('q') }}"
                            class="form-control" maxlength="100"
                            placeholder="Judul, penulis, penerbit, ISBN...">
                    </div>
                </div>
                <div class="col-lg-3 col-md-3 form-group">
                    <label for="catalogCategory">Kategori</label>
                    <select id="catalogCategory" name="kategori" class="form-control">
                        <option value="">Semua kategori</option>
                        @foreach ($kategoris as $kategori)
                            <option value="{{ $kategori->id }}"
                                {{ (string) request('kategori') === (string) $kategori->id ? 'selected' : '' }}>
                                {{ $kategori->nama_kategori }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-3 form-group">
                    <label for="catalogTahun">Tahun Terbit</label>
                    <select id="catalogTahun" name="tahun" class="form-control">
                        <option value="">Semua tahun</option>
                        @foreach ($tahunList as $th)
                            <option value="{{ $th }}" {{ (string) request('tahun') === (string) $th ? 'selected' : '' }}>
                                {{ $th }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-3 form-group">
                    <label for="catalogStok">Ketersediaan</label>
                    <select id="catalogStok" name="status_stok" class="form-control">
                        <option value="semua" {{ request('status_stok') === 'semua' ? 'selected' : '' }}>Semua</option>
                        <option value="tersedia" {{ request('status_stok') === 'tersedia' ? 'selected' : '' }}>Hanya Tersedia</option>
                    </select>
                </div>
                <div class="col-lg-1 col-md-3 form-group d-flex">
                    <button type="submit" class="btn btn-primary flex-grow-1" title="Cari & Filter">
                        <i class="fas fa-filter" aria-hidden="true"></i>
                    </button>
                    @if (request()->filled('q') || request()->filled('kategori') || request()->filled('tahun') || request('status_stok') === 'tersedia')
                        <a href="{{ route('member.index') }}" class="btn btn-outline-secondary ml-1"
                            aria-label="Hapus pencarian dan filter" title="Reset filter">
                            <i class="fas fa-times" aria-hidden="true"></i>
                        </a>
                    @endif
                </div>
            </div>
            @if (request()->filled('q') || request()->filled('kategori') || request()->filled('tahun') || request('status_stok') === 'tersedia')
                <p class="text-muted mb-0" role="status">
                    Menampilkan {{ $buku->total() }} hasil pencarian & filter.
                </p>
            @endif
        </form>

        <div class="row">
            @forelse ($buku as $item)
                <div class="col-lg-3 col-md-4 col-sm-6 d-flex align-items-stretch">
                    <div class="card w-100">
                        <div class="ribbon-wrapper ribbon-lg">
                            <div class="ribbon {{ $item->availableStock() > 0 ? 'bg-success' : 'bg-danger' }}">
                                {{ $item->availableStock() > 0 ? 'Stok: ' . $item->availableStock() : 'Tidak Tersedia' }}
                            </div>
                        </div>

                        <div class="card-header catalog-book-header d-flex justify-content-center">
                            <img
                                src="{{ asset('storage/' . $item->image) }}"
                                class="catalog-book-cover"
                                alt="Sampul {{ $item->judul_buku }}"
                            >
                        </div>

                        <div class="card-body text-center pb-1">
                            @auth
                                @if (Auth::user()->role_id === 2)
                                    @php($inWishlist = in_array($item->id, $userWishlistIds ?? []))
                                    <form method="POST" action="{{ route('member.wishlist.toggle', $item) }}" class="d-inline float-right">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-link p-0 text-danger" title="{{ $inWishlist ? 'Hapus dari Wishlist' : 'Tambah ke Wishlist' }}">
                                            <i class="{{ $inWishlist ? 'fas' : 'far' }} fa-heart fa-lg"></i>
                                        </button>
                                    </form>
                                @endif
                            @endauth

                            <p class="card-text text-bold mb-1">{{ $item->judul_buku }}</p>
                            <h6>
                                <span class="badge badge-pill badge-info">
                                    {{ $item->kategori?->nama_kategori ?? 'Belum dikategorikan' }}
                                </span>
                            </h6>
                            <div class="text-warning small mb-1">
                                <i class="fas fa-star"></i> {{ $item->averageRating() }}
                                <span class="text-muted">({{ $item->totalReviews() }})</span>
                            </div>
                            <p class="card-text text-primary mb-0">{{ $item->pengarang }}</p>
                            <p class="card-text text-danger mb-0">{{ $item->penerbit }}</p>
                            <p class="card-text text-success mb-0">{{ $item->tahun_terbit }}</p>
                        </div>

                        <div class="card-footer">
                            <a href="{{ route('member.detailBuku', $item) }}" class="btn btn-sm btn-primary">
                                Detail
                            </a>

                            @if ($item->availableStock() > 0)
                                <form method="POST" action="{{ route('member.keranjang.store', $item) }}" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="jumlah" value="1">
                                    <button type="submit" class="btn btn-sm btn-success">
                                        <i class="fas fa-cart-plus"></i> Tambah ke keranjang
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="alert alert-info mb-0">
                        @if (request()->filled('q') || request()->filled('kategori'))
                            Tidak ada buku yang sesuai dengan pencarian atau filter Anda.
                        @else
                            Belum ada buku yang tersedia di katalog.
                        @endif
                    </div>
                </div>
            @endforelse
        </div>

        <div class="d-flex justify-content-center mt-2 mb-4">
            {{ $buku->links() }}
        </div>
    </main>

    @auth
        @if (Auth::user()->role_id === 2)
            @php($unreadChatCount = Auth::user()->totalUnreadChatMessages())
            <div class="catalog-chat-widget">
                <button type="button" class="btn btn-primary catalog-chat-launcher"
                    aria-controls="chatModal" aria-expanded="false">
                    <i class="fas fa-comments" aria-hidden="true"></i> Chat Admin
                    <span id="member-chat-unread-badge"
                        class="badge badge-danger {{ $unreadChatCount > 0 ? '' : 'd-none' }}">
                        {{ $unreadChatCount }}
                    </span>
                </button>

                <div class="catalog-chat-panel d-none" id="chatModal" role="dialog"
                    aria-labelledby="chatModalLabel" aria-hidden="true">
                    <div class="catalog-chat-header" id="chatPanelDragHandle">
                        <div>
                            <h5 class="modal-title" id="chatModalLabel">Chat Admin</h5>
                            <small class="text-muted">Konfirmasi peminjaman atau tanyakan informasi buku.</small>
                        </div>
                        <button type="button" class="close catalog-chat-close" aria-label="Tutup chat">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="catalog-chat-messages" aria-live="polite">
                        @forelse ($chatMessages as $chatMessage)
                            @php($isMemberMessage = $chatMessage->sender_id === Auth::id())
                            <div
                                class="catalog-chat-message {{ $isMemberMessage ? 'catalog-chat-message-member' : 'catalog-chat-message-admin' }}">
                                <strong>{{ $isMemberMessage ? 'Anda' : 'Admin' }}</strong>
                                <p class="mb-1">{{ $chatMessage->message }}</p>
                                <small>{{ $chatMessage->created_at->format('d/m/Y H:i') }}</small>
                            </div>
                        @empty
                            <p class="text-muted text-center my-auto">
                                Belum ada pesan. Silakan mulai bertanya atau konfirmasi di bawah.
                            </p>
                        @endforelse
                    </div>
                    <div class="catalog-chat-compose">
                        <form id="memberChatReadForm" action="{{ route('member.chat.read') }}" method="POST" class="d-none">
                            @csrf
                        </form>
                        <form method="POST" action="{{ route('member.chat.store') }}">
                            @csrf
                            <div class="form-group">
                                <label for="memberChatMessage">Pesan Anda</label>
                                <textarea id="memberChatMessage" name="message" rows="3" maxlength="2000"
                                    class="form-control @error('message', 'chat') is-invalid @enderror"
                                    placeholder="Tulis pertanyaan atau konfirmasi Anda..." required>{{ old('message') }}</textarea>
                                @error('message', 'chat')
                                    <span class="invalid-feedback" role="alert">{{ $message }}</span>
                                @enderror
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-paper-plane"></i> Kirim
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @else
            <a href="#loginModal" class="btn btn-primary catalog-chat-launcher" data-toggle="modal"
                data-target="#loginModal">
                <i class="fas fa-comments"></i> Login untuk Chat
            </a>
        @endif
    @else
        <a href="#loginModal" class="btn btn-primary catalog-chat-launcher" data-toggle="modal"
            data-target="#loginModal">
            <i class="fas fa-comments"></i> Login untuk Chat
        </a>
    @endauth

    <div class="modal fade" id="loginModal" tabindex="-1" role="dialog" aria-labelledby="loginModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form id="loginMemberForm" method="POST" action="{{ route('member.loginMember') }}">
                @csrf
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title" id="loginModalLabel">Login</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="loginEmail">Email</label>
                            <input type="email" class="form-control" id="loginEmail" name="email" autocomplete="email" required>
                            <span class="invalid-feedback" role="alert"></span>
                        </div>
                        <div class="form-group mb-0">
                            <label for="loginPassword">Password</label>
                            <input type="password" class="form-control" id="loginPassword" name="password" autocomplete="current-password" required>
                            <span class="invalid-feedback" role="alert"></span>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <p class="mb-0">
                            Belum punya akun?
                            <button type="button" class="btn btn-link p-0" onclick="daftarModal()">Daftar di sini</button>
                        </p>
                        <button type="submit" class="btn btn-primary">Login</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="daftarMemberModal" tabindex="-1" role="dialog" aria-labelledby="daftarMemberModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <form id="daftarMemberForm" method="POST" action="{{ route('registerMember') }}">
                @csrf
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title" id="daftarMemberModalLabel">Daftar Member</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="registerNama">Nama Lengkap</label>
                            <input type="text" class="form-control" id="registerNama" name="nama" maxlength="128" autocomplete="name" required>
                            <span class="invalid-feedback" role="alert"></span>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="registerAlamat">Alamat</label>
                                <input type="text" class="form-control" id="registerAlamat" name="alamat" autocomplete="street-address" required>
                                <span class="invalid-feedback" role="alert"></span>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="registerEmail">Email</label>
                                <input type="email" class="form-control" id="registerEmail" name="email" maxlength="128" autocomplete="email" required>
                                <span class="invalid-feedback" role="alert"></span>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="registerPassword">Password</label>
                                <input type="password" class="form-control" id="registerPassword" name="password" minlength="8" autocomplete="new-password" required>
                                <span class="invalid-feedback" role="alert"></span>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="registerPasswordConfirmation">Konfirmasi Password</label>
                                <input type="password" class="form-control" id="registerPasswordConfirmation" name="password_confirmation" minlength="8" autocomplete="new-password" required>
                                <span class="invalid-feedback" role="alert"></span>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <p class="mb-0">
                            Sudah punya akun?
                            <button type="button" class="btn btn-link p-0" onclick="loginModal()">Login di sini</button>
                        </p>
                        <button type="submit" class="btn btn-primary">Daftar</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        const memberChatPanel = $('#chatModal');
        const memberChatLauncher = $('.catalog-chat-widget .catalog-chat-launcher');

        function openMemberChat() {
            if (!memberChatPanel.length) {
                return;
            }

            memberChatPanel.removeClass('d-none').attr('aria-hidden', 'false');
            memberChatLauncher.attr('aria-expanded', 'true');

            const messages = memberChatPanel.find('.catalog-chat-messages');
            messages.scrollTop(messages[0].scrollHeight);
            $.post($('#memberChatReadForm').attr('action'), $('#memberChatReadForm').serialize())
                .done(function (response) {
                    updateMemberChatBadge(response.count);
                })
                .fail(function (xhr) {
                    console.error('Gagal memperbarui status pesan chat.', xhr);
                });
        }

        function closeMemberChat() {
            memberChatPanel.addClass('d-none').attr('aria-hidden', 'true');
            memberChatLauncher.attr('aria-expanded', 'false');
        }

        memberChatLauncher.on('click', function () {
            if (memberChatPanel.hasClass('d-none')) {
                openMemberChat();
                return;
            }

            closeMemberChat();
        });

        $('.catalog-chat-close').on('click', closeMemberChat);

        if (window.location.hash === '#loginModal') {
            $('#loginModal').modal('show');
        }

        if (window.location.hash === '#chatModal') {
            openMemberChat();
        }

        @if ($errors->hasBag('chat') && $errors->getBag('chat')->any())
            openMemberChat();
        @endif

        const chatDragHandle = document.getElementById('chatPanelDragHandle');
        const chatPanel = document.getElementById('chatModal');
        let chatDragStartX = 0;
        let chatDragStartY = 0;
        let chatPanelStartX = 0;
        let chatPanelStartY = 0;

        if (chatDragHandle && chatPanel) {
            chatDragHandle.addEventListener('pointerdown', function (event) {
                if (event.target.closest('.catalog-chat-close')) {
                    return;
                }

                const bounds = chatPanel.getBoundingClientRect();
                chatPanel.style.position = 'fixed';
                chatPanel.style.left = `${bounds.left}px`;
                chatPanel.style.top = `${bounds.top}px`;
                chatPanel.style.right = 'auto';
                chatPanel.style.bottom = 'auto';
                chatDragStartX = event.clientX;
                chatDragStartY = event.clientY;
                chatPanelStartX = bounds.left;
                chatPanelStartY = bounds.top;
                chatDragHandle.setPointerCapture(event.pointerId);
            });

            chatDragHandle.addEventListener('pointermove', function (event) {
                if (!chatDragHandle.hasPointerCapture(event.pointerId)) {
                    return;
                }

                const maxX = window.innerWidth - chatPanel.offsetWidth;
                const maxY = window.innerHeight - chatPanel.offsetHeight;
                const left = Math.min(Math.max(0, chatPanelStartX + event.clientX - chatDragStartX), maxX);
                const top = Math.min(Math.max(0, chatPanelStartY + event.clientY - chatDragStartY), maxY);
                chatPanel.style.left = `${left}px`;
                chatPanel.style.top = `${top}px`;
            });

            chatDragHandle.addEventListener('pointerup', function (event) {
                if (chatDragHandle.hasPointerCapture(event.pointerId)) {
                    chatDragHandle.releasePointerCapture(event.pointerId);
                }
            });
        }

        @auth
            @if (Auth::user()->role_id === 2)
                let memberUnreadChatCount = Number($('#member-chat-unread-badge').text()) || 0;

                function updateMemberChatBadge(count) {
                    const badge = $('#member-chat-unread-badge');
                    badge.text(count).toggleClass('d-none', count < 1);
                    memberUnreadChatCount = count;
                }

                function pollMemberChatNotifications() {
                    $.getJSON(@json(route('member.chat.unread')))
                        .done(function (response) {
                            if (response.count > memberUnreadChatCount) {
                                toastr.info('Anda menerima balasan chat baru dari admin.');
                            }

                            updateMemberChatBadge(response.count);
                        })
                        .fail(function (xhr) {
                            console.error('Gagal memeriksa notifikasi chat.', xhr);
                        });
                }

                setInterval(pollMemberChatNotifications, 15000);
            @endif
        @endauth

        function daftarModal() {
            $('#loginModal').one('hidden.bs.modal', function () {
                $('#daftarMemberModal').modal('show');
            }).modal('hide');
        }

        function loginModal() {
            $('#daftarMemberModal').one('hidden.bs.modal', function () {
                $('#loginModal').modal('show');
            }).modal('hide');
        }

        function clearFormErrors($form) {
            $form.find('.form-control').removeClass('is-invalid');
            $form.find('.invalid-feedback').text('');
        }

        function showFormErrors($form, errors) {
            clearFormErrors($form);

            $.each(errors, function (field, messages) {
                const $input = $form.find('[name="' + field + '"]');

                $input.addClass('is-invalid');
                $input.closest('.form-group').find('.invalid-feedback').text(messages[0]);
            });
        }

        $('#daftarMemberForm').on('submit', function (event) {
            event.preventDefault();

            const $form = $(this);
            const $submitButton = $form.find('[type="submit"]');
            clearFormErrors($form);
            $submitButton.prop('disabled', true);

            $.ajax({
                url: $form.attr('action'),
                method: 'POST',
                data: $form.serialize(),
                dataType: 'json',
                headers: { Accept: 'application/json' },
                success: function (response) {
                    if (response.success) {
                        $form[0].reset();
                        $('#daftarMemberModal').one('hidden.bs.modal', function () {
                            $('#loginModal').modal('show');
                        }).modal('hide');
                        toastr.success(response.success);
                    }
                },
                error: function (xhr) {
                    if (xhr.status === 422 && xhr.responseJSON?.errors) {
                        showFormErrors($form, xhr.responseJSON.errors);
                        return;
                    }

                    toastr.error('Registrasi gagal. Silakan coba lagi.');
                },
                complete: function () {
                    $submitButton.prop('disabled', false);
                }
            });
        });

        $('#loginMemberForm').on('submit', function (event) {
            event.preventDefault();

            const $form = $(this);
            const $submitButton = $form.find('[type="submit"]');
            clearFormErrors($form);
            $submitButton.prop('disabled', true);

            $.ajax({
                url: $form.attr('action'),
                method: 'POST',
                data: $form.serialize(),
                dataType: 'json',
                headers: { Accept: 'application/json' },
                success: function (response) {
                    if (response.redirect) {
                        window.location.assign(response.redirect);
                    }
                },
                error: function (xhr) {
                    if (xhr.status === 422 && xhr.responseJSON?.errors) {
                        showFormErrors($form, xhr.responseJSON.errors);
                        return;
                    }

                    toastr.error('Login gagal. Silakan coba lagi.');
                },
                complete: function () {
                    $submitButton.prop('disabled', false);
                }
            });
        });
    </script>
@endpush
