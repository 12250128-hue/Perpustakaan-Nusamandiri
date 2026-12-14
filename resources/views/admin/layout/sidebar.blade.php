<!-- Brand Logo --> 
<a href="{{ route('admin.dashboard') }}" class="brand-link elib-brand-stack"> 
    <img src="{{ asset('assets/dist/img/logo-setara-nusa.png') }}" alt="Logo Perpustakaan Setara Nusa" 
        class="brand-image img-circle elevation-3"> 
    <span class="brand-text font-weight-light">
        <span>Perpustakaan</span>
        <strong class="brand-nowrap">Setara Nusa</strong>
    </span> 
</a> 
 
<!-- Sidebar --> 
<div class="sidebar"> 
    <!-- Sidebar Menu --> 
    <nav class="mt-2">
        <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" 
role="menu" data-accordion="false"> 
            <!-- Add icons to the links using the .nav-icon class with font-awesome 
or any other icon font library --> 
            <li class="nav-item"> 
                <a href="{{ route('admin.dashboard') }}" 
                    class="nav-link {{ request()->is('admin/dashboard') ? 'active' : '' }}"> 
                    <i class="nav-icon fas fa-th"></i> 
                    <p>Dashboard</p> 
                </a> 
            </li> 
            <li class="nav-item has-treeview {{ request()->routeIs('admin.master.*') ? 'menu-open' : '' }}">
                <a href="#" class="nav-link {{ request()->routeIs('admin.master.*') ? 'active' : '' }}">
                    <i class="fas fa-folder-open nav-icon"></i> 
                    <p> 
                        Data Master 
                        <i class="right fas fa-angle-left"></i> 
                    </p> 
                </a> 
                <ul class="nav nav-treeview bg-secondary"> 
                    <li class="nav-item"> 
                        <a href="{{ route('admin.master.kategori.index') }}"
                            class="nav-link {{ request()->routeIs('admin.master.kategori.*') ? 'active' : '' }}">
                            <i class="fas fa-solid fa-list nav-icon"></i> 
                            <p>Kategori</p> 
                        </a> 
                    </li> 
                    @php($unreadChatCount = Auth::user()->totalUnreadChatMessages())
                    <li class="nav-item">
                        <a href="{{ route('admin.master.buku.index') }}"
                            class="nav-link {{ request()->routeIs('admin.master.buku.*') ? 'active' : '' }}">
                            <i class="fas fa-solid fa-book nav-icon"></i> 
                            <p>Buku</p> 
                        </a> 
                    </li> 
                    <li class="nav-item">
                        <a href="{{ route('admin.master.user.index') }}" class="nav-link {{ request()->routeIs('admin.master.user.*') ? 'active' : '' }}">
                            <i class="fas fa-users nav-icon"></i>  
                            <p>User</p> 
                        </a> 
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.master.stock-opname.index') }}" class="nav-link {{ request()->routeIs('admin.master.stock-opname.*') ? 'active' : '' }}">
                            <i class="fas fa-clipboard-check nav-icon"></i>
                            <p>Stock Opname</p>
                        </a>
                    </li>
                    <li class="nav-item has-treeview {{ request()->routeIs('admin.transaksi.*') ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ request()->routeIs('admin.transaksi.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-exchange-alt"></i>
                            <p>
                                Data Transaksi
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview bg-secondary">
                            <li class="nav-item">
                                <a href="{{ route('admin.transaksi.booking.index') }}"
                                    class="nav-link {{ request()->routeIs('admin.transaksi.booking.*') ? 'active' : '' }}">
                                    <i class="fas fa-receipt nav-icon"></i>
                                    <p>Data Pemesanan</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('admin.transaksi.walkin.create') }}"
                                    class="nav-link {{ request()->routeIs('admin.transaksi.walkin.*') ? 'active' : '' }}">
                                    <i class="fas fa-hand-holding nav-icon"></i>
                                    <p>Pinjam Langsung</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('admin.transaksi.pengembalian.index') }}"
                                    class="nav-link {{ request()->routeIs('admin.transaksi.pengembalian.*') ? 'active' : '' }}">
                                    <i class="fas fa-undo nav-icon"></i>
                                    <p>Pengembalian</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('admin.transaksi.denda.index') }}"
                                    class="nav-link {{ request()->routeIs('admin.transaksi.denda.*') ? 'active' : '' }}">
                                    <i class="fas fa-money-bill-wave nav-icon"></i>
                                    <p>Tunggakan Denda</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('admin.transaksi.chat.index') }}"
                                    class="nav-link {{ request()->routeIs('admin.transaksi.chat.*') ? 'active' : '' }}">
                                    <i class="fas fa-comments nav-icon"></i>
                                    <p>
                                        Chat Anggota
                                        <span id="admin-chat-unread-badge"
                                            class="right badge badge-danger {{ $unreadChatCount > 0 ? '' : 'd-none' }}">
                                            {{ $unreadChatCount }}
                                        </span>
                                    </p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('admin.transaksi.laporan.index') }}"
                                    class="nav-link {{ request()->routeIs('admin.transaksi.laporan.*') ? 'active' : '' }}">
                                    <i class="fas fa-chart-bar nav-icon"></i>
                                    <p>Laporan</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('admin.transaksi.buku-tamu.index') }}"
                                    class="nav-link {{ request()->routeIs('admin.transaksi.buku-tamu.*') ? 'active' : '' }}">
                                    <i class="fas fa-address-book nav-icon"></i>
                                    <p>Buku Tamu</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                </ul> 
            </li> 
            <li class="nav-item">
                <a href="{{ route('admin.aktivitas-log.index') }}"
                    class="nav-link {{ request()->routeIs('admin.aktivitas-log.*') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-history"></i>
                    <p>Log Aktivitas</p>
                </a>
            </li>
            <li class="nav-item">
                <a href="{{ route('admin.pengaturan.index') }}"
                    class="nav-link {{ request()->routeIs('admin.pengaturan.*') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-cogs"></i>
                    <p>Pengaturan Sistem</p>
                </a>
            </li>
        </ul> 
    </nav> 
    <!-- /.sidebar-menu --> 
</div> 
<!-- /.sidebar -->

@push('scripts')
    <script>
        let adminUnreadChatCount = Number($('#admin-chat-unread-badge').text()) || 0;

        function updateAdminChatBadge(count) {
            const badge = $('#admin-chat-unread-badge');
            badge.text(count).toggleClass('d-none', count < 1);
            adminUnreadChatCount = count;
        }

        function pollAdminChatNotifications() {
            $.getJSON(@json(route('admin.transaksi.chat.unread')))
                .done(function (response) {
                    if (response.count > adminUnreadChatCount) {
                        toastr.info('Ada pesan chat baru dari anggota.');
                    }

                    updateAdminChatBadge(response.count);
                })
                .fail(function (xhr) {
                    console.error('Gagal memeriksa notifikasi chat anggota.', xhr);
                });
        }

        setInterval(pollAdminChatNotifications, 15000);
    </script>
@endpush