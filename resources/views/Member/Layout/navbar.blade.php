<nav class="navbar navbar-expand navbar-dark bg-dark sticky-top"> 
    <div class="container"> 
        <a class="navbar-brand d-inline-flex flex-column align-items-center text-center py-1" href="{{ url('/') }}" style="line-height: 1.15;">
            <img src="{{ asset('assets/dist/img/logo-setara-nusa.png') }}" alt="Logo Perpustakaan Setara Nusa"
                class="mb-1" style="width: 34px; height: 34px;">
            <span style="font-size: 0.78rem; font-weight: 400;">Perpustakaan</span>
            <b class="text-nowrap" style="font-size: 0.85rem; white-space: nowrap;">Setara Nusa</b>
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
 @endauth 
            </ul> 
            <div class="form-inline my-2 my-md-0">
                <ul class="navbar-nav mr-auto"> 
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
                                <a class="nav-link" href="{{ route('login') }}">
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