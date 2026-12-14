<nav class="navbar navbar-expand navbar-dark bg-dark sticky-top"> 
    <div class="container"> 
        <a class="navbar-brand d-inline-flex align-items-center py-1" href="{{ route('member.index') }}">
            <img src="{{ asset('assets/dist/img/logo-setara-nusa.png') }}" alt="Logo Perpustakaan Setara Nusa"
                class="mr-2" style="width: 54px; height: 54px;">
            <span class="d-flex flex-column text-left" style="line-height: 1.15;">
                <span style="font-size: 0.95rem; font-weight: 400;">Perpustakaan</span>
                <strong style="font-size: 1.2rem; font-weight: 700; white-space: nowrap;">Setara Nusa</strong>
            </span>
        </a>
        <button class="navbar-toggler" type="button" data-toggle="collapse" data
target="#navbarsExample02" aria-controls="navbarsExample02" aria-expanded="false" 
aria-label="Toggle navigation"> 
            <span class="navbar-toggler-icon"></span> 
        </button> 
 
        <div class="collapse navbar-collapse" id="navbarsExample02"> 
            <ul class="navbar-nav mr-auto"> 
                @auth 
                    <li class="nav-item"> 
                        <a class="nav-link" href="{{ route('member.keranjang.index') }}">Keranjang
                            <span class="badge badge-danger">{{ Auth::user()->totalKeranjang() }}</span>
                        </a> 
                    </li> 
                    <li class="nav-item"> 
                        <a class="nav-link" href="{{ route('member.booking.index') }}">Pemesanan
                            <span class="badge badge-primary">{{ Auth::user()->totalBooking() }}</span>
                        </a> 
                    </li> 
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('member.pinjam.index') ? 'active' : '' }}"
                            href="{{ route('member.pinjam.index') }}">
                            Sedang Pinjam
                            <span class="badge badge-light">{{ Auth::user()->totalSedangPinjam() }}</span>
                        </a>
                    </li> 
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('member.pinjam.riwayat') ? 'active' : '' }}"
                            href="{{ route('member.pinjam.riwayat') }}">
                            Riwayat Peminjaman
                            <span class="badge badge-success">{{ Auth::user()->totalRiwayatPinjam() }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('member.wishlist.*') ? 'active' : '' }}"
                            href="{{ route('member.wishlist.index') }}">
                            <i class="fas fa-heart text-danger"></i> Wishlist
                            <span class="badge badge-danger">{{ Auth::user()->totalWishlist() }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('member.reservasi.*') ? 'active' : '' }}"
                            href="{{ route('member.reservasi.index') }}">
                            Antrean
                        </a>
                    </li>
 @endauth 
            </ul> 
            <div class="form-inline my-2 my-md-0">
                <ul class="navbar-nav mr-auto"> 
                    @auth
                        @php($memberNotifs = Auth::user()->memberNotifications())
                        <li class="nav-item dropdown d-flex align-items-center">
                            <a class="nav-link" data-toggle="dropdown" href="#" title="Notifikasi">
                                <i class="fas fa-bell"></i>
                                @if (count($memberNotifs) > 0)
                                    <span class="badge badge-warning navbar-badge">{{ count($memberNotifs) }}</span>
                                @endif
                            </a>
                            <div class="dropdown-menu dropdown-menu-right" style="min-width: 280px;">
                                <span class="dropdown-header">{{ count($memberNotifs) }} Notifikasi</span>
                                @forelse ($memberNotifs as $notif)
                                    <div class="dropdown-divider"></div>
                                    <a href="{{ $notif['url'] }}" class="dropdown-item small text-wrap">
                                        <i class="{{ $notif['icon'] }} {{ $notif['color'] }} mr-2"></i>
                                        {{ $notif['title'] }}
                                    </a>
                                @empty
                                    <div class="dropdown-divider"></div>
                                    <span class="dropdown-item small text-muted">Tidak ada notifikasi baru.</span>
                                @endforelse
                            </div>
                        </li>
                    @endauth
                    <li class="nav-item d-flex align-items-center">
                        <button type="button" class="btn btn-link nav-link theme-toggle" data-theme-toggle
                            aria-label="Aktifkan tema gelap" aria-pressed="false" title="Aktifkan tema gelap">
                            <i class="fas fa-moon" aria-hidden="true"></i>
                        </button>
                    </li>
                    @auth 
                        <li class="nav-item dropdown"> 
                            <a data-mdb-dropdown-init class="nav-link dropdown
toggle d-flex align-items-center" href="#" id="navbarDropdownMenuLink" 
role="button" data-toggle="dropdown" aria-expanded="false"> 
                                <b>{{ Auth::user()->nama }} </b> &nbsp;&nbsp;
                                <img src="{{ asset('storage/' . (Auth::user()->image ?: 'profil-pic/default.jpg')) }}" class="rounded-circle profil-img" alt="Avatar" loading="lazy" />
                            </a> 
                            <div class="dropdown-menu" style="width: 100%; margin
top: 10px;"> 
                                <a class="dropdown-item" href="{{ route('member.profil') }}"><i class="fas fa
solid fa-user nav-icon"></i>&nbsp; Profil Saya</a>
                                <a class="dropdown-item" href="{{ route('member.ganti-password') }}"><i class="fas fa
solid fa-lock nav-icon"></i>&nbsp; Ganti Password</a>
                                <div class="dropdown-divider"></div> 
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item">
                                        <i class="fas fa-sign-out-alt nav-icon"></i>&nbsp; Logout
                                    </button>
                                </form>
                            </div> 
                        </li> 
                    @else 
                        <li class="nav-item"> 
                            @if (request()->routeIs('member.index'))
                                <a class="nav-link" href="#loginModal" data-toggle="modal" data-target="#loginModal">
                                    <i class="fas fa-sign-in-alt"></i>&nbsp; Login
                                </a>
                            @else
                                <a class="nav-link" href="{{ route('member.index') }}#loginModal">
                                    <i class="fas fa-sign-in-alt"></i>&nbsp; Login
                                </a>
                            @endif
                        </li> 
                    @endauth 
                </ul> 
            </div>
        </div> 
    </div> 
</nav> 